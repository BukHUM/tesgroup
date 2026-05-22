#!/usr/bin/env bash
# สร้าง raster tiles จาก OSM → public/tiles/{z}/{x}/{y}.png (ต้องมี Docker)
set -euo pipefail

BBOX="${1:-100.3,13.5,101.0,14.2}"
PROJECT_ROOT="$(cd "$(dirname "$0")/.." && pwd)"
CACHE_DIR="$PROJECT_ROOT/storage/tiles-cache"
TILES_DIR="$PROJECT_ROOT/public/tiles"
PBF="$CACHE_DIR/thailand-latest.osm.pbf"
MBTILES="$CACHE_DIR/track-tiles.mbtiles"
EXTRACT_DIR="$CACHE_DIR/xyz-extract"
Z_MIN="${TRACK_TILES_ZOOM_MIN:-10}"
Z_MAX="${TRACK_TILES_ZOOM_MAX:-14}"

mkdir -p "$CACHE_DIR" "$TILES_DIR" "$EXTRACT_DIR"

echo "=== TES: generate local map tiles ==="
docker version >/dev/null

if [[ ! -f "$PBF" ]]; then
  echo "Downloading thailand-latest.osm.pbf …"
  curl -L -o "$PBF" "https://download.geofabrik.de/asia/thailand-latest.osm.pbf"
fi

IFS=',' read -r MIN_LNG MIN_LAT MAX_LNG MAX_LAT <<< "$BBOX"

echo "Running Tilemaker …"
docker run --rm \
  -v "$CACHE_DIR:/data" \
  ghcr.io/systemed/tilemaker:master \
  /data/thailand-latest.osm.pbf \
  --output /data/track-tiles.mbtiles \
  --bbox "$MIN_LNG,$MIN_LAT,$MAX_LNG,$MAX_LAT" \
  --minzoom "$Z_MIN" \
  --maxzoom "$Z_MAX"

rm -rf "$EXTRACT_DIR"
mkdir -p "$EXTRACT_DIR"

echo "Extracting MBTiles …"
docker run --rm \
  -v "$CACHE_DIR:/data" \
  tumgis/mb-util \
  mb-util /data/track-tiles.mbtiles /data/xyz-extract --image_format=png

echo "Copying to public/tiles …"
find "$EXTRACT_DIR" -name '*.png' | while read -r f; do
  rel="${f#$EXTRACT_DIR/}"
  dest="$TILES_DIR/$rel"
  mkdir -p "$(dirname "$dest")"
  cp -f "$f" "$dest"
done

echo "Done. Set TRACK_USE_LOCAL_TILES=true and php artisan config:clear"
