# ล้างข้อมูลหน้ารถปฏิบัติงาน / factory visit (Windows)
# ตัวอย่าง:
#   .\scripts\clear-factory-visit-workflow.ps1
#   .\scripts\clear-factory-visit-workflow.ps1 -Execute
#   .\scripts\clear-factory-visit-workflow.ps1 -Date 2026-06-12 -Execute
#   .\scripts\clear-factory-visit-workflow.ps1 -Scope date -Date 2026-06-12 -Execute

param(
    [switch]$Execute,
    [string]$Date = "",
    [ValidateSet("demo", "date")]
    [string]$Scope = "demo",
    [switch]$AllDates
)

$Root = Split-Path -Parent $PSScriptRoot
$Artisan = Join-Path $Root "artisan"

if (-not (Test-Path $Artisan)) {
    Write-Error "ไม่พบ artisan ที่ $Root"
    exit 1
}

$args = @("factory-visits:clear-workflow", "--scope=$Scope")
if ($Execute) { $args += "--execute" }
if ($Date -ne "") { $args += "--date=$Date" }
if ($AllDates) { $args += "--all-dates" }

& php $Artisan @args
exit $LASTEXITCODE
