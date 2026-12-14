@extends('layouts.admin')

@section('title', $kegiatan->exists ? 'Ubah Jadwal Kegiatan Linmas' : 'Tambah Kegiatan Linmas')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.kegiatan-linmas.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke jadwal kegiatan</a>
        <h1 class="mt-3 text-3xl font-extrabold text-blue-950">{{ $kegiatan->exists ? 'Ubah jadwal kegiatan' : 'Tambah kegiatan Linmas' }}</h1>
        <p class="mt-2 text-sm text-slate-600">Tentukan wilayah, waktu, dan personel yang wajib hadir. QR kegiatan dibuat otomatis.</p>
    </div>

    @php
        $selectedPersonelIds = array_map('strval', old('personel_linmas_ids', $selectedPersonelIds));
        $selectedKecamatanId = old('kecamatan_id', $kegiatan->wilayahLinmas?->kecamatan_id);
        $selectedWilayahId = old('wilayah_linmas_id', $kegiatan->wilayah_linmas_id);
        $waktuKegiatan = old(
            'waktu_kegiatan',
            $kegiatan->exists
                ? $kegiatan->waktu_kegiatan->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('Y-m-d\TH:i')
                : now(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('Y-m-d\TH:i')
        );
        $waktuSelesai = old(
            'waktu_selesai',
            $kegiatan->exists
                ? ($kegiatan->waktu_selesai ?? $kegiatan->waktu_kegiatan->copy()->addHours(2))
                    ->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('Y-m-d\TH:i')
                : now(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->addHours(2)->format('Y-m-d\TH:i')
        );
    @endphp

    <form method="POST" action="{{ $kegiatan->exists ? route('admin.kegiatan-linmas.update', $kegiatan) : route('admin.kegiatan-linmas.store') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="max-w-3xl space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($kegiatan->exists) @method('PUT') @endif
        <div>
            <label for="nama" class="mb-2 block text-sm font-bold">Nama kegiatan</label>
            <input id="nama" name="nama" value="{{ old('nama', $kegiatan->nama) }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div data-searchable-control>
                <label for="kecamatan_id" class="mb-2 block text-sm font-bold">Kecamatan</label>
                <input type="search" name="kecamatan_search" value="{{ old('kecamatan_search') }}" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected((string) $selectedKecamatanId === (string) $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div data-searchable-control>
                <label for="wilayah_linmas_id" class="mb-2 block text-sm font-bold">Desa/Kelurahan</label>
                <input type="search" name="wilayah_search" value="{{ old('wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." @disabled(! $selectedKecamatanId) class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="wilayah_linmas_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $selectedWilayahId }}" required @disabled(! $selectedKecamatanId) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih desa/kelurahan</option>
                    @if ($kegiatan->wilayahLinmas)
                        <option value="{{ $kegiatan->wilayahLinmas->id }}" @selected((string) $selectedWilayahId === (string) $kegiatan->wilayahLinmas->id)>{{ $kegiatan->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $kegiatan->wilayahLinmas->nama }}</option>
                    @endif
                </select>
                <p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p>
            </div>
        </div>
        <div>
            <label for="waktu_kegiatan" class="mb-2 block text-sm font-bold">Tanggal dan waktu kegiatan</label>
            <input id="waktu_kegiatan" name="waktu_kegiatan" type="datetime-local" value="{{ $waktuKegiatan }}" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
        </div>
        <div>
            <label for="waktu_selesai" class="mb-2 block text-sm font-bold">Tanggal dan waktu selesai</label>
            <input id="waktu_selesai" name="waktu_selesai" type="datetime-local" value="{{ $waktuSelesai }}" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
        </div>
        <div>
            <label for="deskripsi" class="mb-2 block text-sm font-bold">Keterangan <span class="font-normal text-slate-400">(opsional)</span></label>
            <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="5000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('deskripsi', $kegiatan->deskripsi) }}</textarea>
        </div>
        <div>
            <label for="personel_linmas_ids" class="mb-2 block text-sm font-bold">Personel wajib hadir</label>
            <input type="search" data-personel-search aria-label="Cari nama personel" placeholder="Cari nama personel..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            <select id="personel_linmas_ids" name="personel_linmas_ids[]" data-personel-select multiple required size="8" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                @foreach ($personels as $personel)
                    <option value="{{ $personel->id }}" data-wilayah-id="{{ $personel->wilayah_linmas_id }}" @selected(in_array((string) $personel->id, $selectedPersonelIds, true))>{{ $personel->nama }} — {{ $personel->wilayahLinmas->nama }}</option>
                @endforeach
            </select>
            <p data-personel-no-results hidden role="status" class="mt-2 text-sm text-slate-500">Tidak ada personel yang cocok dengan wilayah dan pencarian nama.</p>
            <p class="mt-2 text-xs leading-5 text-slate-500">Pilih satu atau beberapa personel aktif dari wilayah kegiatan. Persentase kehadiran dihitung dari kegiatan yang ditugaskan kepada mereka.</p>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.kegiatan-linmas.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Batal</a>
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan kegiatan</button>
        </div>
    </form>

    @include('shared.linmas-area-select')
    @pushOnce('scripts')
        <script>
            const activityDistrict = document.getElementById('kecamatan_id');
            const activityArea = document.getElementById('wilayah_linmas_id');
            const activityPersonel = document.querySelector('[data-personel-select]');
            const activityPersonelSearch = document.querySelector('[data-personel-search]');
            const noMatchingPersonel = document.querySelector('[data-personel-no-results]');

            const filterActivityPersonel = () => {
                const searchTerm = activityPersonelSearch.value.trim().toLocaleLowerCase();
                const hasSelectedArea = activityArea.value !== '';
                let visibleCount = 0;

                for (const option of activityPersonel.options) {
                    if (!option.value) {
                        continue;
                    }

                    const belongsToArea = !hasSelectedArea || option.dataset.wilayahId === activityArea.value;
                    const matchesName = option.textContent.toLocaleLowerCase().includes(searchTerm);
                    option.hidden = !belongsToArea || !matchesName;
                    option.disabled = hasSelectedArea && !belongsToArea;
                    if (hasSelectedArea && !belongsToArea) {
                        option.selected = false;
                    } else if (matchesName) {
                        visibleCount++;
                    }
                }

                noMatchingPersonel.hidden = visibleCount > 0;
            };

            activityDistrict.addEventListener('change', () => {
                for (const option of activityPersonel.options) {
                    option.selected = false;
                }
                filterActivityPersonel();
            });
            activityArea.addEventListener('change', filterActivityPersonel);
            activityArea.addEventListener('optionsupdated', filterActivityPersonel);
            activityPersonelSearch.addEventListener('input', filterActivityPersonel);
            filterActivityPersonel();
        </script>
    @endPushOnce
@endsection
