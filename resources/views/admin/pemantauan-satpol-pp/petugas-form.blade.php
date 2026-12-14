@extends('layouts.admin')

@section('title', $petugasSatpolPp->exists ? 'Ubah Data Petugas Satpol PP' : 'Tambah Petugas Satpol PP')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.pemantauan-satpol-pp.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke pemantauan</a>
        <h1 class="mt-3 text-3xl font-extrabold text-blue-950">{{ $petugasSatpolPp->exists ? 'Ubah data petugas' : 'Tambah petugas Satpol PP' }}</h1>
    </div>

    <form method="POST" action="{{ $petugasSatpolPp->exists ? route('admin.petugas-satpol-pp.update', $petugasSatpolPp) : route('admin.petugas-satpol-pp.store') }}" class="max-w-3xl space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($petugasSatpolPp->exists)
            @method('PUT')
        @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="nama" class="mb-2 block text-sm font-bold">Nama petugas</label>
                <input id="nama" name="nama" value="{{ old('nama', $petugasSatpolPp->nama) }}" maxlength="150" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
            </div>
            <div>
                <label for="nip_nrp" class="mb-2 block text-sm font-bold">NIP/NRP <span class="font-normal text-slate-500">(opsional)</span></label>
                <input id="nip_nrp" name="nip_nrp" value="{{ old('nip_nrp', $petugasSatpolPp->nip_nrp) }}" maxlength="40" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
            </div>
            <div>
                <label for="regu_bidang" class="mb-2 block text-sm font-bold">Regu/Bidang</label>
                <select id="regu_bidang" name="regu_bidang" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    @foreach ($reguBidangOptions as $reguBidang)
                        <option value="{{ $reguBidang }}" @selected(old('regu_bidang', $petugasSatpolPp->regu_bidang) === $reguBidang)>{{ $reguBidang }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="user_id" class="mb-2 block text-sm font-bold">Akun login petugas</label>
                <select id="user_id" name="user_id" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Belum ditautkan</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) old('user_id', $petugasSatpolPp->user_id) === (string) $user->id)>{{ $user->name }} — {{ $user->email }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Hanya akun dengan peran Petugas yang dapat ditautkan. Profil harus ditautkan agar dapat menerima tugas.</p>
            </div>
            <div>
                <label for="status_tugas" class="mb-2 block text-sm font-bold">Status tugas</label>
                <select id="status_tugas" name="status_tugas" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    @foreach (['siaga' => 'Siaga', 'bertugas' => 'Bertugas', 'selesai' => 'Selesai', 'nonaktif' => 'Nonaktif'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status_tugas', $petugasSatpolPp->status_tugas ?? 'siaga') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="lokasi_terakhir" class="mb-2 block text-sm font-bold">Lokasi terakhir <span class="font-normal text-slate-500">(internal)</span></label>
            <input id="lokasi_terakhir" name="lokasi_terakhir" value="{{ old('lokasi_terakhir', $petugasSatpolPp->lokasi_terakhir) }}" maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
        </div>
        <div>
            <label for="catatan" class="mb-2 block text-sm font-bold">Catatan internal</label>
            <textarea id="catatan" name="catatan" rows="3" maxlength="5000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('catatan', $petugasSatpolPp->catatan) }}</textarea>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.pemantauan-satpol-pp.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Batal</a>
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan petugas</button>
        </div>
    </form>
@endsection
