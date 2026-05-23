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
        .legend-icon {
            width: 18px;
            height: 18px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 1px 3px rgba(0,0,0,.18);
        }
        .legend-icon.hospital {
            background: #fff;
            border: 2px solid #dc2626;
            color: #dc2626;
        }
        .legend-icon.vehicle {
            background: linear-gradient(145deg, #22c55e, #15803d);
            border: 2px solid #fff;
            color: #fff;
        }
        .legend-icon .track-truck-wheel,
        .legend-icon .track-truck-wheel-hub {
            animation: none;
        }
        .muted { color: #6b7280; font-size: 12px; margin-top: 4px; }
        .leaflet-control-attribution { font-size: 10px !important; }
        .track-marker-label {
            white-space: nowrap;
            font-size: 11px;
            font-weight: 600;
            color: #111827;
            background: rgba(255,255,255,.95);
            padding: 3px 8px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 2px 6px rgba(0,0,0,.12);
            margin-top: 4px;
            text-align: center;
            max-width: 140px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .track-vehicle-marker,
        .track-dest-marker {
            text-align: center;
            pointer-events: none;
        }
        .track-vehicle-wrap {
            position: relative;
            width: 56px;
            height: 56px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: track-vehicle-float 2.4s ease-in-out infinite;
        }
        .track-vehicle-pulse {
            position: absolute;
            inset: 4px;
            border-radius: 50%;
            background: rgba(34, 197, 94, 0.35);
            animation: track-pulse-ring 2.2s ease-out infinite;
        }
        .track-vehicle-pulse.delay {
            animation-delay: 1.1s;
        }
        .track-vehicle-body {
            position: relative;
            z-index: 2;
            width: 50px;
            height: 50px;
            background: linear-gradient(145deg, #22c55e 0%, #16a34a 55%, #15803d 100%);
            border-radius: 50%;
            border: 3px solid #fff;
            box-shadow:
                0 0 0 2px rgba(22, 163, 74, 0.25),
                0 4px 16px rgba(22, 163, 74, 0.45),
                0 2px 8px rgba(0, 0, 0, 0.22);
            display: flex;
            align-items: center;
            justify-content: center;
            transform: rotate(var(--track-heading, 0deg));
        }
        .track-vehicle-body .track-truck-svg {
            width: 30px;
            height: 38px;
            display: block;
            overflow: visible;
            filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.25));
        }
        .track-truck-body-fill { fill: #fff; }
        .track-truck-cab-fill { fill: #ecfdf5; }
        .track-truck-window { fill: #86efac; }
        .track-truck-bumper { fill: #14532d; }
        .track-truck-wheel {
            fill: #1e293b;
            stroke: #94a3b8;
            stroke-width: 1.2;
            transform-box: fill-box;
            transform-origin: center;
            animation: track-wheel-spin 0.5s linear infinite;
        }
        .track-truck-wheel-hub {
            fill: #cbd5e1;
            transform-box: fill-box;
            transform-origin: center;
            animation: track-wheel-spin 0.5s linear infinite;
        }
        .track-hospital-wrap {
            position: relative;
            width: 48px;
            height: 48px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .track-hospital-body {
            position: relative;
            z-index: 2;
            width: 42px;
            height: 42px;
            background: linear-gradient(145deg, #fff 0%, #fef2f2 100%);
            border-radius: 12px;
            border: 3px solid #dc2626;
            box-shadow:
                0 0 0 2px rgba(220, 38, 38, 0.12),
                0 4px 14px rgba(220, 38, 38, 0.28),
                0 2px 6px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            animation: track-hospital-glow 3s ease-in-out infinite;
        }
        .track-hospital-body svg {
            width: 22px;
            height: 22px;
            fill: #dc2626;
        }
        @keyframes track-pulse-ring {
            0% { transform: scale(0.75); opacity: 0.65; }
            70% { transform: scale(1.85); opacity: 0; }
            100% { transform: scale(1.85); opacity: 0; }
        }
        @keyframes track-vehicle-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-2px); }
        }
        @keyframes track-wheel-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        @keyframes track-hospital-glow {
            0%, 100% { box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.12), 0 4px 14px rgba(220, 38, 38, 0.28), 0 2px 6px rgba(0, 0, 0, 0.15); }
            50% { box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.18), 0 4px 18px rgba(220, 38, 38, 0.36), 0 2px 8px rgba(0, 0, 0, 0.18); }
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
            <span class="legend-item">
                <span class="legend-icon vehicle" aria-hidden="true">
                    <svg class="track-truck-svg" viewBox="0 0 40 52" aria-hidden="true">
                        <rect class="track-truck-body-fill" x="6" y="14" width="28" height="22" rx="2"/>
                        <rect class="track-truck-cab-fill" x="10" y="4" width="20" height="14" rx="2"/>
                        <rect class="track-truck-window" x="13" y="7" width="14" height="7" rx="1"/>
                        <circle class="track-truck-wheel" cx="12" cy="40" r="4"/>
                        <circle class="track-truck-wheel" cx="28" cy="40" r="4"/>
                    </svg>
                </span>
                รถเก็บขน
            </span>
            <span class="legend-item">
                <span class="legend-icon hospital" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-1 11h-4v4h-4v-4H6v-4h4V6h4v4h4v4z"/></svg>
                </span>
                โรงพยาบาล / คลินิก
            </span>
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

            const TRUCK_SVG = '<svg class="track-truck-svg" viewBox="0 0 40 52" aria-hidden="true">'
                + '<rect class="track-truck-bumper" x="11" y="2" width="18" height="3" rx="1"/>'
                + '<rect class="track-truck-cab-fill" x="9" y="5" width="22" height="14" rx="2"/>'
                + '<rect class="track-truck-window" x="12" y="8" width="16" height="7" rx="1"/>'
                + '<rect class="track-truck-body-fill" x="5" y="17" width="30" height="19" rx="2"/>'
                + '<circle class="track-truck-wheel" cx="11" cy="41" r="5"/>'
                + '<circle class="track-truck-wheel-hub" cx="11" cy="41" r="2"/>'
                + '<circle class="track-truck-wheel" cx="29" cy="41" r="5"/>'
                + '<circle class="track-truck-wheel-hub" cx="29" cy="41" r="2"/>'
                + '</svg>';
            const HOSPITAL_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-1 11h-4v4h-4v-4H6v-4h4V6h4v4h4v4z"/></svg>';

            function displayHeading(bearingDeg) {
                if (!Number.isFinite(bearingDeg)) {
                    return 0;
                }
                return Math.round((bearingDeg % 360 + 360) % 360);
            }

            function vehicleMarkerHtml(headingDeg) {
                const heading = displayHeading(headingDeg);
                return '<div class="track-vehicle-marker">'
                    + '<div class="track-vehicle-wrap">'
                    + '<span class="track-vehicle-pulse"></span>'
                    + '<span class="track-vehicle-pulse delay"></span>'
                    + '<div class="track-vehicle-body" style="--track-heading:' + heading + 'deg">' + TRUCK_SVG + '</div>'
                    + '</div>'
                    + '<div class="track-marker-label">รถเก็บขน</div>'
                    + '</div>';
            }

            function hospitalMarkerHtml(label) {
                const safeLabel = String(label || 'โรงพยาบาล').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return '<div class="track-dest-marker">'
                    + '<div class="track-hospital-wrap">'
                    + '<div class="track-hospital-body">' + HOSPITAL_SVG + '</div>'
                    + '</div>'
                    + '<div class="track-marker-label">' + safeLabel + '</div>'
                    + '</div>';
            }

            function createVehicleIcon(headingDeg) {
                return L.divIcon({
                    className: '',
                    html: vehicleMarkerHtml(headingDeg),
                    iconSize: [88, 72],
                    iconAnchor: [44, 36],
                });
            }

            function createHospitalIcon(label) {
                return L.divIcon({
                    className: '',
                    html: hospitalMarkerHtml(label),
                    iconSize: [96, 68],
                    iconAnchor: [48, 34],
                });
            }

            function bearingDeg(from, to) {
                const lat1 = from[0] * Math.PI / 180;
                const lat2 = to[0] * Math.PI / 180;
                const dLng = (to[1] - from[1]) * Math.PI / 180;
                const y = Math.sin(dLng) * Math.cos(lat2);
                const x = Math.cos(lat1) * Math.sin(lat2) - Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLng);
                return (Math.atan2(y, x) * 180 / Math.PI + 360) % 360;
            }

            function setVehicleHeading(marker, headingDeg) {
                if (!marker || !Number.isFinite(headingDeg)) {
                    return;
                }
                const body = marker.getElement()?.querySelector('.track-vehicle-body');
                if (body) {
                    body.style.setProperty('--track-heading', displayHeading(headingDeg) + 'deg');
                }
            }

            function updateVehicleMarker(latlng, headingDeg) {
                if (!vehicleMarker) {
                    vehicleMarker = L.marker(latlng, {
                        icon: createVehicleIcon(headingDeg),
                        zIndexOffset: 200,
                    }).addTo(map).bindPopup('ตำแหน่งรถเก็บขนล่าสุด — กำลังเดินทาง');
                    return;
                }
                vehicleMarker.setLatLng(latlng);
                setVehicleHeading(vehicleMarker, headingDeg);
            }

            function updateHospitalMarker(latlng, hospitalName) {
                const label = hospitalName || 'โรงพยาบาล';
                const popup = 'ปลายทาง: ' + label;
                if (!destMarker) {
                    destMarker = L.marker(latlng, {
                        icon: createHospitalIcon(label),
                        zIndexOffset: 100,
                    }).addTo(map).bindPopup(popup);
                    return;
                }
                destMarker.setLatLng(latlng);
                destMarker.setIcon(createHospitalIcon(label));
                destMarker.setPopupContent(popup);
            }

            let destMarker = null;
            let vehicleMarker = null;
            let routeLayer = null;
            let pollTimer = null;
            let lastRouteKey = '';
            let lastVehicleLatLng = null;
            let vehicleHeading = 0;
            let destHospitalName = 'โรงพยาบาล';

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
                const name = data.hospital_name || destHospitalName || 'โรงพยาบาล';
                if (data.eta_label && data.has_driver_position && data.has_destination) {
                    etaEl.style.display = 'block';
                    etaEl.className = 'eta';
                    let text = 'ถึง ' + name + ' โดยประมาณ ' + data.eta_label;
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
                    etaEl.textContent = 'รอตำแหน่งรถจากแอปพนักงาน — จะแสดงเส้นทางและเวลาถึง ' + name + ' เมื่อมีพิกัดรถ';
                } else {
                    etaEl.style.display = 'none';
                }
            }

            function updateMarkers(data) {
                const points = [];

                if (data.hospital_lat != null && data.hospital_lng != null) {
                    const latlng = [data.hospital_lat, data.hospital_lng];
                    destHospitalName = data.hospital_name || 'โรงพยาบาล';
                    updateHospitalMarker(latlng, destHospitalName);
                    points.push(latlng);
                } else if (destMarker) {
                    map.removeLayer(destMarker);
                    destMarker = null;
                }

                if (data.driver_lat != null && data.driver_lng != null) {
                    const latlng = [data.driver_lat, data.driver_lng];
                    if (lastVehicleLatLng) {
                        const moved = Math.abs(lastVehicleLatLng[0] - latlng[0]) > 0.00001
                            || Math.abs(lastVehicleLatLng[1] - latlng[1]) > 0.00001;
                        if (moved) {
                            vehicleHeading = bearingDeg(lastVehicleLatLng, latlng);
                        }
                    } else if (data.hospital_lat != null && data.hospital_lng != null) {
                        vehicleHeading = bearingDeg(latlng, [data.hospital_lat, data.hospital_lng]);
                    }
                    updateVehicleMarker(latlng, vehicleHeading);
                    lastVehicleLatLng = latlng.slice();
                    points.push(latlng);
                } else if (vehicleMarker) {
                    map.removeLayer(vehicleMarker);
                    vehicleMarker = null;
                    lastVehicleLatLng = null;
                }

                drawRoute(data);
                fitMap(points);

                const name = data.hospital_name || destHospitalName || 'โรงพยาบาล';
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
