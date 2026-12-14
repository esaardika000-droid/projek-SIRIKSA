@extends('layouts.admin')

@section('title', 'Info Keamanan / Berita')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Keamanan &amp; Linmas</p>
            <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Info Keamanan / Berita</h1>
            <p class="mt-2 text-sm text-slate-600">Kelola informasi keamanan, kewaspadaan, dan patroli di wilayah.</p>
            <p class="mt-2 text-sm font-semibold text-amber-800">{{ number_format($pendingCount) }} kiriman warga menunggu persetujuan.</p>
        </div>
        <a href="{{ route('admin.berita-keamanan.create') }}" class="w-fit rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900">
            <i class="fa-solid fa-plus mr-2"></i>Buat berita
        </a>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.berita-keamanan.index') }}" class="mb-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end">
        <label for="status" class="text-sm font-bold text-blue-950">
            Filter status
            <select id="status" name="status" class="mt-1 block w-full min-w-56 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-normal">
                <option value="">Semua status</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="w-fit rounded-xl bg-blue-950 px-4 py-2.5 text-sm font-bold text-white">Terapkan filter</button>
        @if ($statusFilter)
            <a href="{{ route('admin.berita-keamanan.index') }}" class="w-fit px-3 py-2.5 text-sm font-semibold text-slate-600 hover:text-blue-900">Reset</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-4">Judul / Kategori</th><th class="px-5 py-4">Wilayah</th><th class="px-5 py-4">Pengirim</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Komentar</th><th class="px-5 py-4"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($berita as $item)
                        @php
                            $statusLabel = $statuses[$item->status] ?? ($item->is_published ? 'Terbit' : 'Draf');
                            $statusColor = match ($item->status) {
                                \App\Models\BeritaKeamanan::STATUS_PENDING => 'bg-amber-100 text-amber-800',
                                \App\Models\BeritaKeamanan::STATUS_PUBLISHED => 'bg-emerald-100 text-emerald-800',
                                \App\Models\BeritaKeamanan::STATUS_REJECTED => 'bg-rose-100 text-rose-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-bold text-blue-950">{{ $item->judul }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $item->kategori }} · {{ $item->created_at->format('d/m/Y H:i') }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($item->wilayahLinmas)
                                    <p>{{ $item->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $item->wilayahLinmas->nama }}</p>
                                @else
                                    <p class="text-slate-500">Desa/kelurahan tidak dicantumkan</p>
                                @endif
                                <p class="mt-1 text-xs text-slate-500">Kecamatan {{ $item->kecamatan->nama }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($item->isCitizenSubmission())
                                    <p class="font-semibold">{{ $item->is_anonymous ? 'Anonim' : 'Tampil Nama' }}</p>
                                    <p class="mt-1 text-xs text-slate-600">Nama: {{ $item->nama_pengirim ?: 'Tidak diisi' }}</p>
                                    <p class="mt-1 text-xs text-slate-600">Kontak: {{ $item->kontak_pengirim ?: 'Tidak diisi' }}</p>
                                @else
                                    <span class="text-slate-400">Admin</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusColor }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-4">{{ number_format($item->komentars_count) }}</td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('admin.berita-keamanan.show', $item) }}" class="font-bold text-blue-900">Detail</a>
                                    <a href="{{ route('admin.berita-keamanan.edit', $item) }}" class="font-bold text-emerald-800">Ubah</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Belum ada berita pada status ini. Kiriman warga yang masuk akan tampil di antrean persetujuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $berita->links() }}</div>
    </div>
@endsection
