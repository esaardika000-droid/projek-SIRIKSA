@extends('layouts.app')

@section('title', 'Ajukan Laporan')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="mb-7">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Pengajuan daring</p>
            <h1 class="mt-2 text-3xl font-extrabold text-blue-950">Formulir layanan dan laporan</h1>
            <p class="mt-3 text-slate-600">Lengkapi informasi berikut. Tanda <span class="text-rose-600">*</span> wajib diisi.</p>
        </div>
        <form method="POST" action="{{ route('public.reports.store') }}" enctype="multipart/form-data" data-disable-on-submit data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            @csrf
            <input type="hidden" name="form_token" value="{{ $formToken }}">
            <div>
                <label for="layanan_id" class="mb-2 block text-sm font-bold text-slate-700">Jenis layanan <span class="text-rose-600">*</span></label>
                <select id="layanan_id" name="layanan_id" data-service-select required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    <option value="">Pilih layanan</option>
                    @foreach ($layanans as $layanan)
                        <option value="{{ $layanan->id }}" data-form-type="{{ $layanan->submissionFormType() }}" @selected(old('layanan_id', $selectedLayanan) == $layanan->id)>{{ $layanan->nama_layanan }} — {{ $layanan->biaya_layanan }}</option>
                    @endforeach
                </select>
                @if ($layanans->isEmpty())<p class="mt-2 text-sm text-rose-700">Belum ada layanan aktif yang dapat diajukan.</p>@endif
            </div>
            <div>
                <label for="nama_pelapor" class="mb-2 block text-sm font-bold text-slate-700">Nama lengkap <span class="text-rose-600">*</span></label>
                <input id="nama_pelapor" name="nama_pelapor" value="{{ old('nama_pelapor') }}" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>
            <div>
                <label for="kontak_pelapor" class="mb-2 block text-sm font-bold text-slate-700">NIK / WhatsApp / Email aktif <span class="text-rose-600">*</span></label>
                <input id="kontak_pelapor" name="kontak_pelapor" value="{{ old('kontak_pelapor') }}" required maxlength="255" autocomplete="off" placeholder="Kontak yang dapat dihubungi petugas" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                <p class="mt-1.5 text-xs text-slate-500">Masukkan sekurang-kurangnya satu identitas atau kontak yang aktif.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div data-searchable-control>
                    <label for="kecamatan_id" class="mb-2 block text-sm font-bold text-slate-700">Kecamatan <span class="text-rose-600">*</span></label>
                    <input type="search" name="kecamatan_search" value="{{ old('kecamatan_search') }}" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    <select id="kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih kecamatan</option>
                        @foreach ($kecamatans as $kecamatan)
                            <option value="{{ $kecamatan->id }}" @selected(old('kecamatan_id') == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div data-searchable-control>
                    <label for="wilayah_linmas_id" class="mb-2 block text-sm font-bold text-slate-700">Desa/Kelurahan <span class="text-rose-600">*</span></label>
                    <input type="search" name="wilayah_search" value="{{ old('wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." @disabled(! old('kecamatan_id')) class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    <select id="wilayah_linmas_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ old('wilayah_linmas_id') }}" required @disabled(! old('kecamatan_id')) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih desa/kelurahan</option>
                    </select>
                    <p data-area-error role="status" class="mt-2 text-xs text-rose-700"></p>
                </div>
            </div>
            <div>
                <label for="alamat_lokasi" class="mb-2 block text-sm font-bold text-slate-700">Alamat lengkap / Dusun / RT-RW / Patokan lokasi <span class="text-rose-600">*</span></label>
                <textarea id="alamat_lokasi" name="alamat_lokasi" rows="3" maxlength="2000" required placeholder="Tuliskan alamat sedetail mungkin agar petugas dapat menemukan lokasi." class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('alamat_lokasi') }}</textarea>
            </div>
            <div>
                <label for="judul_laporan" class="mb-2 block text-sm font-bold text-slate-700">Judul laporan <span class="text-rose-600">*</span></label>
                <input id="judul_laporan" name="judul_laporan" value="{{ old('judul_laporan') }}" required maxlength="255" placeholder="Ringkas pokok laporan atau permohonan" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>
            <div>
                <label for="uraian_laporan" class="mb-2 block text-sm font-bold text-slate-700">Uraian laporan <span class="text-rose-600">*</span></label>
                <textarea id="uraian_laporan" name="uraian_laporan" rows="5" required minlength="20" maxlength="10000" data-character-counter="uraian-laporan-character-count" aria-describedby="uraian-laporan-counter" placeholder="Jelaskan kebutuhan, kronologi, waktu, dan informasi pendukung secara jelas." class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('uraian_laporan') }}</textarea>
                <p id="uraian-laporan-counter" class="mt-1.5 text-right text-xs text-slate-500">Karakter: <span id="uraian-laporan-character-count" data-character-count>0</span> / 10.000</p>
            </div>

            <fieldset data-service-fields="trantibum" hidden class="space-y-5 rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                <legend class="px-2 text-sm font-extrabold text-blue-950">Rincian gangguan Trantibum</legend>
                <div>
                    <label for="kategori_gangguan" class="mb-2 block text-sm font-bold text-slate-700">Kategori gangguan <span class="text-rose-600">*</span></label>
                    <select id="kategori_gangguan" name="detail_tambahan[kategori_gangguan]" data-dynamic-required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih kategori gangguan</option>
                        @foreach (['PKL/Trotoar', 'Parkir Liar', 'Keributan/Kebisingan', 'Reklame Ilegal', 'Pungli/Ormas', 'Penyakit Masyarakat', 'Lainnya'] as $kategori)
                            <option value="{{ $kategori }}" @selected(old('detail_tambahan.kategori_gangguan') === $kategori)>{{ $kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="waktu_gangguan" class="mb-2 block text-sm font-bold text-slate-700">Waktu kejadian <span class="text-rose-600">*</span></label>
                    <input id="waktu_gangguan" type="datetime-local" name="detail_tambahan[waktu_kejadian]" value="{{ old('detail_tambahan.waktu_kejadian') }}" data-dynamic-required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
            </fieldset>

            <fieldset data-service-fields="perda" hidden class="space-y-5 rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                <legend class="px-2 text-sm font-extrabold text-blue-950">Rincian pelanggaran Perda/Perkada</legend>
                <div>
                    <label for="jenis_pelanggaran" class="mb-2 block text-sm font-bold text-slate-700">Jenis pelanggaran Perda <span class="text-rose-600">*</span></label>
                    <select id="jenis_pelanggaran" name="detail_tambahan[jenis_pelanggaran]" data-dynamic-required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih jenis pelanggaran</option>
                        @foreach (['Bangunan Liar', 'Pelanggaran Usaha/Jam Operasional', 'Perusakan Fasilitas Umum', 'Lainnya'] as $jenis)
                            <option value="{{ $jenis }}" @selected(old('detail_tambahan.jenis_pelanggaran') === $jenis)>{{ $jenis }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="nama_objek" class="mb-2 block text-sm font-bold text-slate-700">Nama objek/usaha <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="nama_objek" name="detail_tambahan[nama_objek]" value="{{ old('detail_tambahan.nama_objek') }}" maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="waktu_pelanggaran" class="mb-2 block text-sm font-bold text-slate-700">Waktu kejadian <span class="text-rose-600">*</span></label>
                    <input id="waktu_pelanggaran" type="datetime-local" name="detail_tambahan[waktu_kejadian]" value="{{ old('detail_tambahan.waktu_kejadian') }}" data-dynamic-required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
            </fieldset>

            <fieldset data-service-fields="satlinmas" hidden class="space-y-5 rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                <legend class="px-2 text-sm font-extrabold text-blue-950">Rincian keamanan lingkungan</legend>
                <div>
                    <label for="kategori_keamanan" class="mb-2 block text-sm font-bold text-slate-700">Kategori keamanan <span class="text-rose-600">*</span></label>
                    <select id="kategori_keamanan" name="detail_tambahan[kategori_keamanan]" data-dynamic-required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih kategori keamanan</option>
                        @foreach (['Kecolongan/Kehilangan', 'Kerawanan Lingkungan', 'Permintaan Patroli/Pemantauan Linmas', 'Lainnya'] as $kategori)
                            <option value="{{ $kategori }}" @selected(old('detail_tambahan.kategori_keamanan') === $kategori)>{{ $kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="waktu_keamanan" class="mb-2 block text-sm font-bold text-slate-700">Waktu kejadian <span class="text-rose-600">*</span></label>
                    <input id="waktu_keamanan" type="datetime-local" name="detail_tambahan[waktu_kejadian]" value="{{ old('detail_tambahan.waktu_kejadian') }}" data-dynamic-required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
            </fieldset>

            <fieldset data-service-fields="pengamanan" hidden class="space-y-5 rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                <legend class="px-2 text-sm font-extrabold text-blue-950">Rincian kegiatan masyarakat</legend>
                <div>
                    <label for="jenis_kegiatan" class="mb-2 block text-sm font-bold text-slate-700">Jenis kegiatan <span class="text-rose-600">*</span></label>
                    <select id="jenis_kegiatan" name="detail_tambahan[jenis_kegiatan]" data-dynamic-required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih jenis kegiatan</option>
                        @foreach (['Hajatan/Pernikahan', 'Acara Adat/Budaya', 'Kegiatan Keagamaan', 'Keramaian/Olahraga', 'Lainnya'] as $jenis)
                            <option value="{{ $jenis }}" @selected(old('detail_tambahan.jenis_kegiatan') === $jenis)>{{ $jenis }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal_jam_acara" class="mb-2 block text-sm font-bold text-slate-700">Tanggal &amp; jam acara <span class="text-rose-600">*</span></label>
                    <input id="tanggal_jam_acara" type="datetime-local" name="detail_tambahan[tanggal_jam_acara]" value="{{ old('detail_tambahan.tanggal_jam_acara') }}" data-dynamic-required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="tanggal_jam_selesai" class="mb-2 block text-sm font-bold text-slate-700">Tanggal &amp; jam selesai acara <span class="text-rose-600">*</span></label>
                    <input id="tanggal_jam_selesai" type="datetime-local" name="detail_tambahan[tanggal_jam_selesai]" value="{{ old('detail_tambahan.tanggal_jam_selesai') }}" data-dynamic-required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="perkiraan_peserta" class="mb-2 block text-sm font-bold text-slate-700">Perkiraan jumlah peserta/tamu <span class="text-rose-600">*</span></label>
                    <input id="perkiraan_peserta" type="number" name="detail_tambahan[perkiraan_peserta]" value="{{ old('detail_tambahan.perkiraan_peserta') }}" min="1" max="100000" step="1" data-dynamic-required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
            </fieldset>

            <fieldset data-service-fields="ppid" hidden class="space-y-5 rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                <legend class="px-2 text-sm font-extrabold text-blue-950">Rincian informasi dan konsultasi</legend>
                <div>
                    <label for="topik_permohonan" class="mb-2 block text-sm font-bold text-slate-700">Topik permohonan <span class="text-rose-600">*</span></label>
                    <select id="topik_permohonan" name="detail_tambahan[topik_permohonan]" data-dynamic-required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih topik permohonan</option>
                        @foreach (['Permintaan Informasi Publik', 'Konsultasi Perda/Perkada', 'Konsultasi Pembinaan Linmas'] as $topik)
                            <option value="{{ $topik }}" @selected(old('detail_tambahan.topik_permohonan') === $topik)>{{ $topik }}</option>
                        @endforeach
                    </select>
                </div>
            </fieldset>

            <div>
                <label for="file_persyaratan" class="mb-2 block text-sm font-bold text-slate-700">Lampiran persyaratan / bukti foto atau PDF</label>
                <input id="file_persyaratan" name="file_persyaratan" type="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:font-semibold">
                <p class="mt-1.5 text-xs text-slate-500">Format PDF, JPG, atau PNG; maksimal 5 MB.</p>
            </div>
            <div class="flex items-start gap-3 rounded-xl bg-blue-50 p-4 text-sm leading-6 text-blue-900">
                <i class="fa-solid fa-circle-info mt-1"></i><p>Setelah dikirim, simpan nomor tiket yang ditampilkan untuk memantau status pengajuan.</p>
            </div>
            <button type="submit" @disabled($layanans->isEmpty()) class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-50"><i class="fa-solid fa-paper-plane mr-2"></i>Kirim pengajuan</button>
        </form>
    </section>
    @include('shared.linmas-area-select')
    @pushOnce('scripts')
        <script>
            const serviceSelect = document.querySelector('[data-service-select]');
            const serviceGroups = document.querySelectorAll('[data-service-fields]');

            const updateServiceFields = () => {
                const formType = serviceSelect.selectedOptions[0]?.dataset.formType;

                serviceGroups.forEach((group) => {
                    const isActive = group.dataset.serviceFields === formType;
                    group.hidden = !isActive;

                    group.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = !isActive;
                        field.required = isActive && field.hasAttribute('data-dynamic-required');
                    });
                });
            };

            serviceSelect.addEventListener('change', updateServiceFields);
            updateServiceFields();
        </script>
    @endPushOnce
@endsection
