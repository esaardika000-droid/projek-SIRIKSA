@extends('layouts.app')

@section('title', 'Absensi Kegiatan Linmas')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <div class="rounded-2xl bg-blue-950 p-6 text-white sm:p-8">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-300">Absensi kegiatan Linmas</p>
            <h1 class="mt-2 text-2xl font-extrabold">{{ $kegiatan->nama }}</h1>
            <p class="mt-2 text-blue-100">
                {{ $kegiatan->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $kegiatan->wilayahLinmas->nama }},
                Kecamatan {{ $kegiatan->wilayahLinmas->kecamatan->nama }}
            </p>
            <p class="mt-1 text-sm text-blue-100">{{ $kegiatan->waktu_kegiatan->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('d/m/Y H:i') }} WIB</p>
        </div>

        @if ($confirmation)
            <article class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm" role="status">
                <h2 class="font-extrabold text-emerald-950">Kehadiran berhasil dicatat</h2>
                <p class="mt-1 text-sm text-emerald-900">{{ $confirmation->nama }} · {{ \Illuminate\Support\Carbon::parse($confirmation->pivot->hadir_at)->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('d/m/Y H:i:s') }} WIB</p>
            </article>
        @endif

        <form method="POST" action="{{ route('public.kegiatan-linmas.absensi.store', $kegiatan->qr_token) }}" data-disable-on-submit class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            @csrf
            <input type="hidden" name="form_token" value="{{ $formToken }}">
            <div>
                <label for="personel_linmas_id" class="mb-2 block text-sm font-bold text-slate-700">Nama personel <span class="text-rose-600">*</span></label>
                <select id="personel_linmas_id" name="personel_linmas_id" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih nama Anda</option>
                    @foreach ($kegiatan->personelLinmas as $personel)
                        <option value="{{ $personel->id }}" @selected(old('personel_linmas_id') == $personel->id) @disabled($personel->pivot->hadir_at)>{{ $personel->nama }}{{ $personel->pivot->hadir_at ? ' — sudah hadir' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <p class="rounded-xl bg-blue-50 p-4 text-sm leading-6 text-blue-900">QR ini khusus untuk kegiatan yang tertera. Kehadiran hanya dapat dicatat pada tanggal kegiatan dan hanya satu kali untuk setiap personel.</p>
            <button type="submit" class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-qrcode mr-2"></i>Catat kehadiran</button>
        </form>
    </section>
@endsection
