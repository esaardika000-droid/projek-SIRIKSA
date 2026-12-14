@extends('layouts.admin')

@section('title', 'Edit Tugas Pemantauan Satpol PP')

@section('content')
    @php
        $statusTugas = old('status_tugas', $pemantauan->status_tugas);
        $statusOptions = match ($pemantauan->status_tugas) {
            'siaga' => ['siaga' => 'Siaga', 'bertugas' => 'Bertugas', 'selesai' => 'Selesai'],
            'bertugas' => ['bertugas' => 'Bertugas', 'selesai' => 'Selesai'],
            default => ['selesai' => 'Selesai'],
        };
        $returnUrl = route('admin.pemantauan-satpol-pp.index', $returnFilters);
    @endphp

    <div class="mb-6">
        <a href="{{ $returnUrl }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke pemantauan</a>
        <h1 class="mt-3 text-3xl font-extrabold text-blue-950">Edit tugas pemantauan</h1>
        <p class="mt-2 text-sm text-slate-600">Perubahan realisasi dan kepatuhan akan langsung tercermin pada ringkasan bulanan.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <p class="font-bold">Periksa kembali data tugas:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.pemantauan-satpol-pp.update', $pemantauan) }}" class="max-w-4xl space-y-6 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @method('PUT')
        @foreach (['regu_bidang', 'status_tugas', 'status_kepatuhan'] as $filterName)
            @if (filled($returnFilters[$filterName] ?? null))
                <input type="hidden" name="return_filters[{{ $filterName }}]" value="{{ $returnFilters[$filterName] }}">
            @endif
        @endforeach

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="petugas_satpol_pp_id" class="mb-2 block text-sm font-bold">Petugas / regu penanggung jawab</label>
                <select id="petugas_satpol_pp_id" name="petugas_satpol_pp_id" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    @foreach ($petugasOptions->groupBy('regu_bidang') as $reguBidang => $petugasGroup)
                        <optgroup label="{{ $reguBidang }}">
                            @foreach ($petugasGroup as $petugas)
                                <option value="{{ $petugas->id }}" @selected((string) old('petugas_satpol_pp_id', $pemantauan->petugas_satpol_pp_id) === (string) $petugas->id)>
                                    {{ $petugas->nama }}{{ $petugas->status_tugas === 'nonaktif' ? ' (profil tidak aktif)' : '' }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Regu/Bidang mengikuti profil petugas. Penggantian penanggung jawab dicatat ke histori serah-terima.</p>
            </div>
            <div>
                <label for="jenis_layanan_tugas" class="mb-2 block text-sm font-bold">Jenis layanan / tugas</label>
                <input id="jenis_layanan_tugas" name="jenis_layanan_tugas" value="{{ old('jenis_layanan_tugas', $pemantauan->jenis_layanan_tugas) }}" maxlength="255" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
            </div>
            <div>
                <label for="status_tugas" class="mb-2 block text-sm font-bold">Status lapangan</label>
                <select id="status_tugas" name="status_tugas" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($statusTugas === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($pemantauan->status_tugas === 'selesai')
                    <p class="mt-1 text-xs text-slate-500">Tugas yang sudah selesai tidak dapat dibuka kembali.</p>
                @endif
            </div>
            <div>
                <label for="standar_waktu_menit" class="mb-2 block text-sm font-bold">Standar waktu (menit)</label>
                <input id="standar_waktu_menit" name="standar_waktu_menit" type="number" min="1" max="10080" value="{{ old('standar_waktu_menit', $pemantauan->standar_waktu_menit) }}" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                <p class="mt-1 text-xs text-slate-500">Nilai minimum 1 menit, maksimum 7 hari.</p>
            </div>
            <div>
                <label for="waktu_mulai" class="mb-2 block text-sm font-bold">Waktu mulai (WIB)</label>
                <input id="waktu_mulai" name="waktu_mulai" type="datetime-local" value="{{ old('waktu_mulai', $pemantauan->waktu_mulai?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
            </div>
            <div>
                <label for="waktu_selesai" class="mb-2 block text-sm font-bold">Waktu selesai (WIB)</label>
                <input id="waktu_selesai" name="waktu_selesai" type="datetime-local" value="{{ old('waktu_selesai', $pemantauan->waktu_selesai?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                <p class="mt-1 text-xs text-slate-500">Wajib diisi untuk status Selesai dan harus setelah waktu mulai.</p>
            </div>
            <div>
                <label for="realisasi_waktu_menit" class="mb-2 block text-sm font-bold">Realisasi waktu (menit)</label>
                <input id="realisasi_waktu_menit" name="realisasi_waktu_menit" type="number" min="1" max="10080" value="{{ old('realisasi_waktu_menit', $pemantauan->realisasi_waktu_menit) }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                <p class="mt-1 text-xs text-slate-500">Untuk tugas selesai wajib diisi; admin dapat mengoreksi nilai hasil verifikasi.</p>
            </div>
            <div>
                <label for="sesuai_prosedur" class="mb-2 block text-sm font-bold">Kesesuaian prosedur</label>
                <select id="sesuai_prosedur" name="sesuai_prosedur" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="1" @selected((string) old('sesuai_prosedur', (int) $pemantauan->sesuai_prosedur) === '1')>Sesuai</option>
                    <option value="0" @selected((string) old('sesuai_prosedur', (int) $pemantauan->sesuai_prosedur) === '0')>Perlu Evaluasi</option>
                </select>
            </div>
            <div>
                <label for="status_biaya" class="mb-2 block text-sm font-bold">Kesesuaian biaya</label>
                <select id="status_biaya" name="status_biaya" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    @foreach (['gratis' => 'Gratis', 'sesuai_standar' => 'Sesuai standar biaya', 'tidak_sesuai' => 'Tidak sesuai'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status_biaya', $pemantauan->status_biaya) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status_kepatuhan" class="mb-2 block text-sm font-bold">Status kepatuhan</label>
                <select id="status_kepatuhan" name="status_kepatuhan" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="belum_selesai" @selected(old('status_kepatuhan', $pemantauan->status_kepatuhan ?? 'belum_selesai') === 'belum_selesai')>Belum Selesai</option>
                    <option value="sesuai" @selected(old('status_kepatuhan', $pemantauan->status_kepatuhan) === 'sesuai')>Sesuai Standar</option>
                    <option value="tidak_sesuai" @selected(old('status_kepatuhan', $pemantauan->status_kepatuhan) === 'tidak_sesuai')>Perlu Evaluasi</option>
                </select>
                <p class="mt-1 text-xs text-slate-500">Status ini mencatat kepatuhan SOP/biaya dan hasil verifikasi. Indikator warna SLA dihitung terpisah.</p>
            </div>
        </div>

        <div>
            <label for="catatan" class="mb-2 block text-sm font-bold">Catatan / evaluasi singkat</label>
            <textarea id="catatan" name="catatan" rows="3" maxlength="5000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('catatan', $pemantauan->catatan) }}</textarea>
        </div>
        <div>
            <label for="catatan_lapangan" class="mb-2 block text-sm font-bold">Catatan lapangan petugas</label>
            <textarea id="catatan_lapangan" rows="3" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">{{ $pemantauan->catatan_lapangan ?: 'Belum ada catatan lapangan.' }}</textarea>
        </div>
        <div>
            <label for="rekomendasi_manual" class="mb-2 block text-sm font-bold">Rekomendasi peningkatan kinerja (manual admin)</label>
            <textarea id="rekomendasi_manual" name="rekomendasi_manual" rows="3" maxlength="5000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('rekomendasi_manual', $pemantauan->rekomendasi_manual) }}</textarea>
        </div>
        <div>
            <label for="catatan_serah_terima" class="mb-2 block text-sm font-bold">Catatan perubahan penanggung jawab <span class="font-normal text-slate-500">(opsional)</span></label>
            <textarea id="catatan_serah_terima" name="catatan_serah_terima" rows="2" maxlength="2000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('catatan_serah_terima') }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Disimpan sebagai catatan histori jika petugas pengampu diganti.</p>
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ $returnUrl }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Batal</a>
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan perubahan</button>
        </div>
    </form>
@endsection
