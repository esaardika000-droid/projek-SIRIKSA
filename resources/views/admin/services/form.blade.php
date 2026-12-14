@extends('layouts.admin')

@section('title', $layanan->exists ? 'Ubah Layanan' : 'Tambah Layanan')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.layanan.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke standar layanan</a>
        <h1 class="mt-3 text-3xl font-extrabold text-blue-950">{{ $layanan->exists ? 'Ubah standar layanan' : 'Tambah standar layanan' }}</h1>
        <p class="mt-2 text-sm text-slate-600">Informasi ini ditampilkan kepada masyarakat pada portal publik.</p>
    </div>
    <form method="POST" action="{{ $layanan->exists ? route('admin.layanan.update', $layanan) : route('admin.layanan.store') }}" class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($layanan->exists) @method('PUT') @endif
        <div>
            <label for="nama_layanan" class="mb-2 block text-sm font-bold">Nama layanan</label>
            <input id="nama_layanan" name="nama_layanan" value="{{ old('nama_layanan', $layanan->nama_layanan) }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
        </div>
        <div>
            <label for="deskripsi" class="mb-2 block text-sm font-bold">Deskripsi layanan</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" required maxlength="5000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('deskripsi', $layanan->deskripsi) }}</textarea>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="waktu_proses" class="mb-2 block text-sm font-bold">Estimasi waktu penyelesaian</label>
                <input id="waktu_proses" name="waktu_proses" value="{{ old('waktu_proses', $layanan->waktu_proses) }}" required maxlength="255" placeholder="Maksimal 3 Hari Kerja" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
            </div>
            <div>
                <label for="standar_waktu_menit" class="mb-2 block text-sm font-bold">SLA penanganan (menit)</label>
                <input id="standar_waktu_menit" name="standar_waktu_menit" type="number" min="1" max="10080" value="{{ old('standar_waktu_menit', $layanan->standar_waktu_menit) }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm" placeholder="Contoh: 60">
                <p class="mt-1 text-xs text-slate-500">Angka ini menjadi batas waktu tugas; tidak diubah otomatis dari estimasi teks.</p>
            </div>
            <div>
                <label for="biaya_layanan" class="mb-2 block text-sm font-bold">Biaya layanan</label>
                <input id="biaya_layanan" name="biaya_layanan" value="{{ old('biaya_layanan', $layanan->biaya_layanan) }}" required maxlength="255" placeholder="GRATIS (Rp 0)" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
            </div>
        </div>
        <div>
            <label for="dasar_hukum" class="mb-2 block text-sm font-bold">Dasar hukum <span class="font-normal text-slate-400">(opsional)</span></label>
            <input id="dasar_hukum" name="dasar_hukum" value="{{ old('dasar_hukum', $layanan->dasar_hukum) }}" maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
        </div>
        <div>
            <label for="persyaratan" class="mb-2 block text-sm font-bold">Persyaratan</label>
            <textarea id="persyaratan" name="persyaratan" rows="5" required maxlength="10000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('persyaratan', $layanan->persyaratan) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Tuliskan satu persyaratan pada setiap baris.</p>
        </div>
        <div>
            <label for="prosedur" class="mb-2 block text-sm font-bold">Prosedur pelayanan</label>
            <textarea id="prosedur" name="prosedur" rows="6" required maxlength="10000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('prosedur', $layanan->prosedur) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Tuliskan satu tahapan pada setiap baris secara berurutan.</p>
        </div>
        <div>
            <label for="is_active" class="mb-2 block text-sm font-bold">Publikasi layanan</label>
            <select id="is_active" name="is_active" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm sm:max-w-xs">
                <option value="1" @selected(old('is_active', $layanan->exists ? (int) $layanan->is_active : 1) == 1)>Aktif &amp; tampil di portal</option>
                <option value="0" @selected(old('is_active', $layanan->exists ? (int) $layanan->is_active : 1) == 0)>Nonaktif</option>
            </select>
        </div>
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.layanan.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-bold text-slate-700 hover:bg-slate-50">Batal</a>
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan layanan</button>
        </div>
    </form>
@endsection
