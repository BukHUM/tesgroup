# Build signed-style release APK with obfuscation + split debug info (S3.2 / PF4.1 / PF4.2).
# Run from mobile_app:  powershell -File scripts/build_release_apk.ps1
# Override API URL for this build, e.g.:
#   $env:API_BASE_URL = "https://api.example.com/public/"
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot\..
$api = $env:API_BASE_URL
if ([string]::IsNullOrWhiteSpace($api)) {
  Write-Host "Set API_BASE_URL to your production HTTPS root (with trailing slash), e.g.:" -ForegroundColor Yellow
  Write-Host '  $env:API_BASE_URL = "https://api.example.com/public/"' -ForegroundColor Yellow
  exit 1
}
$symDir = "build\symbols"
New-Item -ItemType Directory -Force -Path $symDir | Out-Null
flutter pub get
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
flutter build apk --release `
  --dart-define=API_BASE_URL=$api `
  --obfuscate `
  --split-debug-info=$symDir
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Write-Host "APK: build\app\outputs\flutter-apk\app-release.apk" -ForegroundColor Green
Write-Host "Symbols (upload to crash backend): $symDir" -ForegroundColor Green
