# ล้างบันทึกรายการเก็บขนทั้งหมด (Windows)
# ตัวอย่าง:
#   .\scripts\clear-collection-transactions.ps1
#   .\scripts\clear-collection-transactions.ps1 -Execute
#   .\scripts\clear-collection-transactions.ps1 -IncludeInactive -Execute

param(
    [switch]$Execute,
    [switch]$IncludeInactive,
    [switch]$SkipArchive
)

$Root = Split-Path -Parent $PSScriptRoot
$Artisan = Join-Path $Root "artisan"

if (-not (Test-Path $Artisan)) {
    Write-Error "ไม่พบ artisan ที่ $Root"
    exit 1
}

$args = @("transactions:clear-all")
if ($Execute) { $args += "--execute" }
if ($IncludeInactive) { $args += "--include-inactive" }
if ($SkipArchive) { $args += "--skip-archive" }

& php $Artisan @args
exit $LASTEXITCODE
