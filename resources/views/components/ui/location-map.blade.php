@props([
    'location' => 'Purwokerto, Jawa Tengah',
    'title' => 'Lokasi Penempatan',
    'height' => 280,
])

@php
    $mapId = 'lacak-map-' . \Illuminate\Support\Str::random(8);
    $cleanLoc = trim(preg_replace('/\s*(&\s*Sekitarnya|\/\s*(Hybrid|Remote|WFO|WFH))/i', '', (string) $location));
    $queryText = $cleanLoc !== '' ? $cleanLoc : 'Purwokerto, Jawa Tengah';
@endphp

@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@endonce

<div class="relative isolate z-0 w-full bg-[#f2f6fb] overflow-hidden" style="height: {{ (int) $height }}px;">
    <div id="{{ $mapId }}" class="w-full h-full"></div>
</div>

<script>
    (function () {
        const initMap = () => {
            const el = document.getElementById(@json($mapId));
            if (!el || el.dataset.mapReady === '1' || typeof L === 'undefined') return;
            el.dataset.mapReady = '1';

            const rawQuery = @json($queryText);
            const labelTitle = @json($title);
            const labelLoc = @json($location ?: 'Indonesia');

            const presets = {
                'purwokerto': [-7.4244, 109.2302],
                'banyumas': [-7.4500, 109.2500],
                'purbalingga': [-7.3886, 109.3636],
                'cilacap': [-7.7279, 109.0059],
                'banjarnegara': [-7.3965, 109.6968],
                'semarang': [-6.9667, 110.4167],
                'yogyakarta': [-7.7956, 110.3695],
                'solo': [-7.5755, 110.8243],
                'jakarta': [-6.2088, 106.8456],
                'bandung': [-6.9175, 107.6191],
                'surabaya': [-7.2575, 112.7521],
            };

            const lower = rawQuery.toLowerCase();
            let coords = [-7.4244, 109.2302];
            let matchedPreset = false;
            for (const key in presets) {
                if (lower.includes(key)) {
                    coords = presets[key];
                    matchedPreset = true;
                    break;
                }
            }

            const map = L.map(el, {
                center: coords,
                zoom: 13,
                scrollWheelZoom: false,
            });

            L.tileLayer('https://mt{s}.google.com/vt/lyrs=m&hl=id&x={x}&y={y}&z={z}', {
                subdomains: ['0', '1', '2', '3'],
                maxZoom: 20,
                attribution: '&copy; Google Maps',
            }).addTo(map);

            const pinIcon = L.divIcon({
                className: '',
                html: '<div style="width:28px;height:28px;background:#0084f4;border:3px solid #ffffff;box-shadow:0 2px 8px rgba(15,23,42,0.35);display:flex;align-items:center;justify-content:center;"><div style="width:8px;height:8px;background:#ffffff;"></div></div>',
                iconSize: [28, 28],
                iconAnchor: [14, 14],
                popupAnchor: [0, -14],
            });

            const marker = L.marker(coords, { icon: pinIcon }).addTo(map);
            const popupWrap = document.createElement('div');
            popupWrap.style.fontFamily = 'Plus Jakarta Sans,sans-serif';
            popupWrap.style.fontSize = '12px';
            const popupTitle = document.createElement('strong');
            popupTitle.textContent = labelTitle;
            const popupLoc = document.createElement('span');
            popupLoc.style.color = '#64748b';
            popupLoc.textContent = labelLoc;
            popupWrap.appendChild(popupTitle);
            popupWrap.appendChild(document.createElement('br'));
            popupWrap.appendChild(popupLoc);
            marker.bindPopup(popupWrap);

            // Ensure map fills container cleanly after layout/resize
            setTimeout(() => map.invalidateSize(), 150);
            window.addEventListener('resize', () => map.invalidateSize());

            if (!matchedPreset && rawQuery.length > 2) {
                fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(rawQuery + ', Indonesia'))
                    .then(r => r.ok ? r.json() : [])
                    .then(data => {
                        if (Array.isArray(data) && data[0]) {
                            const lat = parseFloat(data[0].lat);
                            const lon = parseFloat(data[0].lon);
                            if (!isNaN(lat) && !isNaN(lon)) {
                                map.setView([lat, lon], 13);
                                marker.setLatLng([lat, lon]);
                                map.invalidateSize();
                            }
                        }
                    })
                    .catch(() => {});
            }
        };

        if (document.readyState === 'complete') {
            initMap();
        } else {
            window.addEventListener('load', initMap);
        }
    })();
</script>
