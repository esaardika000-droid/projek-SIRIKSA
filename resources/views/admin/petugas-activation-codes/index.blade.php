@extends('layouts.admin')

@section('title', 'Kode Aktivasi Petugas')

@section('content')
    <section class="space-y-6">
        <div>
            <p class="text-sm font-bold uppercase tracking-wide text-blue-700">Pengelolaan akses petugas</p>
            <h1 class="mt-1 text-2xl font-extrabold text-blue-950">Kode Aktivasi Petugas</h1>
            <p class="mt-2 max-w-3xl text-sm text-slate-600">Terbitkan kode untuk menghubungkan akun baru ke profil Petugas Satpol PP. Kode penuh hanya tersedia di area admin dan disimpan terenkripsi.</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold text-blue-950">Buat kode baru</h2>
            <form method="POST" action="{{ route('admin.petugas-activation-codes.store') }}" class="mt-5 grid gap-5 md:grid-cols-2">
                @csrf
                <div>
                    <label for="petugas_satpol_pp_id" class="mb-2 block text-sm font-bold text-slate-700">Target profil (opsional)</label>
                    <select id="petugas_satpol_pp_id" name="petugas_satpol_pp_id" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Pilih berdasarkan NIP/NRP saat aktivasi</option>
                        @foreach ($petugasProfiles as $profile)
                            <option value="{{ $profile->id }}" @selected(old('petugas_satpol_pp_id') == $profile->id)>
                                {{ $profile->nama }} — {{ $profile->nip_nrp }}
                            </option>
                        @endforeach
                    </select>
                    @error('petugas_satpol_pp_id')
                        <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-slate-500">Jika tidak dipilih, petugas mencocokkan sendiri profil yang belum tertaut memakai NIP/NRP.</p>
                </div>
                <div>
                    <label for="expires_at" class="mb-2 block text-sm font-bold text-slate-700">Berlaku sampai</label>
                    <input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at', $defaultExpiresAt) }}" required class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('expires_at')
                        <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-slate-500">Default tujuh hari dari sekarang. Kode tidak dapat digunakan setelah kedaluwarsa.</p>
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="rounded-xl bg-blue-950 px-5 py-3 font-bold text-white hover:bg-blue-900">
                        <i class="fa-solid fa-key mr-2"></i>Hasilkan Kode Aktivasi
                    </button>
                </div>
            </form>
        </div>

        @if (session('issuedActivationCodeId'))
            @php($issuedCode = $activationCodes->getCollection()->firstWhere('id', session('issuedActivationCodeId')))
            @if ($issuedCode)
                <div class="rounded-2xl border border-emerald-300 bg-emerald-50 p-5 text-emerald-950">
                    <p class="font-bold"><i class="fa-solid fa-circle-check mr-2"></i>Kode aktivasi berhasil dibuat</p>
                    <p class="mt-2 break-all rounded-lg bg-white px-4 py-3 font-mono text-lg font-bold tracking-wider">{{ $issuedCode->code_encrypted }}</p>
                    <p class="mt-2 text-sm">Salin dan bagikan kode ini hanya kepada petugas yang dituju.</p>
                </div>
            @endif
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-bold text-blue-950">Daftar kode aktivasi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Target profil</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Kedaluwarsa</th>
                            <th class="px-5 py-3">Digunakan</th>
                            <th class="px-5 py-3">Dibuat oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($activationCodes as $activationCode)
                            @php($statusLabel = $activationCode->statusLabel())
                            <tr>
                                <td class="max-w-xs break-all px-5 py-4 font-mono text-xs font-semibold text-slate-800">{{ $activationCode->code_encrypted }}</td>
                                <td class="px-5 py-4 text-slate-700">
                                    @if ($activationCode->petugasSatpolPp)
                                        {{ $activationCode->petugasSatpolPp->nama }}<br>
                                        <span class="text-xs text-slate-500">{{ $activationCode->petugasSatpolPp->nip_nrp }}</span>
                                    @else
                                        <span class="text-slate-500">Profil dicocokkan saat aktivasi</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusLabel === 'Aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $activationCode->expires_at->format('d M Y H:i') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $activationCode->used_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $activationCode->createdBy?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada kode aktivasi. Buat kode pertama melalui formulir di atas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($activationCodes->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $activationCodes->links() }}</div>
            @endif
        </div>
    </section>
@endsection
