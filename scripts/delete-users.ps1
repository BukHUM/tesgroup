# สคริปต์ลบพนักงานแบบ bulk (Windows)
# ตัวอย่าง:
#   .\scripts\delete-users.ps1
#   .\scripts\delete-users.ps1 -status inactive -department 01
#   .\scripts\delete-users.ps1 -status inactive -department 01,02 -execute

param(
    [switch]$Execute,
    [switch]$Interactive,
    [string[]]$Status = @(),
    [string[]]$Department = @(),
    [int]$Limit = 0,
    [switch]$IncludeAdmin
)

$Root = Split-Path -Parent $PSScriptRoot
$Artisan = Join-Path $Root "artisan"

if (-not (Test-Path $Artisan)) {
    Write-Error "ไม่พบ artisan ที่ $Root"
    exit 1
}

$args = @("users:delete-bulk")

if ($Execute) { $args += "--execute" }
if ($Interactive) { $args += "--interactive" }
if ($Limit -gt 0) { $args += "--limit=$Limit" }
if ($IncludeAdmin) { $args += "--include-admin" }

foreach ($s in $Status) {
    $args += "--status=$s"
}
foreach ($d in $Department) {
    $args += "--department=$d"
}

& php $Artisan @args
exit $LASTEXITCODE
