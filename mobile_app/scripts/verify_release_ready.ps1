# Run from repo root or mobile_app: verifies analyze + all tests (excludes old_version via analysis_options).
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot\..
flutter pub get
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
flutter analyze
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
flutter test
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Write-Host "OK: pub get, analyze, and all tests passed."
Write-Host "Optional: release APK with obfuscation + symbols -> scripts\build_release_apk.ps1 (set API_BASE_URL first)."
