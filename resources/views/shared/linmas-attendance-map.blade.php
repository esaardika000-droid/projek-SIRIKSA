<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Pantauan bertugas</p>
            <h2 class="mt-1 text-xl font-extrabold text-blue-950">Linmas online / absen masuk</h2>
            <p class="mt-1 text-sm text-slate-500">Masuk terakhir yang belum memiliki catatan Pulang berikutnya, mengikuti filter wilayah dan periode.</p>
        </div>
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="linmas-map-scope" class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-600">Cakupan peta</label>
                <select id="linmas-map-scope" data-linmas-map-scope class="min-w-52 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    <option value="sumedang">Khusus Sumedang</option>
                    <option value="jawa-barat">Jawa Barat</option>
                    <option value="dunia">Peta Dunia</option>
                </select>
            </div>
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-right">
                <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">Total bertugas</p>
                <p class="text-2xl font-extrabold text-emerald-900">{{ number_format($attendanceMap['total'], 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.7fr)_minmax(260px,0.8fr)]">
        <div>
            <div id="linmas-attendance-map" class="h-[360px] overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 sm:h-[440px] lg:h-[520px]" role="region" aria-label="Peta sebaran absensi masuk Linmas"></div>
            <p class="mt-2 text-xs leading-relaxed text-slate-500">
                Batas Kabupaten Sumedang: <a href="https://www.geoboundaries.org/api/current/gbOpen/IDN/ADM2/" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-900 underline">geoBoundaries ADM2</a>, data BPS, WFP, dan OCHA (2020), lisensi CC BY 3.0 IGO.
                <a href="https://data.humdata.org/dataset/indonesia-administrative-boundary-polygons-lines-and-places-levels-0-4b" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-900 underline">Sumber data</a>.
            </p>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                Titik representatif desa bersumber dari OCHA ROAP/BPS via
                <a href="https://data.humdata.org/dataset/84a1d98a-790b-4d66-9d14-bbfa48500802" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-900 underline">Humanitarian Data Exchange (HDX)</a>
                (2020, CC BY-IGO 3.0); titik menunjukkan wilayah, bukan lokasi GPS personel.
            </p>
            <p data-linmas-map-status role="status" class="mt-2 text-sm text-slate-500"></p>
            <noscript><p class="mt-2 text-sm text-amber-800">Aktifkan JavaScript untuk melihat peta dan titik absensi Linmas.</p></noscript>
        </div>

        <aside class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <h3 class="font-extrabold text-blue-950">Absen masuk per wilayah</h3>
            <p class="mt-1 text-xs text-slate-500">Pilih wilayah untuk memusatkan peta.</p>
            <ul class="mt-3 divide-y divide-slate-200">
                @forelse ($attendanceMap['areas'] as $area)
                    <li class="py-3">
                        @if ($area['hasCoordinates'] && $attendanceMap['markers']->isNotEmpty())
                            <button type="button" data-focus-village="{{ $area['wilayahId'] }}" class="flex w-full items-center justify-between gap-3 text-left hover:text-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                <span>
                                    <span class="block text-sm font-bold text-slate-800">{{ $area['wilayah'] }}</span>
                                    <span class="block text-xs text-slate-500">Kecamatan {{ $area['kecamatan'] }}</span>
                                </span>
                                <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-extrabold text-emerald-800">{{ number_format($area['jumlah'], 0, ',', '.') }}</span>
                            </button>
                        @else
                            <div class="flex items-center justify-between gap-3">
                                <span>
                                    <span class="block text-sm font-bold text-slate-800">{{ $area['wilayah'] }}</span>
                                    <span class="block text-xs text-slate-500">Kecamatan {{ $area['kecamatan'] }}{{ $area['hasCoordinates'] ? '' : ' · koordinat belum diatur' }}</span>
                                </span>
                                <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-extrabold text-emerald-800">{{ number_format($area['jumlah'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-slate-500">Belum ada personel yang sedang tercatat bertugas pada periode ini.</li>
                @endforelse
            </ul>
            @if ($attendanceMap['areas']->contains(fn ($area) => ! $area['hasCoordinates']))
                <p class="mt-3 rounded-lg bg-amber-50 p-3 text-xs leading-relaxed text-amber-900">Koordinat pusat wilayah dapat diatur melalui Data Wilayah. Absensi manual dengan nama sama pada wilayah yang sama tidak dapat dibedakan saat mencocokkan catatan Pulang.</p>
            @endif
        </aside>
    </div>
</section>

@pushOnce('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endPushOnce

@pushOnce('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (() => {
            const mapElement = document.getElementById('linmas-attendance-map');
            const mapStatus = document.querySelector('[data-linmas-map-status]');
            const scopeControl = document.querySelector('[data-linmas-map-scope]');
            const points = {{ Illuminate\Support\Js::from($attendanceMap['markers']) }};
            const boundaryUrl = @json(asset('data/sumedang-boundary.geojson'));
            const sumedangCenter = [-6.8380, 107.9265];

            if (!mapElement || typeof L === 'undefined') {
                if (mapStatus) {
                    mapStatus.textContent = 'Peta gagal dimuat. Periksa koneksi internet, lalu muat ulang halaman.';
                }
                return;
            }

            const jawaBaratBounds = L.latLngBounds([[-7.9, 105.0], [-5.7, 109.0]]);
            const map = L.map(mapElement, {
                scrollWheelZoom: false,
                maxBoundsViscosity: 0.9,
            }).setView(sumedangCenter, 10);
            const topographicLayer = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                maxZoom: 17,
                attribution: '&copy; OpenTopoMap (CC-BY-SA) &copy; OpenStreetMap contributors',
            });
            const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            });
            const mapLayers = {
                'Topografi (OpenTopoMap)': topographicLayer,
                'Peta Jalan (OpenStreetMap)': streetLayer,
            };
            const markersByVillage = new Map();
            const allMarkers = [];
            let sumedangBounds = null;
            let activeScope = scopeControl?.value || 'sumedang';

            topographicLayer.addTo(map);
            L.control.layers(mapLayers, null, { position: 'topright' }).addTo(map);

            [topographicLayer, streetLayer].forEach((layer) => {
                layer.on('tileerror', () => {
                    if (mapStatus) {
                        mapStatus.textContent = 'Sebagian ubin peta gagal dimuat. Coba ganti layer atau muat ulang halaman.';
                    }
                });
            });

            const applyScope = (scope) => {
                activeScope = scope;

                if (scope === 'sumedang') {
                    if (!sumedangBounds) {
                        map.setMaxBounds(null);
                        map.flyTo(sumedangCenter, 10);
                        return;
                    }

                    map.setMaxBounds(sumedangBounds.pad(0.08));
                    map.flyTo(sumedangCenter, 10);
                    return;
                }

                if (scope === 'jawa-barat') {
                    map.setMaxBounds(jawaBaratBounds);
                    map.flyToBounds(jawaBaratBounds, { padding: [20, 20], maxZoom: 8 });
                    return;
                }

                map.setMaxBounds(null);
                map.flyTo([0, 0], 2);
            };

            if (scopeControl) {
                scopeControl.addEventListener('change', () => applyScope(scopeControl.value));
            }

            const pointsByVillage = new Map();
            points.forEach((point) => {
                const villagePoints = pointsByVillage.get(point.wilayahId) || [];
                villagePoints.push(point);
                pointsByVillage.set(point.wilayahId, villagePoints);
            });

            pointsByVillage.forEach((villagePoints) => {
                villagePoints.forEach((point, index) => {
                    const angle = (index % 8) * (Math.PI / 4);
                    const radius = 8 + Math.floor(index / 8) * 4;
                    const longitudeScale = 111320 * Math.max(Math.abs(Math.cos(point.latitude * Math.PI / 180)), 0.000001);
                    const position = [
                        point.latitude + ((radius * Math.cos(angle)) / 111320),
                        point.longitude + ((radius * Math.sin(angle)) / longitudeScale),
                    ];
                    const marker = L.marker(position).addTo(map);
                    const popup = document.createElement('div');
                    const title = document.createElement('strong');
                    title.textContent = 'Linmas Aktif Bertugas';
                    popup.appendChild(title);

                    [
                        point.wilayah,
                        'Kecamatan ' + point.kecamatan,
                        'Waktu Masuk: ' + point.waktuMasuk,
                    ].forEach((text) => {
                        const line = document.createElement('p');
                        line.textContent = text;
                        line.style.margin = '4px 0 0';
                        popup.appendChild(line);
                    });

                    marker.bindPopup(popup);
                    const villageId = String(point.wilayahId);
                    const villageMarkers = markersByVillage.get(villageId) || [];
                    villageMarkers.push(marker);
                    markersByVillage.set(villageId, villageMarkers);
                    allMarkers.push(marker);
                });
            });

            if (allMarkers.length === 0 && mapStatus) {
                mapStatus.textContent = 'Belum ada absensi Masuk aktif yang sesuai dengan filter ini.';
            }

            document.querySelectorAll('[data-focus-village]').forEach((button) => {
                button.addEventListener('click', () => {
                    const villageMarkers = markersByVillage.get(button.dataset.focusVillage) || [];
                    if (villageMarkers.length === 1) {
                        map.setView(villageMarkers[0].getLatLng(), 15);
                    } else if (villageMarkers.length > 1) {
                        map.fitBounds(L.featureGroup(villageMarkers).getBounds().pad(0.2));
                    }
                });
            });

            fetch(boundaryUrl, { headers: { Accept: 'application/geo+json, application/json' } })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error('Batas wilayah gagal dimuat.');
                    }

                    return response.json();
                })
                .then((boundaryData) => {
                    const feature = boundaryData.features?.find((item) => item.properties?.shapeName === 'Sumedang');
                    if (!feature || !['Polygon', 'MultiPolygon'].includes(feature.geometry?.type)) {
                        throw new Error('Geometri batas Kabupaten Sumedang tidak tersedia.');
                    }

                    const boundaryLayer = L.geoJSON(feature, {
                        style: { color: '#047857', weight: 2, fillOpacity: 0 },
                        interactive: false,
                    });
                    sumedangBounds = boundaryLayer.getBounds();

                    const polygons = feature.geometry.type === 'Polygon'
                        ? [feature.geometry.coordinates]
                        : feature.geometry.coordinates;
                    const districtRings = polygons
                        .filter((polygon) => Array.isArray(polygon[0]))
                        .map((polygon) => polygon[0].map(([longitude, latitude]) => [latitude, longitude]));
                    const worldRing = [
                        [-85.05112878, -180],
                        [-85.05112878, 180],
                        [85.05112878, 180],
                        [85.05112878, -180],
                    ];
                    const outsideMask = L.polygon([worldRing, ...districtRings], {
                        color: '#0f172a',
                        opacity: 0,
                        weight: 0,
                        fillColor: '#0f172a',
                        fillOpacity: 0.32,
                        fillRule: 'evenodd',
                        interactive: false,
                    }).addTo(map);

                    outsideMask.bringToBack();
                    boundaryLayer.addTo(map);
                    applyScope(activeScope);
                })
                .catch(() => {
                    if (mapStatus) {
                        mapStatus.textContent = 'Batas Kabupaten Sumedang gagal dimuat. Cakupan Sumedang tidak dapat dikunci; coba muat ulang halaman.';
                    }
                });
        })();
    </script>
@endPushOnce
