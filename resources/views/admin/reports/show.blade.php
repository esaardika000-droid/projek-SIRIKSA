@extends('layouts.admin')

@section('title', 'Detail Laporan')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.laporan.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke data laporan</a>
        <div class="mt-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
            <div><p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Detail pengajuan</p><h1 class="mt-1 font-mono text-2xl font-extrabold text-blue-950">{{ $laporan->nomor_tiket }}</h1></div>
            <span class="w-fit rounded-full px-3 py-2 text-sm font-bold {{ ['menunggu' => 'bg-amber-100 text-amber-800', 'diproses' => 'bg-blue-100 text-blue-800', 'selesai' => 'bg-emerald-100 text-emerald-800', 'ditolak' => 'bg-rose-100 text-rose-800'][$laporan->status] }}">{{ ['menunggu' => 'Menunggu Verifikasi', 'diproses' => 'Sedang Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'][$laporan->status] }}</span>
        </div>
    </div>
    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <section class="space-y-5">
            <article class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <h2 class="font-extrabold text-blue-950">Informasi pelapor</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama</dt><dd class="mt-1 font-semibold">{{ $laporan->nama_pelapor }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kontak</dt><dd class="mt-1 font-semibold">{{ $laporan->kontak_pelapor }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Layanan</dt><dd class="mt-1 font-semibold">{{ $laporan->layanan->nama_layanan }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal masuk</dt><dd class="mt-1 font-semibold">{{ $laporan->created_at->format('d/m/Y H:i') }}</dd></div>
                </dl>
                @include('shared.report-submission-details', ['laporan' => $laporan])
                <div class="mt-5 border-t border-slate-100 pt-5"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Uraian laporan</p><p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $laporan->uraian_laporan }}</p></div>
                @if ($laporan->file_persyaratan)
                    <a href="{{ route('admin.laporan.attachment', $laporan) }}" class="mt-5 inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-blue-900 hover:bg-slate-50"><i class="fa-solid fa-paperclip mr-2"></i>Unduh lampiran pelapor</a>
                @endif
                <div class="mt-5 border-t border-slate-100 pt-5">
                    <h2 class="font-extrabold text-blue-950">Penugasan lapangan</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        SLA layanan: {{ $laporan->layanan->standar_waktu_menit ? $laporan->layanan->standar_waktu_menit.' menit' : 'belum dikonfigurasi' }}
                        @if ($laporan->deadline_at)
                            · Tenggat {{ $laporan->deadline_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                        @endif
                    </p>
                    @forelse ($laporan->pemantauans as $pemantauan)
                        <article class="mt-3 rounded-xl border border-slate-200 p-4">
                            <p class="font-bold text-blue-950">{{ $pemantauan->petugasSatpolPp->nama }} — {{ $pemantauan->petugasSatpolPp->regu_bidang }}</p>
                            <p class="mt-1 text-sm text-slate-600">Status: {{ ucfirst($pemantauan->status_tugas) }} · Prioritas {{ ucfirst($pemantauan->prioritas) }}</p>
                            @if ($pemantauan->catatan_tindak_lanjut)
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $pemantauan->catatan_tindak_lanjut }}</p>
                            @endif
                            @if ($pemantauan->handoffs->isNotEmpty())
                                <div class="mt-3 border-t border-slate-100 pt-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Riwayat serah-terima</p>
                                    @foreach ($pemantauan->handoffs as $handoff)
                                        <p class="mt-1 text-xs text-slate-600">{{ $handoff->dari_nama ?: 'Penugasan awal' }} → {{ $handoff->ke_nama }} ({{ $handoff->ke_regu_bidang }}) · {{ $handoff->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</p>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @empty
                        @can('manage-users')
                            @if (in_array($laporan->status, \App\Models\Laporan::OPEN_STATUSES, true))
                                <form method="POST" action="{{ route('admin.laporan.assign', $laporan) }}" class="mt-4 space-y-3 rounded-xl bg-slate-50 p-4">
                                    @csrf
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="assign-petugas" class="mb-1 block text-sm font-bold">Petugas penerima</label>
                                            <select id="assign-petugas" name="petugas_satpol_pp_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                                <option value="">Pilih petugas berakun</option>
                                                @foreach ($assignablePetugas->groupBy('regu_bidang') as $reguBidang => $items)
                                                    <optgroup label="{{ $reguBidang }}">
                                                        @foreach ($items as $item)
                                                            <option value="{{ $item->id }}">{{ $item->nama }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="assign-prioritas" class="mb-1 block text-sm font-bold">Prioritas</label>
                                            <select id="assign-prioritas" name="prioritas" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                                @foreach (['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'] as $value => $label)
                                                    <option value="{{ $value }}" @selected(old('prioritas', 'sedang') === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="assign-catatan" class="mb-1 block text-sm font-bold">Catatan tindak lanjut</label>
                                        <textarea id="assign-catatan" name="catatan_tindak_lanjut" rows="2" maxlength="5000" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ old('catatan_tindak_lanjut') }}</textarea>
                                    </div>
                                    @if ($laporan->layanan->standar_waktu_menit === null)
                                        <p class="text-sm text-amber-800">Atur SLA numerik pada Standar Layanan sebelum membuat penugasan.</p>
                                    @elseif ($assignablePetugas->isEmpty())
                                        <p class="text-sm text-amber-800">Hubungkan akun login ke profil Petugas Satpol PP terlebih dahulu.</p>
                                    @else
                                        <button class="rounded-xl bg-blue-950 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-900">Tugaskan ke petugas</button>
                                    @endif
                                </form>
                            @endif
                        @endcan
                    @endforelse
                </div>
            </article>
            @if ($laporan->ulasan)
                <article class="rounded-2xl bg-white p-5 shadow-sm">
                    <h2 class="font-extrabold text-blue-950">Survei Kepuasan Masyarakat</h2>
                    <p class="mt-2 text-amber-500">@for ($star = 1; $star <= 5; $star++)<i class="fa-solid fa-star {{ $star <= $laporan->ulasan->rating ? '' : 'text-slate-200' }}"></i>@endfor <span class="ml-1 text-sm font-bold text-slate-700">{{ $laporan->ulasan->rating }}/5</span></p>
                    @if ($laporan->ulasan->komentar)<p class="mt-2 text-sm text-slate-600">{{ $laporan->ulasan->komentar }}</p>@endif
                </article>
            @endif
        </section>
        <section class="h-fit rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-extrabold text-blue-950">Tindak lanjut</h2>
            <p class="mt-1 text-sm text-slate-500">Perbarui status dan catatan untuk pelapor.</p>
            <form method="POST" action="{{ route('admin.laporan.update', $laporan) }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="status" class="mb-2 block text-sm font-bold">Status laporan</label>
                    <select id="status" name="status" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        @foreach (['menunggu' => 'Menunggu Verifikasi', 'diproses' => 'Sedang Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $laporan->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="catatan_petugas" class="mb-2 block text-sm font-bold">Catatan tindak lanjut</label>
                    <textarea id="catatan_petugas" name="catatan_petugas" rows="5" maxlength="10000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('catatan_petugas', $laporan->catatan_petugas) }}</textarea>
                </div>
                <div>
                    <label for="file_hasil" class="mb-2 block text-sm font-bold">Berkas hasil akhir</label>
                    <input id="file_hasil" name="file_hasil" type="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-3 file:font-semibold">
                    <p class="mt-1 text-xs text-slate-500">PDF, JPG, atau PNG; maksimal 10 MB. Wajib tersedia untuk status selesai.</p>
                    @if ($laporan->file_hasil)<p class="mt-2 text-xs font-semibold text-emerald-700"><i class="fa-solid fa-circle-check mr-1"></i>Berkas hasil sudah diunggah. Pilih berkas baru jika ingin menggantinya.</p>@endif
                </div>
                <button class="w-full rounded-xl bg-blue-950 px-5 py-3 font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan tindak lanjut</button>
            </form>
        </section>
    </div>
@endsection
