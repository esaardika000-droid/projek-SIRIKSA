@extends('layouts.admin')

@section('title', $personel->exists ? 'Ubah Personel Linmas' : 'Tambah Personel Linmas')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.personel-linmas.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke personel Linmas</a>
        <h1 class="mt-3 text-3xl font-extrabold text-blue-950">{{ $personel->exists ? 'Ubah personel Linmas' : 'Tambah personel Linmas' }}</h1>
    </div>
    @php
        $selectedKecamatanId = old('kecamatan_id', $personel->wilayahLinmas?->kecamatan_id);
        $selectedWilayahId = old('wilayah_linmas_id', $personel->wilayah_linmas_id);
    @endphp
    <form method="POST" action="{{ $personel->exists ? route('admin.personel-linmas.update', $personel) : route('admin.personel-linmas.store') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="max-w-2xl space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($personel->exists) @method('PUT') @endif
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
                @if ($personel->wilayahLinmas)
                    <option value="{{ $personel->wilayahLinmas->id }}" selected>{{ $personel->wilayahLinmas->nama }}</option>
                @endif
            </select>
            <p data-area-error role="status" class="mt-2 text-xs text-rose-700"></p>
        </div>
        <div>
            <label for="nama" class="mb-2 block text-sm font-bold">Nama personel</label>
            <input id="nama" name="nama" value="{{ old('nama', $personel->nama) }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
        </div>
        <div>
            <label for="jabatan_peran" class="mb-2 block text-sm font-bold">Jabatan/peran</label>
            <input id="jabatan_peran" name="jabatan_peran" value="{{ old('jabatan_peran', $personel->jabatan_peran) }}" required maxlength="255" placeholder="Contoh: Komandan Regu atau Anggota" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
        </div>
        <div>
            <label for="no_hp_posko" class="mb-2 block text-sm font-bold">Nomor HP/posko <span class="font-normal text-slate-400">(opsional)</span></label>
            <input id="no_hp_posko" name="no_hp_posko" value="{{ old('no_hp_posko', $personel->no_hp_posko) }}" maxlength="32" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
        </div>
        <div>
            <label for="status" class="mb-2 block text-sm font-bold">Status</label>
            @if ($personel->exists && in_array($personel->status, ['menunggu_verifikasi', 'ditolak'], true))
                <input type="hidden" name="status" value="{{ $personel->status }}">
                <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">
                    {{ $personel->status === 'menunggu_verifikasi' ? 'Menunggu verifikasi admin' : 'Pendaftaran ditolak' }}
                </p>
            @else
                <select id="status" name="status" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="aktif" @selected(old('status', $personel->status ?? 'aktif') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(old('status', $personel->status) === 'nonaktif')>Nonaktif</option>
                </select>
            @endif
            @if ($personel->catatan_penolakan)
                <p class="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">Catatan penolakan: {{ $personel->catatan_penolakan }}</p>
            @endif
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.personel-linmas.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Batal</a>
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan personel</button>
        </div>
    </form>
    @include('shared.linmas-area-select')
@endsection
