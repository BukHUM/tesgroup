<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>ติดตามรถเก็บขน — TES</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
        :root {
            --tes-sky: #42a5f5;
            --tes-sky-dark: #1e88e5;
            --tes-sky-soft: #e3f2fd;
            --tes-green: #7cb342;
            --tes-green-dark: #558b2f;
            --tes-green-soft: rgba(124, 179, 66, 0.22);
            --tes-grey: #808285;
            --tes-bg: #f4f7f9;
            --tes-card: #ffffff;
            --tes-text: #111827;
            --tes-text-muted: #6b7280;
            --tes-border: #e5e7eb;
            --tes-radius: 12px;
            --tes-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 4px 14px rgba(66, 165, 245, 0.08);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Google Sans', ui-sans-serif, system-ui, sans-serif;
            background: var(--tes-bg);
            color: var(--tes-text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            background: var(--tes-card);
            border-bottom: 1px solid var(--tes-border);
            box-shadow: var(--tes-shadow);
            flex-shrink: 0;
        }

        .track-header-logo {
            flex-shrink: 0;
            display: block;
            height: 36px;
            width: auto;
            max-width: 148px;
            object-fit: contain;
            object-position: left center;
        }

        .track-header-text {
            min-width: 0;
            border-left: 1px solid #d1d5db;
            padding-left: 14px;
        }

        .track-header-title {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            line-height: 1.3;
            color: var(--tes-sky-dark);
        }

        .track-header-sub {
            margin: 2px 0 0;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--tes-grey);
        }

        .track-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        #map {
            flex: 1;
            min-height: 260px;
            width: 100%;
            border-bottom: 1px solid var(--tes-border);
        }

        .panel {
            margin: 0;
            padding: 14px 16px 16px;
            background: var(--tes-card);
            font-size: 13px;
            line-height: 1.5;
            flex-shrink: 0;
        }

        .status {
            color: var(--tes-text);
            font-weight: 600;
            font-size: 14px;
        }

        .status.error { color: #dc2626; }

        .eta {
            margin-top: 8px;
            padding: 10px 12px;
            background: var(--tes-sky-soft);
            border: 1px solid #bbdefb;
            border-radius: var(--tes-radius);
            color: var(--tes-sky-dark);
            font-weight: 600;
            font-size: 14px;
        }

        .eta.muted-box {
            background: var(--tes-bg);
            border-color: var(--tes-border);
            color: var(--tes-text-muted);
            font-weight: 500;
            font-size: 13px;
        }

        .legend {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 16px;
            margin-top: 10px;
            font-size: 12px;
            color: var(--tes-text-muted);
        }

        .legend-item { display: inline-flex; align-items: center; gap: 6px; }

        .legend-icon {
            width: 20px;
            height: 20px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: var(--tes-card);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .legend-icon.hospital {
            border: 2px solid var(--tes-sky);
            color: var(--tes-sky-dark);
        }

        .legend-icon.vehicle {
            border: 2px solid var(--tes-green);
            padding: 1px;
            overflow: hidden;
        }

        .legend-icon svg { width: 12px; height: 12px; fill: currentColor; }

        .legend-icon .track-truck-img {
            width: 14px;
            height: 14px;
            display: block;
            object-fit: contain;
        }

        .muted {
            color: var(--tes-grey);
            font-size: 12px;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid var(--tes-border);
        }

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
            background: var(--tes-green-soft);
            animation: track-pulse-ring 2.2s ease-out infinite;
        }
        .track-vehicle-pulse.delay {
            animation-delay: 1.1s;
        }
        .track-vehicle-body {
            position: relative;
            z-index: 2;
            width: 52px;
            height: 52px;
            background: #fff;
            border-radius: 50%;
            border: 3px solid var(--tes-green);
            box-shadow:
                0 0 0 2px rgba(124, 179, 66, 0.2),
                0 4px 16px rgba(124, 179, 66, 0.35),
                0 2px 8px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
        }
        .track-truck-img {
            width: 40px;
            height: 40px;
            display: block;
            object-fit: contain;
            pointer-events: none;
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
            background: linear-gradient(145deg, #fff 0%, var(--tes-sky-soft) 100%);
            border-radius: 12px;
            border: 3px solid var(--tes-sky);
            box-shadow:
                0 0 0 2px rgba(66, 165, 245, 0.14),
                0 4px 14px rgba(66, 165, 245, 0.28),
                0 2px 6px rgba(0, 0, 0, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            animation: track-hospital-glow 3s ease-in-out infinite;
        }
        .track-hospital-body svg {
            width: 22px;
            height: 22px;
            fill: var(--tes-sky-dark);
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
        @keyframes track-hospital-glow {
            0%, 100% { box-shadow: 0 0 0 2px rgba(66, 165, 245, 0.14), 0 4px 14px rgba(66, 165, 245, 0.28), 0 2px 6px rgba(0, 0, 0, 0.12); }
            50% { box-shadow: 0 0 0 4px rgba(66, 165, 245, 0.2), 0 4px 18px rgba(66, 165, 245, 0.34), 0 2px 8px rgba(0, 0, 0, 0.14); }
        }
    </style>
</head>
<body>
    <header>
        <img
            src="{{ asset('logo-landscape-white-background.jpg') }}"
            alt="TES Group — Energy for Environment"
            class="track-header-logo"
            width="148"
            height="36"
            decoding="async"
        >
        <div class="track-header-text">
            <h1 class="track-header-title">ติดตามรถเก็บขน</h1>
            <p class="track-header-sub">Energy for Environment</p>
        </div>
    </header>
    <div class="track-main">
    <div id="map" role="application" aria-label="แผนที่ติดตาม"></div>
    <div class="panel">
        <div id="status-line" class="status">{{ $active ? 'กำลังโหลดตำแหน่ง…' : 'การติดตามสิ้นสุดแล้ว' }}</div>
        <div id="eta-line" class="eta muted-box" style="display:none"></div>
        <div class="legend" id="legend" style="display:none">
            <span class="legend-item">
                <span class="legend-icon vehicle" aria-hidden="true">
                    <img src="{{ asset('delivery-truck_3774204.svg') }}" class="track-truck-img" width="14" height="14" alt="">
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

            const truckIconUrl = @json(asset('delivery-truck_3774204.svg'));
            const HOSPITAL_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-1 11h-4v4h-4v-4H6v-4h4V6h4v4h4v4z"/></svg>';

            function vehicleMarkerHtml() {
                return '<div class="track-vehicle-marker">'
                    + '<div class="track-vehicle-wrap">'
                    + '<span class="track-vehicle-pulse"></span>'
                    + '<span class="track-vehicle-pulse delay"></span>'
                    + '<div class="track-vehicle-body">'
                    + '<img src="' + truckIconUrl + '" class="track-truck-img" width="40" height="40" alt="">'
                    + '</div>'
                    + '</div>'
                    + '<div class="track-marker-label">รถเก็บขน</div>'
                    + '</div>';
            }

            const vehicleIcon = L.divIcon({
                className: '',
                html: vehicleMarkerHtml(),
                iconSize: [88, 72],
                iconAnchor: [44, 36],
            });

            function hospitalMarkerHtml(label) {
                const safeLabel = String(label || 'โรงพยาบาล').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return '<div class="track-dest-marker">'
                    + '<div class="track-hospital-wrap">'
                    + '<div class="track-hospital-body">' + HOSPITAL_SVG + '</div>'
                    + '</div>'
                    + '<div class="track-marker-label">' + safeLabel + '</div>'
                    + '</div>';
            }

            function createHospitalIcon(label) {
                return L.divIcon({
                    className: '',
                    html: hospitalMarkerHtml(label),
                    iconSize: [96, 68],
                    iconAnchor: [48, 34],
                });
            }

            function updateVehicleMarker(latlng) {
                if (!vehicleMarker) {
                    vehicleMarker = L.marker(latlng, {
                        icon: vehicleIcon,
                        zIndexOffset: 200,
                    }).addTo(map).bindPopup('ตำแหน่งรถเก็บขนล่าสุด — กำลังเดินทาง');
                    return;
                }
                vehicleMarker.setLatLng(latlng);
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
                    color: '#42a5f5',
                    weight: 5,
                    opacity: data.route.source === 'osrm' ? 0.5 : 0.32,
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
                    updateVehicleMarker(latlng);
                    points.push(latlng);
                } else if (vehicleMarker) {
                    map.removeLayer(vehicleMarker);
                    vehicleMarker = null;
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
