@extends('layouts.admin')

@section('title', 'Ubah Nama Wilayah dan Koordinat')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.wilayah-linmas.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke data wilayah</a>
        <h1 class="mt-3 text-3xl font-extrabold text-blue-950">Ubah nama wilayah dan koordinat</h1>
    </div>
    <form method="POST" action="{{ route('admin.wilayah-linmas.update', $wilayah) }}" class="max-w-2xl space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @method('PUT')
        <div><p class="text-sm font-semibold text-slate-500">Kecamatan</p><p class="mt-1 font-bold">{{ $wilayah->kecamatan->nama }}</p></div>
        <div><p class="text-sm font-semibold text-slate-500">Jenis wilayah</p><p class="mt-1 font-bold">{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }}</p></div>
        <div>
            <label for="nama" class="mb-2 block text-sm font-bold">Nama desa/kelurahan</label>
            <input id="nama" name="nama" value="{{ old('nama', $wilayah->nama) }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="latitude" class="mb-2 block text-sm font-bold">Latitude pusat wilayah (opsional)</label>
                <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $wilayah->latitude) }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm" aria-describedby="coordinate-help">
            </div>
            <div>
                <label for="longitude" class="mb-2 block text-sm font-bold">Longitude pusat wilayah (opsional)</label>
                <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $wilayah->longitude) }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm" aria-describedby="coordinate-help">
            </div>
        </div>
        <p id="coordinate-help" class="text-sm text-slate-500">Masukkan kedua koordinat agar titik absensi dapat ditempatkan pada peta. Titik adalah sebaran perkiraan di sekitar pusat wilayah, bukan lokasi GPS personel.</p>
        <div>
            <div class="mb-2 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Pilih titik pada peta</h2>
                    <p class="text-xs text-slate-500">Klik lokasi desa/kelurahan untuk mengisi latitude dan longitude.</p>
                </div>
                <p data-coordinate-map-status role="status" class="text-xs text-slate-500"></p>
            </div>
            <div id="wilayah-coordinate-map" class="h-72 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 sm:h-80" role="region" aria-label="Peta untuk memilih koordinat desa atau kelurahan"></div>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.wilayah-linmas.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Batal</a>
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan perubahan</button>
        </div>
    </form>
@endsection

@pushOnce('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endPushOnce

@pushOnce('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (() => {
            const mapElement = document.getElementById('wilayah-coordinate-map');
            const mapStatus = document.querySelector('[data-coordinate-map-status]');
            const latitudeInput = document.getElementById('latitude');
            const longitudeInput = document.getElementById('longitude');
            const sumedangCenter = [-6.8380, 107.9265];
            const initialCoordinates = {{ Illuminate\Support\Js::from($wilayah->latitude !== null && $wilayah->longitude !== null ? [$wilayah->latitude, $wilayah->longitude] : null) }};

            if (!mapElement || !latitudeInput || !longitudeInput || typeof L === 'undefined') {
                if (mapStatus) {
                    mapStatus.textContent = 'Peta tidak dapat dimuat. Koordinat tetap dapat diisi secara manual.';
                }

                return;
            }

            const map = L.map(mapElement, {
                scrollWheelZoom: false,
            }).setView(initialCoordinates || sumedangCenter, initialCoordinates ? 14 : 10);
            const topographicLayer = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                maxZoom: 17,
                attribution: '&copy; OpenTopoMap (CC-BY-SA) &copy; OpenStreetMap contributors',
            }).addTo(map);
            let marker = initialCoordinates ? L.marker(initialCoordinates).addTo(map) : null;

            topographicLayer.on('tileerror', () => {
                if (mapStatus) {
                    mapStatus.textContent = 'Layer peta gagal dimuat. Koordinat tetap dapat diisi secara manual.';
                }
            });

            map.on('click', (event) => {
                const latitude = event.latlng.lat;
                const longitude = event.latlng.lng;

                latitudeInput.value = latitude.toFixed(7);
                longitudeInput.value = longitude.toFixed(7);

                if (marker) {
                    marker.setLatLng(event.latlng);
                } else {
                    marker = L.marker(event.latlng).addTo(map);
                }

                if (mapStatus) {
                    mapStatus.textContent = 'Koordinat terpilih. Simpan perubahan untuk menerapkannya.';
                }
            });
        })();
    </script>
@endPushOnce
