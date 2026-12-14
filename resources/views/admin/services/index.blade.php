@extends('layouts.admin')

@section('title', 'Standar Layanan')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div><p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Data master</p><h1 class="mt-1 text-3xl font-extrabold text-blue-950">Standar pelayanan</h1><p class="mt-2 text-sm text-slate-600">Kelola persyaratan, estimasi, biaya, dan prosedur layanan.</p></div>
        <a href="{{ route('admin.layanan.create') }}" class="w-fit rounded-xl bg-blue-950 px-4 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-plus mr-2"></i>Tambah layanan</a>
    </div>
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Nama layanan</th><th class="px-5 py-4">Estimasi</th><th class="px-5 py-4">Biaya</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Laporan</th><th class="px-5 py-4"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($layanans as $layanan)
                        <tr>
                            <td class="px-5 py-4"><p class="font-bold text-slate-900">{{ $layanan->nama_layanan }}</p><p class="mt-1 max-w-sm truncate text-xs text-slate-500">{{ $layanan->deskripsi }}</p></td>
                            <td class="px-5 py-4 text-slate-600">{{ $layanan->waktu_proses }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $layanan->biaya_layanan }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $layanan->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $layanan->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="px-5 py-4">{{ $layanan->laporans_count }}</td>
                            <td class="px-5 py-4 text-right"><div class="flex justify-end gap-3"><a href="{{ route('admin.layanan.edit', $layanan) }}" class="font-bold text-blue-900 hover:text-blue-700">Ubah</a>
                                <form method="POST" action="{{ route('admin.layanan.destroy', $layanan) }}" onsubmit="return confirm('Hapus standar layanan ini?')">@csrf @method('DELETE')<button class="font-bold text-rose-700 hover:text-rose-900">Hapus</button></form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Belum ada data standar layanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $layanans->links() }}</div>
    </div>
@endsection
