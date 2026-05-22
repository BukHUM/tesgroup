<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>ติดตามรถเก็บขน — TES</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f3f4f6; color: #111827; }
        header {
            padding: 12px 16px;
            background: #1e40af;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
        }
        #map { height: calc(100vh - 168px); min-height: 260px; width: 100%; }
        .panel {
            padding: 10px 16px 14px;
            background: #fff;
            border-top: 1px solid #e5e7eb;
            font-size: 13px;
            line-height: 1.5;
        }
        .status { color: #111827; font-weight: 600; }
        .status.error { color: #b91c1c; }
        .eta {
            margin-top: 6px;
            padding: 8px 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            color: #1e3a8a;
            font-weight: 600;
            font-size: 14px;
        }
        .eta.muted-box {
            background: #f9fafb;
            border-color: #e5e7eb;
            color: #4b5563;
            font-weight: 500;
            font-size: 13px;
        }
        .legend {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 16px;
            margin-top: 8px;
            font-size: 12px;
            color: #4b5563;
        }
        .legend-item { display: inline-flex; align-items: center; gap: 6px; }
        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 1px 3px rgba(0,0,0,.25);
            flex-shrink: 0;
        }
        .legend-dot.dest { background: #dc2626; }
        .legend-dot.vehicle { background: #16a34a; }
        .muted { color: #6b7280; font-size: 12px; margin-top: 4px; }
        .leaflet-control-attribution { font-size: 10px !important; }
        .track-marker-label {
            white-space: nowrap;
            font-size: 11px;
            font-weight: 600;
            color: #111827;
            background: rgba(255,255,255,.92);
            padding: 2px 6px;
            border-radius: 4px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 3px rgba(0,0,0,.12);
            margin-top: 2px;
            text-align: center;
        }
    </style>
</head>
<body>
    <header>ติดตามรถเก็บขน TES</header>
    <div id="map" role="application" aria-label="แผนที่ติดตาม"></div>
    <div class="panel">
        <div id="status-line" class="status">{{ $active ? 'กำลังโหลดตำแหน่ง…' : 'การติดตามสิ้นสุดแล้ว' }}</div>
        <div id="eta-line" class="eta muted-box" style="display:none"></div>
        <div class="legend" id="legend" style="display:none">
            <span class="legend-item"><span class="legend-dot vehicle"></span>รถเก็บขน</span>
            <span class="legend-item"><span class="legend-dot dest"></span>ปลายทาง (ลูกค้า)</span>
        </div>
        <div id="detail-line" class="muted"></div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (function () {
            const token = @json($token);
            const pollSeconds = @json($pollSeconds);
            const apiUrl = @json(url('/api/public/track/'.$token));
            const activeOnLoad = @json($active);
            const tileUrl = @json($tileUrl);
            const tileAttribution = @json($tileAttribution);
            const tilesDemoMode = @json(file_exists(public_path('tiles/.demo')));

            const statusEl = document.getElementById('status-line');
            const etaEl = document.getElementById('eta-line');
            const detailEl = document.getElementById('detail-line');
            const legendEl = document.getElementById('legend');

            const map = L.map('map', { zoomControl: true }).setView([13.7563, 100.5018], 10);
            const attribution = tilesDemoMode
                ? (tileAttribution + ' · <span style="color:#b45309">Demo tiles</span> — รัน <code>php artisan track:generate-tiles --docker</code> สำหรับแผนที่จริง')
                : tileAttribution;
            L.tileLayer(tileUrl, {
                maxZoom: 19,
                attribution: attribution,
            }).addTo(map);

            function markerHtml(color, label, icon) {
                return '<div style="text-align:center">'
                    + '<div style="background:' + color + ';width:18px;height:18px;border-radius:50%;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);margin:0 auto;display:flex;align-items:center;justify-content:center;font-size:10px">' + icon + '</div>'
                    + '<div class="track-marker-label">' + label + '</div>'
                    + '</div>';
            }

            const destIcon = L.divIcon({
                className: '',
                html: markerHtml('#dc2626', 'ปลายทาง', '📍'),
                iconSize: [72, 42],
                iconAnchor: [36, 18],
            });
            const vehicleIcon = L.divIcon({
                className: '',
                html: markerHtml('#16a34a', 'รถเก็บขน', '🚛'),
                iconSize: [72, 42],
                iconAnchor: [36, 18],
            });

            let destMarker = null;
            let vehicleMarker = null;
            let routeLayer = null;
            let pollTimer = null;
            let lastRouteKey = '';

            function setExpired(message) {
                statusEl.textContent = message || 'การติดตามสิ้นสุดแล้ว';
                statusEl.classList.add('error');
                etaEl.style.display = 'none';
                legendEl.style.display = 'none';
                if (pollTimer) {
                    clearInterval(pollTimer);
                    pollTimer = null;
                }
            }

            function formatThaiTime(iso) {
                if (!iso) return '—';
                try {
                    const d = new Date(iso);
                    return d.toLocaleString('th-TH', { dateStyle: 'short', timeStyle: 'short' });
                } catch (e) {
                    return iso;
                }
            }

            function drawRoute(data) {
                if (!data.route || !Array.isArray(data.route.coordinates) || data.route.coordinates.length < 2) {
                    if (routeLayer) {
                        map.removeLayer(routeLayer);
                        routeLayer = null;
                    }
                    return;
                }

                const routeKey = JSON.stringify(data.route.coordinates) + (data.route.source || '');
                if (routeKey === lastRouteKey && routeLayer) {
                    return;
                }
                lastRouteKey = routeKey;

                if (routeLayer) {
                    map.removeLayer(routeLayer);
                }

                routeLayer = L.polyline(data.route.coordinates, {
                    color: '#4f46e5',
                    weight: 5,
                    opacity: data.route.source === 'osrm' ? 0.42 : 0.28,
                    dashArray: data.route.source === 'osrm' ? null : '10, 14',
                    lineCap: 'round',
                    lineJoin: 'round',
                }).addTo(map);
            }

            function fitMap(points) {
                if (points.length === 0) return;
                if (points.length === 1) {
                    map.setView(points[0], 14);
                    return;
                }
                const bounds = L.latLngBounds(points);
                if (routeLayer) {
                    bounds.extend(routeLayer.getBounds());
                }
                map.fitBounds(bounds.pad(0.18));
            }

            function updateEtaPanel(data) {
                if (data.eta_label && data.has_driver_position && data.has_destination) {
                    etaEl.style.display = 'block';
                    etaEl.className = 'eta';
                    let text = 'ถึงปลายทางโดยประมาณ ' + data.eta_label;
                    if (data.distance_km != null) {
                        text += ' · ระยะทาง ' + data.distance_km + ' กม.';
                    }
                    if (data.route && data.route.source === 'straight') {
                        text += ' (ประมาณจากเส้นตรง)';
                    }
                    etaEl.textContent = text;
                } else if (data.has_destination && !data.has_driver_position) {
                    etaEl.style.display = 'block';
                    etaEl.className = 'eta muted-box';
                    etaEl.textContent = 'รอตำแหน่งรถจากแอปพนักงาน — จะแสดงเส้นทางและเวลาถึงเมื่อมีพิกัดรถ';
                } else {
                    etaEl.style.display = 'none';
                }
            }

            function updateMarkers(data) {
                const points = [];

                if (data.hospital_lat != null && data.hospital_lng != null) {
                    const latlng = [data.hospital_lat, data.hospital_lng];
                    const popup = 'ปลายทาง (ลูกค้า): ' + (data.hospital_name || 'โรงพยาบาล');
                    if (!destMarker) {
                        destMarker = L.marker(latlng, { icon: destIcon, zIndexOffset: 100 }).addTo(map).bindPopup(popup);
                    } else {
                        destMarker.setLatLng(latlng);
                    }
                    points.push(latlng);
                } else if (destMarker) {
                    map.removeLayer(destMarker);
                    destMarker = null;
                }

                if (data.driver_lat != null && data.driver_lng != null) {
                    const latlng = [data.driver_lat, data.driver_lng];
                    if (!vehicleMarker) {
                        vehicleMarker = L.marker(latlng, { icon: vehicleIcon, zIndexOffset: 200 }).addTo(map).bindPopup('ตำแหน่งรถเก็บขนล่าสุด');
                    } else {
                        vehicleMarker.setLatLng(latlng);
                    }
                    points.push(latlng);
                } else if (vehicleMarker) {
                    map.removeLayer(vehicleMarker);
                    vehicleMarker = null;
                }

                drawRoute(data);
                fitMap(points);

                const name = data.hospital_name || 'ปลายทาง';
                if (data.has_driver_position) {
                    statusEl.textContent = 'กำลังเดินทางไป: ' + name;
                } else {
                    statusEl.textContent = 'กำลังเดินทางไป: ' + name + ' (รอพิกัดรถ)';
                }
                statusEl.classList.remove('error');

                updateEtaPanel(data);
                legendEl.style.display = (data.has_destination || data.has_driver_position) ? 'flex' : 'none';

                detailEl.textContent = 'อัปเดตตำแหน่งรถ: ' + formatThaiTime(data.driver_updated_at)
                    + (data.ref_no ? ' · รหัสงาน ' + data.ref_no : '');
            }

            async function poll() {
                try {
                    const res = await fetch(apiUrl, { headers: { 'Accept': 'application/json' } });
                    if (res.status === 404) {
                        setExpired('ไม่พบลิงก์ติดตาม');
                        return;
                    }
                    const data = await res.json();
                    if (data.status === 'expired' || data.status === 'not_found') {
                        setExpired(data.message);
                        return;
                    }
                    if (data.status === 'active') {
                        updateMarkers(data);
                    }
                } catch (e) {
                    statusEl.textContent = 'ไม่สามารถโหลดตำแหน่งได้ — ลองใหม่';
                    statusEl.classList.add('error');
                }
            }

            if (!activeOnLoad) {
                setExpired();
            } else {
                poll();
                pollTimer = setInterval(poll, pollSeconds * 1000);
            }
        })();
    </script>
</body>
</html>
