@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<style>
    #hospital-map-canvas { z-index: 0; }
    #hospital_map_search_results {
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    }
    .map-search-suggestion {
        cursor: pointer;
        transition: background-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    .map-search-suggestion:hover {
        background-color: #ecfdf5;
    }
    .map-search-suggestion.active {
        background-color: #d1fae5;
        box-shadow: inset 3px 0 0 #059669;
    }
    .map-search-suggestion mark {
        background-color: #fef3c7;
        color: #92400e;
        padding: 1px 3px;
        border-radius: 3px;
        font-weight: 600;
    }
</style>
@endpush

@push('scripts')
<x-csp-script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" />
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const mapCoordsInput = document.getElementById('map_coords');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const preview = document.getElementById('map_coords_preview');
    const modal = document.getElementById('hospital-map-picker-modal');
    const mapStatus = document.getElementById('hospital-map-picker-status');
    const mapSearchInput = document.getElementById('hospital_map_search');
    const mapSearchBtn = document.getElementById('btn_hospital_map_search');
    const mapSearchResults = document.getElementById('hospital_map_search_results');
    const mapSearchResultsList = document.getElementById('hospital_map_search_results_list');
    const geocodeSearchUrl = @json(route('hospitals.geocode-search'));
    const resolveMapUrlUrl = @json(route('hospitals.resolve-map-url'));
    const reverseGeocodeUrl = @json(route('hospitals.reverse-geocode'));
    const addressInput = document.getElementById('hospital_address');
    const form = document.getElementById('hospital-location-fields')?.closest('form');

    if (!mapCoordsInput || !latInput || !lngInput) return;

    const DEFAULT_CENTER = [13.7563, 100.5018];
    const DEFAULT_ZOOM = 6;

    let mapInstance = null;
    let mapMarker = null;
    let pickerLatLng = null;
    let mapUrlResolveToken = 0;
    let pickerSelectedAddress = '';
    let reverseGeocodeToken = 0;
    let addressResolveDebounceTimer = null;

    function parseCoordinates(text) {
        const t = (text || '').trim();
        if (!t) return null;

        let m = t.match(/@(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/);
        if (m) return normalizePair(m[1], m[2]);

        m = t.match(/[?&]q=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/);
        if (m) return normalizePair(m[1], m[2]);

        m = t.match(/[?&]ll=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/);
        if (m) return normalizePair(m[1], m[2]);

        m = t.match(/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/);
        if (m) return normalizePair(m[1], m[2]);

        m = t.match(/(-?\d+(?:\.\d+)?)\s*[,，]\s*(-?\d+(?:\.\d+)?)/);
        if (m) return normalizePair(m[1], m[2]);

        m = t.match(/^(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)$/);
        if (m) return normalizePair(m[1], m[2]);

        return null;
    }

    function normalizePair(lat, lng) {
        const latF = parseFloat(lat);
        const lngF = parseFloat(lng);
        if (Number.isNaN(latF) || Number.isNaN(lngF)) return null;
        if (latF < -90 || latF > 90 || lngF < -180 || lngF > 180) return null;
        return {
            lat: String(latF).replace(/(\.\d*?[1-9])0+$/, '$1').replace(/\.0+$/, ''),
            lng: String(lngF).replace(/(\.\d*?[1-9])0+$/, '$1').replace(/\.0+$/, ''),
        };
    }

    function formatDisplay(lat, lng) {
        return lat + ', ' + lng;
    }

    function syncHiddenFromPair(pair) {
        if (!pair) {
            latInput.value = '';
            lngInput.value = '';
            if (preview) preview.textContent = '';
            notifyCoordsChanged(null);
            return false;
        }
        latInput.value = pair.lat;
        lngInput.value = pair.lng;
        if (preview) {
            preview.textContent = 'บันทึกเป็น: ' + formatDisplay(pair.lat, pair.lng);
            preview.classList.remove('text-red-600');
            preview.classList.add('text-gray-500');
        }
        notifyCoordsChanged(pair);
        scheduleAddressResolve(pair, false);
        return true;
    }

    function notifyCoordsChanged(pair) {
        document.dispatchEvent(new CustomEvent('hospital-coords-changed', {
            detail: pair ? { lat: pair.lat, lng: pair.lng } : { lat: null, lng: null },
        }));
    }

    function addressFieldIsEmpty() {
        return !addressInput || !addressInput.value.trim();
    }

    function maybeFillAddress(text) {
        const value = (text || '').trim();
        if (!addressInput || !value || !addressFieldIsEmpty()) {
            return;
        }
        addressInput.value = value;
    }

    function buildAddressFromSearchItem(item) {
        if (!item) return '';
        const secondary = (item.secondary || '').trim();
        const label = (item.label || '').trim();
        return secondary || label;
    }

    async function fetchReverseGeocodeAddress(lat, lng) {
        const token = ++reverseGeocodeToken;
        try {
            const url = reverseGeocodeUrl
                + '?lat=' + encodeURIComponent(lat)
                + '&lng=' + encodeURIComponent(lng);
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (token !== reverseGeocodeToken || !data.ok || !data.address) {
                return null;
            }
            return String(data.address);
        } catch (err) {
            return null;
        }
    }

    async function resolveAddressForCoords(pair, preferPickerAddress) {
        if (!pair || !addressFieldIsEmpty()) {
            return;
        }
        if (preferPickerAddress !== false && pickerSelectedAddress) {
            maybeFillAddress(pickerSelectedAddress);
            return;
        }
        const address = await fetchReverseGeocodeAddress(pair.lat, pair.lng);
        maybeFillAddress(address);
    }

    function scheduleAddressResolve(pair, preferPickerAddress) {
        clearTimeout(addressResolveDebounceTimer);
        if (!pair || !addressFieldIsEmpty()) {
            return;
        }
        addressResolveDebounceTimer = setTimeout(function () {
            resolveAddressForCoords(pair, preferPickerAddress);
        }, 450);
    }

    function isGoogleMapsUrl(text) {
        const t = (text || '').trim();
        return /^https?:\/\//i.test(t)
            && /(?:maps\.app\.)?goo\.gl\/|google\.com\/maps|maps\.google\.com|g\.page\//i.test(t);
    }

    function applyCoordinatePair(pair) {
        mapCoordsInput.value = formatDisplay(pair.lat, pair.lng);
        syncHiddenFromPair(pair);
        mapCoordsInput.classList.remove('border-red-500');
        return true;
    }

    function showCoordsError(message) {
        if (preview) {
            preview.textContent = message;
            preview.classList.add('text-red-600');
            preview.classList.remove('text-gray-500');
        }
        return false;
    }

    async function resolveGoogleMapsUrl(url) {
        const token = ++mapUrlResolveToken;
        if (preview) {
            preview.textContent = 'กำลังแปลงลิงก์ Google Maps...';
            preview.classList.remove('text-red-600');
            preview.classList.add('text-gray-500');
        }

        try {
            const res = await fetch(resolveMapUrlUrl + '?url=' + encodeURIComponent(url), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (token !== mapUrlResolveToken) return null;
            if (data.ok && data.lat && data.lng) {
                return normalizePair(data.lat, data.lng);
            }
            showCoordsError(data.message || 'ไม่สามารถดึงพิกัดจากลิงก์นี้ได้');
        } catch (err) {
            if (token === mapUrlResolveToken) {
                showCoordsError('แปลงลิงก์ไม่สำเร็จ — ลองอีกครั้งหรือใส่พิกัดตรงๆ');
            }
        }

        return null;
    }

    async function syncFromMapCoordsField() {
        const raw = mapCoordsInput.value.trim();
        if (!raw) {
            syncHiddenFromPair(null);
            mapCoordsInput.classList.add('border-red-500');
            return false;
        }

        let pair = parseCoordinates(raw);
        if (pair) {
            return applyCoordinatePair(pair);
        }

        if (isGoogleMapsUrl(raw)) {
            pair = await resolveGoogleMapsUrl(raw);
            if (pair) {
                return applyCoordinatePair(pair);
            }
            return false;
        }

        return showCoordsError('รูปแบบไม่ถูกต้อง — ใช้ ละติจูด,ลองจิจูด หรือลิงก์ Google Maps');
    }

    mapCoordsInput.addEventListener('input', function () {
        const raw = mapCoordsInput.value.trim();
        if (!raw) {
            syncHiddenFromPair(null);
            if (preview) preview.textContent = '';
            return;
        }
        const pair = parseCoordinates(raw);
        if (pair) {
            applyCoordinatePair(pair);
        } else if (!isGoogleMapsUrl(raw) && preview) {
            preview.textContent = '';
        }
    });
    mapCoordsInput.addEventListener('blur', function () {
        syncFromMapCoordsField();
    });

    window.hospitalFormSyncMapCoords = syncFromMapCoordsField;

    syncFromMapCoordsField();

    function setPickerMarker(latlng, pan) {
        pickerLatLng = latlng;
        if (!mapInstance) return;
        if (mapMarker) {
            mapMarker.setLatLng(latlng);
        } else {
            mapMarker = L.marker(latlng, { draggable: true }).addTo(mapInstance);
            mapMarker.on('dragend', function () {
                const p = mapMarker.getLatLng();
                pickerLatLng = p;
                pickerSelectedAddress = '';
                updatePickerStatus(p.lat, p.lng);
            });
        }
        if (pan) {
            mapInstance.setView(latlng, Math.max(mapInstance.getZoom(), 15));
        }
        updatePickerStatus(latlng.lat, latlng.lng);
    }

    function updatePickerStatus(lat, lng) {
        if (!mapStatus) return;
        const pair = normalizePair(String(lat), String(lng));
        mapStatus.textContent = pair ? formatDisplay(pair.lat, pair.lng) : '—';
    }

    function ensureMap() {
        if (mapInstance || typeof L === 'undefined') return;
        const canvas = document.getElementById('hospital-map-canvas');
        if (!canvas) return;

        mapInstance = L.map(canvas, { scrollWheelZoom: true }).setView(DEFAULT_CENTER, DEFAULT_ZOOM);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(mapInstance);

        mapInstance.on('click', function (e) {
            pickerSelectedAddress = '';
            setPickerMarker(e.latlng, false);
        });
    }

    let mapSearchDebounceTimer = null;
    let mapSearchBusy = false;
    let mapSearchItems = [];

    function escapeMapSearchHtml(text) {
        const d = document.createElement('div');
        d.textContent = text ?? '';
        return d.innerHTML;
    }

    function highlightMapSearchTerm(text, term) {
        if (!term) return escapeMapSearchHtml(text);
        const safe = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const regex = new RegExp('(' + safe + ')', 'gi');
        return escapeMapSearchHtml(text).replace(regex, '<mark>$1</mark>');
    }

    function shortMapPlaceLabel(label) {
        const parts = String(label || '').split(',').map(function (p) { return p.trim(); }).filter(Boolean);
        if (parts.length <= 2) return label;
        return parts.slice(0, 2).join(', ') + '…';
    }

    function hideSearchResults() {
        if (mapSearchResults) {
            mapSearchResults.classList.add('hidden');
        }
        if (mapSearchResultsList) {
            mapSearchResultsList.innerHTML = '';
        }
        mapSearchItems = [];
        mapSearchInput?.setAttribute('aria-expanded', 'false');
    }

    function showMapSearchPanel() {
        mapSearchResults?.classList.remove('hidden');
        mapSearchInput?.setAttribute('aria-expanded', 'true');
    }

    function showMapSearchLoading() {
        if (!mapSearchResultsList) return;
        mapSearchResultsList.innerHTML = ''
            + '<li class="px-4 py-5 text-center text-gray-500">'
            + '<div class="mx-auto mb-2 h-7 w-7 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600"></div>'
            + '<span class="text-xs">กำลังค้นหา...</span></li>';
        showMapSearchPanel();
    }

    function showMapSearchEmpty(message) {
        if (!mapSearchResultsList) return;
        mapSearchResultsList.innerHTML = ''
            + '<li class="px-4 py-5 text-center text-gray-500">'
            + '<div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100">'
            + '<i class="fas fa-map-marker-alt text-gray-400"></i></div>'
            + '<p class="text-sm font-medium text-gray-700">' + escapeMapSearchHtml(message) + '</p>'
            + '<p class="mt-1 text-xs">ลองชื่อโรงพยาบาล ถนน หรือตำบล/อำเภอ</p></li>';
        showMapSearchPanel();
    }

    function applyMapSearchResult(item) {
        const pair = normalizePair(item.lat, item.lng);
        if (!pair) return;
        pickerSelectedAddress = buildAddressFromSearchItem(item);
        ensureMap();
        if (mapInstance) {
            const ll = L.latLng(parseFloat(pair.lat), parseFloat(pair.lng));
            setPickerMarker(ll, true);
        }
        if (mapSearchInput) {
            mapSearchInput.value = item.label.split(',')[0] || item.label;
        }
        if (mapStatus && pickerSelectedAddress) {
            mapStatus.textContent = pickerSelectedAddress;
        }
        hideSearchResults();
    }

    function displayMapSearchResults(items, query) {
        if (!mapSearchResultsList) return;
        mapSearchItems = items;
        mapSearchResultsList.innerHTML = '';

        if (!items.length) {
            showMapSearchEmpty('ไม่พบสถานที่ — ลองคำอื่น');
            return;
        }

        items.forEach(function (item, index) {
            const li = document.createElement('li');
            li.className = 'map-search-suggestion border-b border-gray-100 p-3 last:border-b-0';
            li.setAttribute('role', 'option');
            li.dataset.index = String(index);
            const shortLabel = shortMapPlaceLabel(item.label);
            const secondaryLine = item.secondary ? escapeMapSearchHtml(item.secondary) : '';
            const coordsText = item.lat && item.lng
                ? escapeMapSearchHtml(item.lat) + ', ' + escapeMapSearchHtml(item.lng)
                : '';
            li.innerHTML = ''
                + '<div class="flex items-start gap-3">'
                + '<div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100">'
                + '<i class="fas fa-map-marker-alt text-sm text-emerald-700"></i></div>'
                + '<div class="min-w-0 flex-1">'
                + '<p class="truncate text-sm font-medium text-gray-900">' + highlightMapSearchTerm(shortLabel, query) + '</p>'
                + (secondaryLine ? '<p class="mt-0.5 truncate text-xs text-gray-500">' + secondaryLine + '</p>' : '')
                + (coordsText ? '<p class="mt-1 font-mono text-[11px] text-gray-500">' + coordsText + '</p>' : '')
                + '</div>'
                + '<span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[10px] text-gray-500">' + (index + 1) + '</span>'
                + '</div>';

            li.addEventListener('click', function () {
                applyMapSearchResult(item);
            });
            li.addEventListener('mouseenter', function () {
                mapSearchResultsList.querySelectorAll('.map-search-suggestion').forEach(function (el) {
                    el.classList.remove('active');
                });
                li.classList.add('active');
            });
            mapSearchResultsList.appendChild(li);
        });

        showMapSearchPanel();
    }

    async function fetchMapSearchSuggestions(query, showEmptyToast) {
        if (!mapSearchInput || mapSearchBusy) return;
        const q = query.trim();
        if (q.length < 2) {
            hideSearchResults();
            return;
        }

        mapSearchBusy = true;
        if (mapSearchBtn) mapSearchBtn.disabled = true;
        showMapSearchLoading();

        try {
            const res = await fetch(geocodeSearchUrl + '?q=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || 'ค้นหาไม่สำเร็จ');
            }
            displayMapSearchResults(data.results || [], q);
            if (!data.results?.length && showEmptyToast && data.message && typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'warning', title: 'ไม่พบผลลัพธ์', text: data.message, timer: 2500, showConfirmButton: false });
            }
        } catch (e) {
            hideSearchResults();
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'ค้นหาไม่สำเร็จ', text: e.message || 'ลองอีกครั้งในสักครู่' });
            }
        } finally {
            mapSearchBusy = false;
            if (mapSearchBtn) mapSearchBtn.disabled = false;
        }
    }

    function runMapSearch() {
        if (!mapSearchInput) return;
        const q = mapSearchInput.value.trim();
        if (q.length < 2) {
            hideSearchResults();
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'info', title: 'พิมพ์อย่างน้อย 2 ตัวอักษร', timer: 2000, showConfirmButton: false });
            }
            return;
        }
        fetchMapSearchSuggestions(q, true);
    }

    mapSearchBtn?.addEventListener('click', runMapSearch);

    mapSearchInput?.addEventListener('input', function () {
        const q = mapSearchInput.value.trim();
        clearTimeout(mapSearchDebounceTimer);
        if (q.length < 2) {
            hideSearchResults();
            return;
        }
        mapSearchDebounceTimer = setTimeout(function () {
            fetchMapSearchSuggestions(q, false);
        }, 350);
    });

    mapSearchInput?.addEventListener('keydown', function (e) {
        const suggestions = mapSearchResultsList
            ? mapSearchResultsList.querySelectorAll('.map-search-suggestion')
            : [];
        const active = mapSearchResultsList?.querySelector('.map-search-suggestion.active');

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!suggestions.length) return;
            if (active) {
                active.classList.remove('active');
                const next = active.nextElementSibling;
                (next || suggestions[0]).classList.add('active');
            } else {
                suggestions[0].classList.add('active');
            }
            return;
        }
        if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!suggestions.length) return;
            if (active) {
                active.classList.remove('active');
                const prev = active.previousElementSibling;
                (prev || suggestions[suggestions.length - 1]).classList.add('active');
            } else {
                suggestions[suggestions.length - 1].classList.add('active');
            }
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            if (active && mapSearchItems.length) {
                const idx = parseInt(active.dataset.index || '0', 10);
                if (mapSearchItems[idx]) {
                    applyMapSearchResult(mapSearchItems[idx]);
                }
                return;
            }
            runMapSearch();
            return;
        }
        if (e.key === 'Escape') {
            hideSearchResults();
        }
    });

    function openMapModal() {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');

        const hospitalName = document.getElementById('hospital_name')?.value?.trim();
        if (mapSearchInput && !mapSearchInput.value.trim() && hospitalName) {
            mapSearchInput.value = hospitalName;
        }
        hideSearchResults();
        const prefillQuery = mapSearchInput?.value?.trim() || '';
        if (prefillQuery.length >= 2) {
            fetchMapSearchSuggestions(prefillQuery, false);
        }

        setTimeout(function () {
            ensureMap();
            if (!mapInstance) return;
            mapInstance.invalidateSize();

            const existing = parseCoordinates(mapCoordsInput.value)
                || (latInput.value && lngInput.value ? normalizePair(latInput.value, lngInput.value) : null);

            if (existing) {
                const ll = L.latLng(parseFloat(existing.lat), parseFloat(existing.lng));
                setPickerMarker(ll, true);
            } else {
                pickerLatLng = null;
                if (mapMarker && mapInstance) {
                    mapInstance.removeLayer(mapMarker);
                    mapMarker = null;
                }
                mapInstance.setView(DEFAULT_CENTER, DEFAULT_ZOOM);
                if (mapStatus) mapStatus.textContent = 'คลิกบนแผนที่เพื่อเลือกจุด';
            }
        }, 150);
    }

    function closeMapModal() {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        hideSearchResults();
    }

    document.getElementById('btn_pick_map_coords')?.addEventListener('click', openMapModal);

    modal?.querySelectorAll('[data-dismiss-map-modal]').forEach(function (el) {
        el.addEventListener('click', closeMapModal);
    });

    document.getElementById('btn_confirm_map_coords')?.addEventListener('click', function () {
        if (!pickerLatLng) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'info', title: 'ยังไม่ได้เลือกจุด', text: 'คลิกบนแผนที่เพื่อวางหมุด' });
            }
            return;
        }
        const pair = normalizePair(String(pickerLatLng.lat), String(pickerLatLng.lng));
        if (!pair) return;
        mapCoordsInput.value = formatDisplay(pair.lat, pair.lng);
        syncHiddenFromPair(pair);
        resolveAddressForCoords(pair, true);
        closeMapModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeMapModal();
        }
    });

    document.addEventListener('click', function (e) {
        if (!mapSearchResults || mapSearchResults.classList.contains('hidden')) return;
        const wrap = mapSearchInput?.closest('.relative');
        if (wrap && !wrap.contains(e.target) && e.target !== mapSearchBtn) {
            hideSearchResults();
        }
    });
});
</x-csp-script>
@endpush
