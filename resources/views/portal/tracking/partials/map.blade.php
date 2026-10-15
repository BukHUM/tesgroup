<div class="portal-track-map-wrap portal-track-map-wrap--page" id="portal-track-map-wrap">
    <button type="button" class="portal-track-map-expand" id="portal-track-map-expand" aria-label="ขยายแผนที่เต็มจอ">
        <i class="fas fa-expand" aria-hidden="true"></i>
    </button>
    <div id="portal-track-map" class="portal-track-map portal-track-map--page" role="application" aria-label="แผนที่ติดตามรถ"></div>
    <div class="portal-track-panel">
        <div id="portal-track-map-status" class="portal-track-status">กำลังโหลดแผนที่…</div>
        <div id="portal-track-eta" class="portal-track-eta" style="display:none"></div>
        <div id="portal-track-map-gps" class="portal-track-detail"></div>
    </div>
</div>

@push('scripts')
<x-csp-script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" />
<x-csp-script>
(function () {
    const apiUrl = @json($apiUrl);
    const pollSeconds = @json($pollSeconds);
    const tileUrl = @json($tileUrl);
    const tileAttribution = @json($tileAttribution ?? '');
    const truckIconUrl = @json(asset('delivery-truck_3774204.svg'));
    const appDebug = @json((bool) config('app.debug'));

    const mapWrap = document.getElementById('portal-track-map-wrap');
    const expandBtn = document.getElementById('portal-track-map-expand');

    const statusEl = document.getElementById('portal-track-map-status');
    const etaEl = document.getElementById('portal-track-eta');
    const gpsEl = document.getElementById('portal-track-map-gps');
    const infoEl = document.getElementById('portal-track-info');
    const phaseEl = document.getElementById('portal-track-phase');
    const headlineEl = document.getElementById('portal-track-headline');
    const detailEl = document.getElementById('portal-track-detail');
    const sublineEl = document.getElementById('portal-track-subline');
    const refEl = document.getElementById('portal-track-ref');

    const badgeClasses = ['portal-track-info--live','portal-track-info--queued','portal-track-info--pending','portal-track-info--arrived','portal-track-info--finished','portal-track-info--idle'];

    const map = L.map('portal-track-map', { zoomControl: true, tap: false }).setView([13.7563, 100.5018], 10);
    L.tileLayer(tileUrl, { maxZoom: 19, attribution: tileAttribution }).addTo(map);
    setTimeout(function () { map.invalidateSize(); }, 150);
    window.addEventListener('resize', function () { map.invalidateSize(); });

    const HOSPITAL_SVG = '<svg viewBox="0 0 24 24"><path fill="#dc2626" d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-1 11h-4v4h-4v-4H6v-4h4V6h4v4h4v4z"/></svg>';
    const vehicleIcon = L.divIcon({
        className: 'portal-track-vehicle-icon',
        html: '<div class="portal-track-vehicle-marker">'
            + '<div class="portal-track-vehicle-body">'
            + '<img src="'+truckIconUrl+'" alt="" class="portal-track-vehicle-img">'
            + '</div>'
            + '<div class="portal-track-vehicle-label">รถเก็บขน</div>'
            + '</div>',
        iconSize: [48, 44],
        iconAnchor: [24, 22],
    });

    let destMarker = null, vehicleMarker = null, routeLayer = null, pollTimer = null, lastRouteKey = '';

    function hospitalIcon(label) {
        const safe = String(label || 'โรงพยาบาล').replace(/</g, '&lt;');
        return L.divIcon({
            className: 'portal-track-hospital-icon',
            html: '<div class="portal-track-hospital-marker">'
                + '<div class="portal-track-hospital-body">'+HOSPITAL_SVG+'</div>'
                + '<div class="portal-track-hospital-label">'+safe+'</div>'
                + '</div>',
            iconSize: [56, 48],
            iconAnchor: [28, 24],
        });
    }

    function clearVehicle() {
        if (vehicleMarker) { map.removeLayer(vehicleMarker); vehicleMarker = null; }
        if (routeLayer) { map.removeLayer(routeLayer); routeLayer = null; lastRouteKey = ''; }
    }

    function updateInfoCard(data) {
        if (!infoEl) return;
        badgeClasses.forEach(function (c) { infoEl.classList.remove(c); });
        if (data.situation === 'live') infoEl.classList.add('portal-track-info--live');
        else if (data.situation === 'queued') infoEl.classList.add('portal-track-info--queued');
        else if (data.situation === 'pending') infoEl.classList.add('portal-track-info--pending');
        else if (data.situation === 'arrived') infoEl.classList.add('portal-track-info--arrived');
        else if (data.situation === 'finished') infoEl.classList.add('portal-track-info--finished');
        else infoEl.classList.add('portal-track-info--idle');

        if (phaseEl && data.tracking_label) phaseEl.textContent = data.tracking_label;
        if (headlineEl && data.headline) headlineEl.textContent = data.headline;
        if (detailEl && data.detail) detailEl.textContent = data.detail;
        if (sublineEl && data.subline) {
            sublineEl.innerHTML = '<i class="fab fa-line mr-1" aria-hidden="true"></i>' + data.subline;
        }
        if (refEl) {
            const ref = data.context_ref_no || data.ref_no;
            if (ref) {
                refEl.textContent = 'รหัสงาน ' + ref;
                refEl.classList.remove('hidden');
            } else {
                refEl.classList.add('hidden');
            }
        }
    }

    function formatThaiTime(iso) {
        if (!iso) return '—';
        try {
            return new Date(iso).toLocaleString('th-TH', { dateStyle: 'short', timeStyle: 'short' });
        } catch (e) { return iso; }
    }

    function placeHospital(data) {
        if (data.hospital_lat == null || data.hospital_lng == null) return null;
        const ll = [data.hospital_lat, data.hospital_lng];
        const name = data.hospital_name || 'โรงพยาบาล';
        if (!destMarker) destMarker = L.marker(ll, { icon: hospitalIcon(name), zIndexOffset: 100 }).addTo(map);
        else { destMarker.setLatLng(ll); destMarker.setIcon(hospitalIcon(name)); }
        return ll;
    }

    function fitPoints(points) {
        if (points.length === 0) return;
        if (points.length === 1) map.setView(points[0], 14);
        else map.fitBounds(L.latLngBounds(points).pad(0.18));
        map.invalidateSize();
    }

    function showActive(data) {
        updateInfoCard(data);
        const points = [];
        const hosp = placeHospital(data);
        if (hosp) points.push(hosp);

        if (data.driver_lat != null && data.driver_lng != null) {
            const ll = [data.driver_lat, data.driver_lng];
            if (!vehicleMarker) vehicleMarker = L.marker(ll, { icon: vehicleIcon, zIndexOffset: 200 }).addTo(map);
            else vehicleMarker.setLatLng(ll);
            points.push(ll);
        } else {
            clearVehicle();
        }

        if (data.show_route && data.route && data.route.coordinates && data.route.coordinates.length >= 2) {
            const key = JSON.stringify(data.route.coordinates);
            if (key !== lastRouteKey) {
                if (routeLayer) map.removeLayer(routeLayer);
                routeLayer = L.polyline(data.route.coordinates, { color: '#1e88e5', weight: 4, opacity: 0.45 }).addTo(map);
                lastRouteKey = key;
            }
        } else if (routeLayer) {
            map.removeLayer(routeLayer);
            routeLayer = null;
            lastRouteKey = '';
        }

        fitPoints(points);

        if (data.has_driver_position) {
            statusEl.textContent = 'ตำแหน่งรถบนแผนที่';
            statusEl.classList.remove('portal-track-status--muted', 'portal-track-status--error');
            if (data.show_route && data.eta_label) {
                etaEl.style.display = 'block';
                etaEl.textContent = 'ถึงโดยประมาณ ' + data.eta_label + (data.distance_km != null ? ' · ' + data.distance_km + ' กม.' : '');
            } else {
                etaEl.style.display = 'none';
            }
            if (data.position_is_test && appDebug) {
                gpsEl.textContent = 'ตำแหน่งตัวอย่างจากการตั้งค่าทดสอบบนเว็บ (ไม่ใช่ GPS จริงจากมือถือ)';
            } else if (data.position_is_test) {
                gpsEl.textContent = '';
            } else {
                gpsEl.textContent = 'อัปเดตตำแหน่งล่าสุด: ' + formatThaiTime(data.driver_updated_at);
            }
        } else {
            statusEl.textContent = 'รอพิกัดรถจากแอปพนักงาน';
            statusEl.classList.add('portal-track-status--muted');
            etaEl.style.display = 'none';
            gpsEl.textContent = '';
        }
    }

    function showIdleOrEnded(data) {
        updateInfoCard(data);
        clearVehicle();
        const points = [];
        const hosp = placeHospital(data);
        if (hosp) points.push(hosp);
        fitPoints(points);

        statusEl.textContent = data.situation === 'queued' ? 'รถอยู่ระหว่างให้บริการลูกค้ารายอื่น' : 'ตำแหน่งรถ';
        statusEl.classList.add('portal-track-status--muted');
        statusEl.classList.remove('portal-track-status--error');
        etaEl.style.display = 'none';
        if (data.situation === 'queued') {
            gpsEl.textContent = 'ระบบจะแสดงตำแหน่งเมื่อรถมุ่งหน้ามาที่โรงพยาบาลของท่าน';
        } else if (!data.has_driver_position) {
            gpsEl.textContent = 'ยังไม่มีพิกัดรถ — รอรถออกหรือเริ่มงานเก็บขน หากรอนานกรุณาติดต่อ TES';
        } else {
            gpsEl.textContent = '';
        }
    }

    if (expandBtn && mapWrap) {
        expandBtn.addEventListener('click', function () {
            const expanded = mapWrap.classList.toggle('portal-track-map-wrap--fullscreen');
            expandBtn.setAttribute('aria-label', expanded ? 'ย่อแผนที่' : 'ขยายแผนที่เต็มจอ');
            expandBtn.innerHTML = expanded
                ? '<i class="fas fa-compress" aria-hidden="true"></i>'
                : '<i class="fas fa-expand" aria-hidden="true"></i>';
            setTimeout(function () { map.invalidateSize(); }, 200);
        });
    }

    async function poll() {
        try {
            const res = await fetch(apiUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (data.status === 'active') {
                showActive(data);
                return;
            }
            if (data.status === 'idle' || data.status === 'ended' || data.status === 'expired') {
                showIdleOrEnded(data);
                return;
            }
            if (data.status === 'not_found') {
                statusEl.textContent = 'ไม่พบข้อมูล';
                statusEl.classList.add('portal-track-status--error');
            }
        } catch (e) {
            statusEl.textContent = 'ไม่สามารถโหลดข้อมูลได้ — ลองใหม่';
            statusEl.classList.add('portal-track-status--error');
        }
    }

    poll();
    pollTimer = setInterval(poll, pollSeconds * 1000);
})();
</x-csp-script>
@endpush
