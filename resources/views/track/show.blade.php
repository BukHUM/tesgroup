<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>ติดตามสถานะรถบริการเก็บขน — TES</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
        * { box-sizing: border-box; }
        html {
            height: 100%;
            overflow: hidden;
        }
        body {
            margin: 0;
            font-family: 'Google Sans', ui-sans-serif, system-ui, sans-serif;
            background: #f3f4f6;
            color: #111827;
            display: flex;
            flex-direction: column;
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
        }
        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 16px;
            background: #133e5e;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            min-height: 52px;
            flex-shrink: 0;
        }
        .track-header-logo {
            flex-shrink: 0;
            display: block;
            height: 32px;
            width: auto;
            max-width: 120px;
            object-fit: contain;
            object-position: left center;
            /* ทำให้โลโก้เทาเข้มเป็นสีเงินอ่อนบนพื้น header น้ำเงินเข้ม */
            filter: brightness(0) invert(1);
            opacity: 0.88;
        }
        .track-header-title {
            line-height: 1.3;
            min-width: 0;
            margin-left: auto;
            text-align: right;
            flex: 1 1 auto;
        }
        #map {
            flex: 1 1 auto;
            min-height: 0;
            width: 100%;
        }
        .panel {
            flex-shrink: 0;
            padding: 10px 16px 12px;
            background: #fff;
            border-top: 1px solid #e5e7eb;
            font-size: 13px;
            line-height: 1.45;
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
            background: #fff;
            border: 2px solid #16a34a;
            padding: 1px;
            overflow: hidden;
        }
        .legend-icon svg { width: 18px; height: 18px; }
        .legend-icon .track-truck-img {
            width: 14px;
            height: 14px;
            display: block;
            object-fit: contain;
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
            width: 52px;
            height: 52px;
            background: #fff;
            border-radius: 50%;
            border: 3px solid #16a34a;
            box-shadow:
                0 0 0 2px rgba(22, 163, 74, 0.2),
                0 4px 16px rgba(22, 163, 74, 0.35),
                0 2px 8px rgba(0, 0, 0, 0.18);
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
        @keyframes track-hospital-glow {
            0%, 100% { box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.12), 0 4px 14px rgba(220, 38, 38, 0.28), 0 2px 6px rgba(0, 0, 0, 0.15); }
            50% { box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.18), 0 4px 18px rgba(220, 38, 38, 0.36), 0 2px 8px rgba(0, 0, 0, 0.18); }
        }
        @media (max-width: 640px) {
            header {
                padding: 8px 12px;
                min-height: 48px;
                font-size: 13px;
            }
            .track-header-logo {
                height: 28px;
                max-width: 96px;
            }
            .track-header-title {
                font-size: 13px;
                max-width: 62%;
            }
            .panel {
                padding: 8px 12px 10px;
                font-size: 12px;
                line-height: 1.4;
            }
            .eta {
                margin-top: 4px;
                padding: 6px 8px;
                font-size: 12px;
            }
            .legend {
                margin-top: 6px;
                gap: 6px 12px;
                font-size: 11px;
            }
            .muted {
                font-size: 11px;
                margin-top: 2px;
            }
        }
    </style>
</head>
<body>
    <header>
        <img
            src="{{ asset('logo-grayscale-Photoroom.png') }}"
            alt="TES Group"
            class="track-header-logo"
            width="120"
            height="32"
            decoding="async"
        >
        <span class="track-header-title">ติดตามสถานะรถบริการเก็บขน</span>
    </header>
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

    <x-csp-script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" />
    <x-csp-script>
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
            function refreshMapSize() {
                setTimeout(function () { map.invalidateSize(); }, 0);
            }
            refreshMapSize();
            window.addEventListener('resize', refreshMapSize);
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
                refreshMapSize();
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
                refreshMapSize();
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
    </x-csp-script>
</body>
</html>
