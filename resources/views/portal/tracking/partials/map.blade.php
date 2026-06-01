<div class="portal-track-map-wrap">
    <div id="portal-track-map" class="portal-track-map" role="application" aria-label="แผนที่ติดตามรถ"></div>
    <div class="portal-track-panel">
        <div id="portal-track-status" class="portal-track-status">กำลังโหลดตำแหน่ง…</div>
        <div id="portal-track-eta" class="portal-track-eta" style="display:none"></div>
        <div id="portal-track-detail" class="portal-track-detail"></div>
    </div>
</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
    const apiUrl = @json($apiUrl);
    const pollSeconds = @json($pollSeconds);
    const tileUrl = @json($tileUrl);
    const tileAttribution = @json($tileAttribution ?? '');
    const truckIconUrl = @json(asset('delivery-truck_3774204.svg'));

    const statusEl = document.getElementById('portal-track-status');
    const etaEl = document.getElementById('portal-track-eta');
    const detailEl = document.getElementById('portal-track-detail');

    const map = L.map('portal-track-map', { zoomControl: true }).setView([13.7563, 100.5018], 10);
    L.tileLayer(tileUrl, { maxZoom: 19, attribution: tileAttribution }).addTo(map);
    setTimeout(function () { map.invalidateSize(); }, 100);

    const HOSPITAL_SVG = '<svg viewBox="0 0 24 24"><path fill="#dc2626" d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-1 11h-4v4h-4v-4H6v-4h4V6h4v4h4v4z"/></svg>';
    const vehicleIcon = L.divIcon({
        className: 'portal-track-vehicle-icon',
        html: '<div style="text-align:center"><div style="background:#fff;border:3px solid #16a34a;border-radius:50%;width:44px;height:44px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,.2)"><img src="'+truckIconUrl+'" width="28" height="28" alt=""></div><div style="font-size:10px;font-weight:600;margin-top:2px">รถเก็บขน</div></div>',
        iconSize: [64, 58],
        iconAnchor: [32, 29],
    });

    let destMarker = null, vehicleMarker = null, routeLayer = null, pollTimer = null, lastRouteKey = '';

    function hospitalIcon(label) {
        const safe = String(label || 'โรงพยาบาล').replace(/</g, '&lt;');
        return L.divIcon({
            className: '',
            html: '<div style="text-align:center"><div style="background:#fff;border:3px solid #dc2626;border-radius:10px;width:40px;height:40px;display:flex;align-items:center;justify-content:center">'+HOSPITAL_SVG+'</div><div style="font-size:10px;font-weight:600;max-width:100px;overflow:hidden;text-overflow:ellipsis">'+safe+'</div></div>',
            iconSize: [72, 56],
            iconAnchor: [36, 28],
        });
    }

    function setEnded(message) {
        statusEl.textContent = message || 'ไม่สามารถติดตามตำแหน่งได้แล้ว';
        statusEl.classList.add('portal-track-status--error');
        etaEl.style.display = 'none';
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    }

    function formatThaiTime(iso) {
        if (!iso) return '—';
        try {
            return new Date(iso).toLocaleString('th-TH', { dateStyle: 'short', timeStyle: 'short' });
        } catch (e) { return iso; }
    }

    function updateMap(data) {
        const points = [];
        if (data.hospital_lat != null && data.hospital_lng != null) {
            const ll = [data.hospital_lat, data.hospital_lng];
            const name = data.hospital_name || 'โรงพยาบาล';
            if (!destMarker) destMarker = L.marker(ll, { icon: hospitalIcon(name), zIndexOffset: 100 }).addTo(map);
            else { destMarker.setLatLng(ll); destMarker.setIcon(hospitalIcon(name)); }
            points.push(ll);
        }
        if (data.driver_lat != null && data.driver_lng != null) {
            const ll = [data.driver_lat, data.driver_lng];
            if (!vehicleMarker) vehicleMarker = L.marker(ll, { icon: vehicleIcon, zIndexOffset: 200 }).addTo(map);
            else vehicleMarker.setLatLng(ll);
            points.push(ll);
        }
        if (data.route && data.route.coordinates && data.route.coordinates.length >= 2) {
            const key = JSON.stringify(data.route.coordinates);
            if (key !== lastRouteKey) {
                if (routeLayer) map.removeLayer(routeLayer);
                routeLayer = L.polyline(data.route.coordinates, { color: '#1e88e5', weight: 4, opacity: 0.45 }).addTo(map);
                lastRouteKey = key;
            }
        }
        if (points.length === 1) map.setView(points[0], 14);
        else if (points.length > 1) map.fitBounds(L.latLngBounds(points).pad(0.18));

        statusEl.textContent = 'กำลังเดินทางไป: ' + (data.hospital_name || 'โรงพยาบาล');
        statusEl.classList.remove('portal-track-status--error');

        if (data.eta_label && data.has_driver_position) {
            etaEl.style.display = 'block';
            etaEl.textContent = 'ถึงโดยประมาณ ' + data.eta_label + (data.distance_km != null ? ' · ' + data.distance_km + ' กม.' : '');
        } else {
            etaEl.style.display = 'none';
        }
        detailEl.textContent = 'อัปเดตตำแหน่งรถ: ' + formatThaiTime(data.driver_updated_at);
        map.invalidateSize();
    }

    async function poll() {
        try {
            const res = await fetch(apiUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (data.status === 'ended' || data.status === 'expired' || data.status === 'not_found') {
                setEnded(data.message);
                return;
            }
            if (data.status === 'active') updateMap(data);
        } catch (e) {
            statusEl.textContent = 'ไม่สามารถโหลดตำแหน่งได้';
            statusEl.classList.add('portal-track-status--error');
        }
    }

    poll();
    pollTimer = setInterval(poll, pollSeconds * 1000);
})();
</script>
@endpush
