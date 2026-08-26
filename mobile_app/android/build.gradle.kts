allprojects {
    repositories {
        google()
        mavenCentral()
    }
}

val newBuildDir: Directory =
    rootProject.layout.buildDirectory
        .dir("../../build")
        .get()
rootProject.layout.buildDirectory.value(newBuildDir)

subprojects {
    val newSubprojectBuildDir: Directory = newBuildDir.dir(project.name)
    project.layout.buildDirectory.value(newSubprojectBuildDir)
}

// AGP 8+ requires `namespace` on every Android library. Older plugins omit it;
// set it when the `com.android.library` plugin is applied (before variants).
subprojects {
    plugins.withId("com.android.library") {
        val androidExt = extensions.findByName("android") ?: return@withId
        try {
            val getNs =
                androidExt.javaClass.methods.firstOrNull { it.name == "getNamespace" }
                    ?: return@withId
            val current = getNs.invoke(androidExt) as? String
            if (!current.isNullOrBlank()) return@withId

            val manifestFile = project.file("src/main/AndroidManifest.xml")
            if (!manifestFile.exists()) return@withId

            val pkg =
                Regex("package=\"([^\"]+)\"").find(manifestFile.readText())
                    ?.groupValues
                    ?.getOrNull(1)
                    ?: return@withId

            val setNs =
                androidExt.javaClass.methods.firstOrNull {
                    it.name == "setNamespace" &&
                        it.parameterTypes.size == 1 &&
                        it.parameterTypes[0] == String::class.java
                } ?: return@withId
            setNs.invoke(androidExt, pkg)
        } catch (_: Throwable) {
            // ignore
        }
    }
}

// Force a modern compileSdk on all Android library modules (e.g. flutter_bluetooth_serial)
// so merged resources do not reference android:attr/lStar without a defining SDK.
subprojects {
    afterEvaluate {
        val androidExt = extensions.findByName("android") ?: return@afterEvaluate
        try {
            androidExt.javaClass.getMethod("setCompileSdk", Int::class.javaPrimitiveType)
                .invoke(androidExt, 36)
        } catch (_: Throwable) {
            try {
                androidExt.javaClass.getMethod("setCompileSdkVersion", Int::class.javaPrimitiveType)
                    .invoke(androidExt, 36)
            } catch (_: Throwable) {
            }
        }
    }
}

subprojects {
    project.evaluationDependsOn(":app")
}

tasks.register<Delete>("clean") {
    delete(rootProject.layout.buildDirectory)
}
