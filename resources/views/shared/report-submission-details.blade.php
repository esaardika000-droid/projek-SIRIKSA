@if ($laporan->judul_laporan)
    <div class="mt-5 border-t border-slate-100 pt-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Judul laporan</p>
        <p class="mt-1 font-semibold text-slate-800">{{ $laporan->judul_laporan }}</p>
    </div>
@endif

@if ($laporan->wilayahLinmas || $laporan->alamat_lokasi)
    <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
        <h2 class="text-sm font-extrabold text-blue-950">Lokasi</h2>
        <dl class="mt-3 grid gap-3 sm:grid-cols-2">
            @if ($laporan->wilayahLinmas?->kecamatan)
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kecamatan</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $laporan->wilayahLinmas->kecamatan->nama }}</dd>
                </div>
            @endif
            @if ($laporan->wilayahLinmas)
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $laporan->wilayahLinmas->jenis === 'kelurahan' ? 'Kelurahan' : 'Desa' }}</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $laporan->wilayahLinmas->nama }}</dd>
                </div>
            @endif
            @if ($laporan->alamat_lokasi)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alamat lengkap / patokan lokasi</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $laporan->alamat_lokasi }}</dd>
                </div>
            @endif
        </dl>
    </div>
@endif

@if ($laporan->detail_tambahan)
    @php
        $detailLabels = [
            'kategori_gangguan' => 'Kategori gangguan',
            'jenis_pelanggaran' => 'Jenis pelanggaran Perda',
            'nama_objek' => 'Nama objek/usaha',
            'kategori_keamanan' => 'Kategori keamanan',
            'waktu_kejadian' => 'Waktu kejadian',
            'jenis_kegiatan' => 'Jenis kegiatan',
            'tanggal_jam_acara' => 'Tanggal dan jam acara',
            'tanggal_jam_selesai' => 'Tanggal dan jam selesai acara',
            'perkiraan_peserta' => 'Perkiraan jumlah peserta/tamu',
            'topik_permohonan' => 'Topik permohonan',
        ];
    @endphp
    <div class="mt-5 rounded-xl border border-blue-100 bg-blue-50/60 p-4">
        <h2 class="text-sm font-extrabold text-blue-950">Rincian layanan</h2>
        <dl class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach ($laporan->detail_tambahan as $key => $value)
                @if (filled($value) && isset($detailLabels[$key]))
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $detailLabels[$key] }}</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm font-semibold text-slate-800">
                            @if (in_array($key, ['waktu_kejadian', 'tanggal_jam_acara', 'tanggal_jam_selesai'], true))
                                {{ \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') }}
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    </div>
                @endif
            @endforeach
        </dl>
    </div>
@endif
