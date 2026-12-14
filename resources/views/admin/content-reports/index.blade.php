@extends('layouts.admin')

@section('title', 'Laporan Konten')

@section('content')
    <div class="mb-6">
        <p class="text-sm font-bold uppercase tracking-widest text-rose-700">Moderasi publik</p>
        <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Laporan Konten</h1>
        <p class="mt-2 text-sm text-slate-600">Tinjau laporan berita keamanan dan komentar yang dikirim warga.</p>
    </div>

    <form method="GET" action="{{ route('admin.content-reports.index') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <label class="min-w-52 text-sm font-bold text-slate-700">
            Status antrean
            <select name="status" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal">
                <option value="">Menunggu ditinjau</option>
                @foreach (['pending' => 'Menunggu ditinjau', 'reviewed' => 'Sudah ditinjau', 'ignored' => 'Diabaikan', 'hidden' => 'Konten disembunyikan'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded-xl bg-blue-950 px-4 py-2.5 text-sm font-bold text-white">Terapkan</button>
        <a href="{{ route('admin.content-reports.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700">Reset</a>
    </form>

    <div class="space-y-4">
        @forelse ($reports as $report)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-800">{{ $report->reportable_type === \App\Models\BeritaKeamanan::class ? 'Berita keamanan' : 'Komentar' }}</span>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ ucfirst($report->status) }}</span>
                            <time class="text-xs text-slate-500">{{ $report->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time>
                        </div>
                        @if ($report->reportable)
                            @if ($report->reportable_type === \App\Models\BeritaKeamanan::class)
                                <h2 class="mt-3 font-bold text-blue-950">{{ $report->reportable->judul }}</h2>
                            @else
                                <h2 class="mt-3 font-bold text-blue-950">{{ $report->reportable->nama_pengirim }}</h2>
                                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $report->reportable->isi_komentar }}</p>
                            @endif
                        @else
                            <p class="mt-3 text-sm text-slate-500">Konten sudah tidak tersedia.</p>
                        @endif
                        <p class="mt-2 text-sm text-slate-600">Alasan: {{ str($report->reason)->replace('_', ' ')->title() }}</p>
                        @if ($report->details)
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $report->details }}</p>
                        @endif
                    </div>
                    @if ($report->status === 'pending')
                        <div class="flex shrink-0 flex-wrap gap-2">
                            @foreach (['reviewed' => 'Tandai ditinjau', 'ignored' => 'Abaikan', 'hidden' => 'Sembunyikan'] as $status => $label)
                                <form method="POST" action="{{ route('admin.content-reports.review', $report) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $status }}">
                                    <button class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">{{ $label }}</button>
                                </form>
                            @endforeach
                        </div>
                    @elseif ($report->reviewer)
                        <p class="text-xs text-slate-500">Ditinjau oleh {{ $report->reviewer->name }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Tidak ada laporan konten pada antrean ini.</p>
        @endforelse
        <div class="rounded-xl bg-white px-5 py-4">{{ $reports->links() }}</div>
    </div>
@endsection
