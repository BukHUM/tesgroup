@file:Suppress("DEPRECATION", "UNCHECKED_CAST")

import groovy.json.JsonSlurper
import java.io.FileInputStream
import java.util.Properties
import org.jetbrains.kotlin.gradle.dsl.JvmTarget

plugins {
    id("com.android.application")
    // Kotlin is compiled by AGP's built-in Kotlin support (android.builtInKotlin),
    // so the Kotlin Gradle Plugin must not be applied here.
    // The Flutter Gradle Plugin must be applied after the Android Gradle plugin.
    id("dev.flutter.flutter-gradle-plugin")
}

val keystoreProperties = Properties()
val keystorePropertiesFile = rootProject.file("key.properties")
if (keystorePropertiesFile.exists()) {
    keystoreProperties.load(FileInputStream(keystorePropertiesFile))
}

fun requireKeystoreProperty(name: String): String {
    return keystoreProperties.getProperty(name)?.trim()?.takeIf { it.isNotEmpty() }
        ?: throw GradleException("android/key.properties is missing required property: $name")
}

fun resolveReleaseKeystoreFile(): java.io.File {
    val storeFile = rootProject.file(requireKeystoreProperty("storeFile"))
    if (!storeFile.isFile) {
        throw GradleException(
            "Release keystore not found at ${storeFile.absolutePath}. " +
                "Expected android/app/upload-keystore.jks — run scripts/setup_android_release_signing.ps1",
        )
    }
    return storeFile
}

android {
    namespace = "co.tonkla.teswtms"
    compileSdk = maxOf(36, flutter.compileSdkVersion)
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    signingConfigs {
        create("release") {
            if (!keystorePropertiesFile.exists()) {
                throw GradleException(
                    "Missing android/key.properties for release signing. " +
                        "Copy key.properties.example, create upload keystore, or run scripts/setup_android_release_signing.ps1",
                )
            }
            keyAlias = requireKeystoreProperty("keyAlias")
            keyPassword = requireKeystoreProperty("keyPassword")
            storePassword = requireKeystoreProperty("storePassword")
            storeFile = resolveReleaseKeystoreFile()
            enableV1Signing = true
            enableV2Signing = true
        }
    }

    defaultConfig {
        // TODO: Specify your own unique Application ID (https://developer.android.com/studio/build/application-id.html).
        applicationId = "co.tonkla.teswtms"
        // You can update the following values to match your application needs.
        // For more information, see: https://flutter.dev/to/review-gradle-config.
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    buildTypes {
        release {
            signingConfig = signingConfigs.getByName("release")
            isMinifyEnabled = true
            isShrinkResources = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro",
            )
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget.set(JvmTarget.JVM_17)
    }
}

flutter {
    source = "../.."
}

/**
 * Flutter generates GeneratedPluginRegistrant with dev-only plugins (e.g. integration_test),
 * but the release classpath excludes them — strip those blocks before release Java compile.
 */
fun readDevOnlyAndroidPluginNames(): Set<String> {
    val depsFile = rootProject.file("../.flutter-plugins-dependencies")
    if (!depsFile.isFile) {
        throw GradleException(
            "Flutter plugin manifest not found at ${depsFile.absolutePath}. " +
                "Run `flutter pub get` in mobile_app before building.",
        )
    }
    @Suppress("UNCHECKED_CAST")
    val root = JsonSlurper().parseText(depsFile.readText()) as Map<String, Any?>
    val plugins = root["plugins"] as? Map<String, Any?> ?: return emptySet()
    val android = plugins["android"] as? List<Map<String, Any?>> ?: return emptySet()
    return android
        .filter { it["dev_dependency"] == true }
        .mapNotNull { it["name"] as? String }
        .toSet()
}

fun stripDevOnlyPluginRegistrations(source: String, devPluginNames: Set<String>): String {
    if (devPluginNames.isEmpty()) {
        return source
    }
    var result = source
    for (name in devPluginNames) {
        val pattern = Regex(
            """\s*try \{\s*flutterEngine\.getPlugins\(\)\.add\(new [^;]+?\);\s*\} catch \(Exception e\) \{\s*Log\.e\(TAG, "Error registering plugin $name, [^"]*", e\);\s*\}""",
            RegexOption.DOT_MATCHES_ALL,
        )
        result = result.replace(pattern, "")
    }
    return result
}

val generatedPluginRegistrant =
    file("src/main/java/io/flutter/plugins/GeneratedPluginRegistrant.java")

tasks.matching { it.name == "compileReleaseJavaWithJavac" }.configureEach {
    // Kept on disk rather than in a captured variable so the restore survives
    // task actions being executed from separate instances.
    val registrantBackup =
        layout.buildDirectory.file("tmp/GeneratedPluginRegistrant.java.orig").get().asFile

    doFirst {
        if (!generatedPluginRegistrant.isFile) {
            return@doFirst
        }
        val devPlugins = readDevOnlyAndroidPluginNames()
        if (devPlugins.isEmpty()) {
            return@doFirst
        }
        val original = generatedPluginRegistrant.readText()
        val stripped = stripDevOnlyPluginRegistrations(original, devPlugins)
        if (stripped == original) {
            return@doFirst
        }
        registrantBackup.parentFile.mkdirs()
        registrantBackup.writeText(original)
        generatedPluginRegistrant.writeText(stripped)
        logger.lifecycle("Stripped dev-only plugin registrations for release: $devPlugins")
    }

    doLast {
        if (registrantBackup.isFile) {
            generatedPluginRegistrant.writeText(registrantBackup.readText())
            registrantBackup.delete()
            logger.lifecycle("Restored GeneratedPluginRegistrant.java")
        }
    }
}
