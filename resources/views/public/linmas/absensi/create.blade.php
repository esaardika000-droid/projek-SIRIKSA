@extends('layouts.app')

@section('title', 'Absensi QR Linmas')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <a href="{{ route('public.keamanan.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke Keamanan &amp; Linmas</a>
        <div class="mt-5 rounded-2xl bg-blue-950 p-6 text-white sm:p-8">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-300">Absensi personel lapangan</p>
            <h1 class="mt-2 text-2xl font-extrabold">{{ $wilayah->jenis === 'kelurahan' ? 'Kelurahan' : 'Desa' }} {{ $wilayah->nama }}</h1>
            <p class="mt-1 text-blue-100">Kecamatan {{ $wilayah->kecamatan->nama }}</p>
        </div>

        @if ($confirmation)
            @php
                $jenisLabel = [
                    'masuk' => 'Masuk Piket/Ronda',
                    'pulang' => 'Selesai Tugas/Pulang',
                    'patroli' => 'Patroli',
                ][$confirmation->jenis_absensi];
            @endphp
            <article class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm" role="status">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><i class="fa-solid fa-check"></i></span>
                    <div>
                        <h2 class="font-extrabold text-emerald-950">Absensi berhasil dicatat</h2>
                        <p class="mt-1 text-sm text-emerald-900">{{ $confirmation->nama_personel }} — {{ $jenisLabel }}</p>
                        <p class="mt-1 text-sm text-emerald-800">{{ $confirmation->waktu_absen->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('d/m/Y H:i:s') }} WIB</p>
                        @if ($confirmation->catatan_lokasi)
                            <p class="mt-2 text-sm text-emerald-900">Catatan: {{ $confirmation->catatan_lokasi }}</p>
                        @endif
                    </div>
                </div>
            </article>
        @endif

        <form method="POST" action="{{ route('public.linmas.absensi.store', $wilayah->qr_token) }}" enctype="multipart/form-data" data-disable-on-submit class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            @csrf
            <input type="hidden" name="form_token" value="{{ $formToken }}">
            @php($manualMode = old('gunakan_nama_manual', $wilayah->personelLinmas->isEmpty()))
            @if ($wilayah->personelLinmas->isNotEmpty())
                <div>
                    <label for="personel_linmas_id" class="mb-2 block text-sm font-bold text-slate-700">Nama personel <span class="text-rose-600">*</span></label>
                    <select id="personel_linmas_id" name="personel_linmas_id" @required(! $manualMode) @disabled($manualMode) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Pilih personel</option>
                        @foreach ($wilayah->personelLinmas as $personel)
                            <option value="{{ $personel->id }}" @selected(old('personel_linmas_id') == $personel->id)>{{ $personel->nama }} — {{ $personel->jabatan_peran }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="personel_linmas_id" value="">
                <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Belum ada personel aktif terdaftar untuk wilayah ini. Silakan isi nama secara manual.</p>
            @endif

            <div class="flex items-center gap-2">
                <input id="gunakan_nama_manual" name="gunakan_nama_manual" type="checkbox" value="1" @checked($manualMode) class="h-4 w-4 rounded border-slate-300 text-blue-900 focus:ring-blue-700">
                <label for="gunakan_nama_manual" class="text-sm font-semibold text-slate-700">Nama belum ada dalam daftar, isi manual</label>
            </div>
            <div data-manual-name-field @class(['hidden' => ! $manualMode])>
                <label for="nama_personel" class="mb-2 block text-sm font-bold text-slate-700">Nama personel sesuai identitas <span class="text-rose-600">*</span></label>
                <input id="nama_personel" name="nama_personel" value="{{ old('nama_personel') }}" maxlength="255" @required($manualMode) @disabled(! $manualMode) autocomplete="name" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>

            <div>
                <label for="jenis_absensi" class="mb-2 block text-sm font-bold text-slate-700">Jenis absensi <span class="text-rose-600">*</span></label>
                <select id="jenis_absensi" name="jenis_absensi" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih jenis absensi</option>
                    <option value="masuk" @selected(old('jenis_absensi') === 'masuk')>Masuk Piket/Ronda</option>
                    <option value="pulang" @selected(old('jenis_absensi') === 'pulang')>Selesai Tugas/Pulang</option>
                    <option value="patroli" @selected(old('jenis_absensi') === 'patroli')>Patroli</option>
                </select>
            </div>
            <div>
                <label for="catatan_lokasi" class="mb-2 block text-sm font-bold text-slate-700">Catatan posko/lokasi <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="catatan_lokasi" name="catatan_lokasi" rows="3" maxlength="2000" placeholder="Contoh: mulai piket di posko utama." class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('catatan_lokasi') }}</textarea>
            </div>
            <div>
                <label for="foto_bukti" class="mb-2 block text-sm font-bold text-slate-700">Foto bukti bertugas <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="foto_bukti" name="foto_bukti" type="file" accept=".jpg,.jpeg,.png" class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:font-semibold">
                <p class="mt-1.5 text-xs text-slate-500">JPG atau PNG; maksimal 5 MB. Foto disimpan secara privat.</p>
            </div>
            <p class="rounded-xl bg-blue-50 p-4 text-sm leading-6 text-blue-900"><i class="fa-solid fa-circle-info mr-2"></i>Waktu absensi dicatat otomatis oleh sistem. Pastikan Anda berada di wilayah tugas yang tertera di atas.</p>
            <button type="submit" class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-paper-plane mr-2"></i>Kirim Absensi</button>
        </form>
    </section>
    @pushOnce('scripts')
        <script>
            const manualNameToggle = document.getElementById('gunakan_nama_manual');
            const manualNameField = document.querySelector('[data-manual-name-field]');
            const personelSelect = document.getElementById('personel_linmas_id');
            const manualNameInput = document.getElementById('nama_personel');

            const updateNameInputs = () => {
                const useManualName = manualNameToggle.checked;
                manualNameField.classList.toggle('hidden', !useManualName);
                manualNameInput.disabled = !useManualName;
                manualNameInput.required = useManualName;
                if (personelSelect) {
                    personelSelect.disabled = useManualName;
                    personelSelect.required = !useManualName;
                }
            };

            manualNameToggle.addEventListener('change', updateNameInputs);
            updateNameInputs();
        </script>
    @endPushOnce
@endsection
