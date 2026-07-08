# One-time: create upload keystore + android/key.properties for Play Store release builds.
# Run from mobile_app:
#   powershell -ExecutionPolicy Bypass -File scripts/setup_android_release_signing.ps1
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot\..

$keyProps = Join-Path "android" "key.properties"
$keystore = Join-Path (Join-Path "android" "app") "upload-keystore.jks"

if ((Test-Path $keyProps) -and (Test-Path $keystore)) {
    Write-Host "Already set up: android/key.properties and upload-keystore.jks exist." -ForegroundColor Yellow
    Write-Host "Delete them first if you need to regenerate." -ForegroundColor Yellow
    exit 0
}

$keytoolCandidates = @(
    "$env:JAVA_HOME\bin\keytool.exe",
    "${env:ProgramFiles}\Android\Android Studio\jbr\bin\keytool.exe",
    "${env:ProgramFiles(x86)}\Android\Android Studio\jbr\bin\keytool.exe"
)
$keytool = $keytoolCandidates | Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1
if (-not $keytool) {
    Write-Host "keytool not found. Install Android Studio or set JAVA_HOME." -ForegroundColor Red
    exit 1
}

function New-RandomPassword {
    param([int]$Length = 24)
    $chars = (48..57) + (65..90) + (97..122)
    -join (1..$Length | ForEach-Object { [char]($chars | Get-Random) })
}

$password = New-RandomPassword
$dname = "CN=TES Group, OU=Mobile, O=Thai En Environment, L=Bangkok, ST=Bangkok, C=TH"

New-Item -ItemType Directory -Force -Path (Split-Path $keystore) | Out-Null

& $keytool -genkey -v `
    -keystore $keystore `
    -alias upload `
    -keyalg RSA `
    -keysize 2048 `
    -validity 10000 `
    -storepass $password `
    -keypass $password `
    -dname $dname

if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$content = @"
storePassword=$password
keyPassword=$password
keyAlias=upload
storeFile=app/upload-keystore.jks
"@
[System.IO.File]::WriteAllText((Resolve-Path $keyProps), $content.Trim() + [Environment]::NewLine, [System.Text.UTF8Encoding]::new($false))

$credBackup = Join-Path "android" "KEYSTORE_CREDENTIALS.backup.txt"
@"
WTMS Android upload keystore - BACK UP SECURELY (do not commit).
Generated: $(Get-Date -Format o)
Keystore: android/app/upload-keystore.jks
Alias: upload
Store password: $password
Key password: $password

If lost, you cannot update the app on Google Play with the same listing.
"@ | Set-Content -Path $credBackup -Encoding UTF8

Write-Host "Created android/app/upload-keystore.jks" -ForegroundColor Green
Write-Host "Created android/key.properties" -ForegroundColor Green
Write-Host "Password backup: android/KEYSTORE_CREDENTIALS.backup.txt (gitignored - copy to password manager)" -ForegroundColor Cyan
Write-Host "Next: flutter build appbundle --release" -ForegroundColor Cyan
