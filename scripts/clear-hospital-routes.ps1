# ล้าง "สายงาน" ที่ผูกอยู่กับโรงพยาบาลทั้งหมด (Windows)
# ตัวอย่าง:
#   .\scripts\clear-hospital-routes.ps1
#   .\scripts\clear-hospital-routes.ps1 -Limit 50
#   .\scripts\clear-hospital-routes.ps1 -IncludeInactive
#   .\scripts\clear-hospital-routes.ps1 -Execute

param(
    [switch]$Execute,
    [int]$Limit = 20,
    [switch]$IncludeInactive
)

$Root = Split-Path -Parent $PSScriptRoot
$Artisan = Join-Path $Root "artisan"

if (-not (Test-Path $Artisan)) {
    Write-Error "ไม่พบ artisan ที่ $Root"
    exit 1
}

$args = @("hospitals:clear-routes")
if ($Execute) { $args += "--execute" }
if ($IncludeInactive) { $args += "--include-inactive" }
if ($Limit -gt 0) { $args += "--limit=$Limit" }

& php $Artisan @args
exit $LASTEXITCODE

