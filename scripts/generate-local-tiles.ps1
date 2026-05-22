# สร้าง raster tiles จาก OSM (.osm.pbf) → public/tiles/{z}/{x}/{y}.png
# ต้องมี Docker Desktop
param(
    [string]$Bbox = "100.3,13.5,101.0,14.2",
    [string]$ProjectRoot = "",
    [switch]$Force
)

$ErrorActionPreference = "Stop"

if (-not $ProjectRoot) {
    $ProjectRoot = Split-Path -Parent $PSScriptRoot
}

$cacheDir = Join-Path $ProjectRoot "storage\tiles-cache"
$tilesDir = Join-Path $ProjectRoot "public\tiles"
$pbf = Join-Path $cacheDir "thailand-latest.osm.pbf"
$mbtiles = Join-Path $cacheDir "track-tiles.mbtiles"
$extractDir = Join-Path $cacheDir "xyz-extract"

New-Item -ItemType Directory -Force -Path $cacheDir, $tilesDir, $extractDir | Out-Null

Write-Host "=== TES: generate local map tiles ===" -ForegroundColor Cyan
Write-Host "Project: $ProjectRoot"
Write-Host "Bbox:    $Bbox"

docker version | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Error "Docker ไม่พร้อม — ติดตั้ง Docker Desktop แล้วลองใหม่"
}

if (-not (Test-Path $pbf) -or $Force) {
    Write-Host "ดาวน์โหลด thailand-latest.osm.pbf จาก Geofabrik (ครั้งแรก ~300MB+) …" -ForegroundColor Yellow
    $url = "https://download.geofabrik.de/asia/thailand-latest.osm.pbf"
    Invoke-WebRequest -Uri $url -OutFile $pbf -UseBasicParsing
}

$parts = $Bbox.Split(",")
if ($parts.Count -ne 4) {
    Write-Error "Bbox ต้องเป็น minLng,minLat,maxLng,maxLat"
}
$minLng, $minLat, $maxLng, $maxLat = $parts
$tilemakerBbox = "$minLng,$minLat,$maxLng,$maxLat"

$zMin = if ($env:TRACK_TILES_ZOOM_MIN) { $env:TRACK_TILES_ZOOM_MIN } else { 10 }
$zMax = if ($env:TRACK_TILES_ZOOM_MAX) { $env:TRACK_TILES_ZOOM_MAX } else { 14 }

if ($Force -and (Test-Path $mbtiles)) {
    Remove-Item -Force $mbtiles
}
if ($Force -and (Test-Path $extractDir)) {
    Remove-Item -Recurse -Force $extractDir
}

Write-Host "รัน Tilemaker (สร้าง MBTiles) …" -ForegroundColor Yellow
docker run --rm `
    -v "${cacheDir}:/data" `
    ghcr.io/systemed/tilemaker:master `
    /data/thailand-latest.osm.pbf `
    --output /data/track-tiles.mbtiles `
    --bbox $tilemakerBbox `
    --minzoom $zMin `
    --maxzoom $zMax

if ($LASTEXITCODE -ne 0) {
    Write-Error "Tilemaker ล้มเหลว (exit $LASTEXITCODE)"
}

Write-Host "แปลง MBTiles → PNG (mb-util) …" -ForegroundColor Yellow
if (Test-Path $extractDir) {
    Remove-Item -Recurse -Force $extractDir
}
New-Item -ItemType Directory -Force -Path $extractDir | Out-Null

docker run --rm `
    -v "${cacheDir}:/data" `
    tumgis/mb-util `
    mb-util /data/track-tiles.mbtiles /data/xyz-extract --image_format=png

if ($LASTEXITCODE -ne 0) {
    Write-Error "mb-util ล้มเหลว (exit $LASTEXITCODE)"
}

Write-Host "คัดลอกไป public/tiles …" -ForegroundColor Yellow
Get-ChildItem -Path $extractDir -Recurse -Filter "*.png" | ForEach-Object {
    $relative = $_.FullName.Substring($extractDir.Length).TrimStart("\")
    $dest = Join-Path $tilesDir $relative
    $destDir = Split-Path -Parent $dest
    if (-not (Test-Path $destDir)) {
        New-Item -ItemType Directory -Force -Path $destDir | Out-Null
    }
    Copy-Item -Force $_.FullName $dest
}

$count = (Get-ChildItem -Path $tilesDir -Recurse -Filter "*.png").Count
Write-Host "เสร็จ — มีไฟล์ PNG รวม $count ไฟล์ใน public/tiles" -ForegroundColor Green
Write-Host "ตั้ง TRACK_USE_LOCAL_TILES=true แล้ว php artisan config:clear"
