@extends('layouts.admin')

@section('title', 'Jadwal Operasional')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Keamanan &amp; Linmas</p>
            <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Jadwal Operasional</h1>
            <p class="mt-2 text-sm text-slate-600">Pantau jadwal ronda, patroli, kegiatan Linmas, dan permohonan pengamanan masyarakat.</p>
        </div>
        <a href="{{ route('admin.kegiatan-linmas.create') }}" class="w-fit rounded-xl bg-blue-950 px-4 py-3 text-sm font-bold text-white hover:bg-blue-900">
            <i class="fa-solid fa-plus mr-2"></i>Tambah jadwal Linmas
        </a>
    </div>

    <section class="mb-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <form method="GET" action="{{ route('admin.jadwal-operasional.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <div>
                <label for="kecamatan_id" class="mb-1.5 block text-xs font-bold text-slate-600">Kecamatan</label>
                <select id="kecamatan_id" name="kecamatan_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="wilayah_linmas_id" class="mb-1.5 block text-xs font-bold text-slate-600">Desa/Kelurahan</label>
                <select id="wilayah_linmas_id" name="wilayah_linmas_id" @disabled(! ($filters['kecamatan_id'] ?? null)) class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua wilayah</option>
                    @foreach ($wilayahOptions as $wilayah)
                        <option value="{{ $wilayah->id }}" @selected(($filters['wilayah_linmas_id'] ?? null) == $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="dari" class="mb-1.5 block text-xs font-bold text-slate-600">Dari tanggal</label>
                <input id="dari" type="date" name="dari" value="{{ $filters['dari'] }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
            </div>
            <div>
                <label for="sampai" class="mb-1.5 block text-xs font-bold text-slate-600">Sampai tanggal</label>
                <input id="sampai" type="date" name="sampai" value="{{ $filters['sampai'] }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
            </div>
            <div class="flex items-end gap-2">
                <button class="flex-1 rounded-lg bg-blue-950 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-filter mr-1"></i>Filter</button>
                <a href="{{ route('admin.jadwal-operasional.index') }}" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50" aria-label="Hapus filter"><i class="fa-solid fa-xmark"></i></a>
            </div>
        </form>
        <p class="mt-3 text-xs text-slate-500">Jika tanggal tidak diubah, halaman menampilkan jadwal bulan berjalan. Jadwal lama tanpa waktu selesai dihitung dengan estimasi dua jam.</p>
    </section>

    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Jadwal pada rentang ini</p>
            <p class="mt-2 text-3xl font-extrabold text-blue-950">{{ $events->count() }}</p>
        </article>
        <article class="rounded-2xl border {{ $conflictCount ? 'border-rose-200 bg-rose-50' : 'border-emerald-200 bg-emerald-50' }} p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wide {{ $conflictCount ? 'text-rose-700' : 'text-emerald-700' }}">Jadwal terindikasi bentrok</p>
            <p class="mt-2 text-3xl font-extrabold {{ $conflictCount ? 'text-rose-800' : 'text-emerald-800' }}">{{ $conflictCount }}</p>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wide text-amber-800">Wilayah belum terjadwal</p>
            <p class="mt-2 text-3xl font-extrabold text-amber-900">{{ $unscheduledAreas->count() }}</p>
        </article>
    </div>

    @if ($conflictCount > 0)
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i>{{ $conflictCount }} jadwal bertumpang tindih pada desa/kelurahan yang sama. Periksa entri bertanda Bentrok di bawah.
        </div>
    @endif

    @if ($unscheduledAreas->isNotEmpty())
        <section class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <h2 class="font-extrabold text-amber-950"><i class="fa-solid fa-circle-exclamation mr-2"></i>Wilayah belum memiliki jadwal pada rentang ini</h2>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach ($unscheduledAreas as $wilayah)
                    <li class="rounded-full border border-amber-200 bg-white px-3 py-1.5 text-xs font-semibold text-amber-900">
                        {{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }} <span class="font-normal">({{ $wilayah->kecamatan->nama }})</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="overflow-hidden rounded-2xl bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-extrabold text-blue-950">Daftar jadwal</h2>
            <p class="mt-1 text-xs text-slate-500">Bentrok ditentukan dari irisan waktu pada wilayah yang sama. Semua status permohonan pengamanan ditampilkan.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Sumber/Jenis</th>
                        <th class="px-4 py-3">Kegiatan</th>
                        <th class="px-4 py-3">Wilayah</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Indikator</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($events as $event)
                        <tr class="{{ $event['has_conflict'] ? 'bg-rose-50/60' : '' }}">
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">
                                {{ $event['start_at']->format('d/m/Y H:i') }}–{{ $event['end_at']->format('H:i') }} WIB
                                @if ($event['estimated_end'])
                                    <span class="block text-xs text-amber-700">Durasi selesai diperkirakan 2 jam</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $event['source_label'] }}</td>
                            <td class="px-4 py-4 font-semibold text-blue-950">{{ $event['title'] }}</td>
                            <td class="px-4 py-4 text-slate-600">
                                @if ($event['wilayah'])
                                    {{ $event['wilayah']->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $event['wilayah']->nama }}
                                    <span class="block text-xs text-slate-500">{{ $event['wilayah']->kecamatan->nama }}</span>
                                @else
                                    Wilayah tidak tersedia
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                @if ($event['status_label'])
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ $event['status_label'] }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                @if ($event['has_conflict'])
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-800"><i class="fa-solid fa-triangle-exclamation"></i>Bentrok</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-right"><a href="{{ $event['url'] }}" class="whitespace-nowrap font-bold text-blue-900 hover:text-blue-700">Detail <i class="fa-solid fa-arrow-right ml-1"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada jadwal pada rentang tanggal dan wilayah yang dipilih.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
