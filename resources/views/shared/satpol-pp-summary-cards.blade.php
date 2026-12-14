<div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
    <article class="rounded-2xl border border-sky-100 bg-sky-50 p-4 sm:p-5">
        <p class="text-xs font-bold uppercase tracking-wide text-sky-800">Petugas aktif / bertugas</p>
        <p class="mt-2 text-2xl font-extrabold text-sky-950">{{ number_format($stats['siaga'] + $stats['bertugas'], 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-sky-800">{{ number_format($stats['siaga'], 0, ',', '.') }} siaga · {{ number_format($stats['bertugas'], 0, ',', '.') }} bertugas</p>
    </article>
    <article class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4 sm:p-5">
        <p class="text-xs font-bold uppercase tracking-wide text-indigo-800">Rata-rata respons / standar</p>
        <p class="mt-2 text-lg font-extrabold text-indigo-950">
            @if ($stats['rata_rata_realisasi_menit'] !== null)
                {{ number_format($stats['rata_rata_realisasi_menit'], 1, ',', '.') }} / {{ number_format($stats['rata_rata_standar_menit'], 1, ',', '.') }} menit
            @else
                Belum ada data
            @endif
        </p>
        <p class="mt-1 text-xs text-indigo-800">Tugas selesai bulan ini</p>
    </article>
    <article class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4 sm:p-5">
        <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">Tugas sesuai standar</p>
        <p class="mt-2 text-2xl font-extrabold text-emerald-950">{{ number_format($stats['total_sesuai'], 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-emerald-800">Dari {{ number_format($stats['total_pemantauan_selesai'], 0, ',', '.') }} tugas selesai bulan ini</p>
    </article>
    <article class="rounded-2xl border border-amber-100 bg-amber-50 p-4 sm:p-5">
        <p class="text-xs font-bold uppercase tracking-wide text-amber-800">Tingkat kepatuhan</p>
        <p class="mt-2 text-2xl font-extrabold text-amber-950">
            {{ $stats['tingkat_kepatuhan'] === null ? '—' : number_format($stats['tingkat_kepatuhan'], 1, ',', '.').'%' }}
        </p>
        <p class="mt-1 text-xs text-amber-800">Waktu, prosedur, dan biaya</p>
    </article>
</div>
