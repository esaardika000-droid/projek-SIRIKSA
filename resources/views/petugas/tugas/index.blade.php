@extends('layouts.petugas')

@section('title', 'Tugas Saya')

@section('content')
    @php
        $performanceBadges = [
            'merah' => ['label' => 'Merah — Perlu evaluasi', 'classes' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-200'],
            'kuning' => ['label' => 'Kuning — Perlu perhatian', 'classes' => 'bg-amber-100 text-amber-900 dark:bg-amber-900/50 dark:text-amber-200'],
            'hijau' => ['label' => 'Hijau — Baik', 'classes' => 'bg-emerald-100 text-emerald-900 dark:bg-emerald-900/50 dark:text-emerald-200'],
            'berjalan' => ['label' => 'Berjalan', 'classes' => 'bg-sky-100 text-sky-900 dark:bg-sky-900/50 dark:text-sky-200'],
            'belum_ada_data' => ['label' => 'Belum ada data', 'classes' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'],
        ];
    @endphp

    <div class="mb-6">
        <p class="text-sm font-bold uppercase tracking-widest text-sky-700">Penugasan lapangan</p>
        <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Tugas Saya</h1>
        @if ($petugas)
            <p class="mt-2 text-sm text-slate-600">{{ $petugas->regu_bidang }} · {{ $petugas->wilayahLinmas?->kecamatan?->nama ?? 'Wilayah tugas belum tersedia' }}</p>
        @endif
    </div>

    @if (! $petugas)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950">
            <h2 class="font-extrabold">Profil petugas belum ditautkan</h2>
            <p class="mt-2 text-sm">Hubungi administrator agar akun ini dihubungkan dengan data Petugas Satpol PP sebelum menerima penugasan.</p>
        </section>
    @else
        <section class="mb-6 grid gap-3 sm:grid-cols-2">
            <article class="rounded-2xl border border-sky-200 bg-sky-50 p-5">
                <p class="text-sm font-semibold text-sky-800">Tugas aktif milik Anda</p>
                <p class="mt-2 text-3xl font-extrabold text-sky-950">{{ number_format($taskSummary['aktif'], 0, ',', '.') }}</p>
            </article>
            <article class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                <p class="text-sm font-semibold text-emerald-800">Tugas selesai milik Anda</p>
                <p class="mt-2 text-3xl font-extrabold text-emerald-950">{{ number_format($taskSummary['selesai'], 0, ',', '.') }}</p>
            </article>
        </section>

        <form method="GET" action="{{ route('petugas.tugas.index') }}" class="mb-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="filter-status-tugas" class="mb-2 block text-sm font-bold">Filter status tugas</label>
                <select id="filter-status-tugas" name="status_tugas" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Semua status</option>
                    @foreach (['siaga' => 'Siaga', 'bertugas' => 'Bertugas', 'selesai' => 'Selesai'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status_tugas'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900">Terapkan filter</button>
            @if (filled($filters['status_tugas'] ?? null))
                <a href="{{ route('petugas.tugas.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-bold text-slate-700">Reset</a>
            @endif
        </form>

        <section class="space-y-4">
            @forelse ($tasks as $task)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ ['siaga' => 'bg-amber-100 text-amber-800', 'bertugas' => 'bg-sky-100 text-sky-800', 'selesai' => 'bg-emerald-100 text-emerald-800'][$task->status_tugas] ?? 'bg-slate-100 text-slate-700' }}">{{ $task->status_tugas === 'siaga' ? 'Siaga' : ucfirst($task->status_tugas) }}</span>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">Prioritas {{ ucfirst($task->prioritas) }}</span>
                                @php
                                    $performanceBadge = $performanceBadges[$task->performance_indicator['status_warna']] ?? $performanceBadges['belum_ada_data'];
                                @endphp
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $performanceBadge['classes'] }}">{{ $task->performance_indicator['label'] }}</span>
                                @if ($task->status_tugas !== 'selesai')
                                    @if ($task->performance_indicator['sla_status'] === 'melewati_tenggat')
                                        <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-800 dark:bg-rose-900/50 dark:text-rose-200">Melewati tenggat · {{ abs($task->performance_indicator['sisa_menit']) }} menit</span>
                                    @elseif ($task->performance_indicator['sla_status'] === 'mendekati_tenggat')
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900 dark:bg-amber-900/50 dark:text-amber-200">Mendekati tenggat · {{ $task->performance_indicator['sisa_menit'] }} menit</span>
                                    @elseif ($task->performance_indicator['sla_status'] === 'dalam_batas')
                                        <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-bold text-sky-900 dark:bg-sky-900/50 dark:text-sky-200">Dalam batas SLA · {{ $task->performance_indicator['sisa_menit'] }} menit</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">SLA belum terdata</span>
                                    @endif
                                @endif
                            </div>
                            <h2 class="mt-3 text-lg font-extrabold text-blue-950">{{ $task->jenis_layanan_tugas }}</h2>
                            @if (! $task->is_assigned_to_current_petugas)
                                <p class="mt-1 text-sm font-semibold text-slate-600">Tugas bidang — ditangani oleh {{ $task->petugasSatpolPp->nama }}</p>
                            @endif
                            <p class="mt-2 text-sm font-semibold text-slate-600">{{ $petugas->regu_bidang }}</p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ $task->petugasSatpolPp->wilayahLinmas?->kecamatan?->nama ?? 'Kecamatan belum tersedia' }}
                                · {{ $task->petugasSatpolPp->wilayahLinmas?->nama ?? 'Lokasi belum tersedia' }}
                            </p>
                            @if ($task->laporan)
                                <p class="mt-1 text-sm text-slate-500">Tiket {{ $task->laporan->nomor_tiket }} · {{ $task->laporan->judul_laporan }}</p>
                            @endif
                        </div>
                        <p class="whitespace-nowrap text-sm font-bold text-slate-700">SLA {{ number_format($task->standar_waktu_menit, 0, ',', '.') }} menit</p>
                    </div>
                    <div class="mt-5 rounded-xl bg-slate-50 p-4">
                        <h3 class="text-sm font-extrabold text-blue-950">Deskripsi / arahan tugas lapangan</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $task->deskripsi_tugas ?: ($task->catatan_tindak_lanjut ?: 'Arahan tugas belum tersedia.') }}</p>
                    </div>

                    <div class="mt-4 rounded-xl border border-slate-200 p-4">
                        <h3 class="text-sm font-extrabold text-blue-950">Checklist / indikator SOP</h3>
                        @if (is_array($task->checklist_sop) && count($task->checklist_sop) > 0)
                            <ul class="mt-3 space-y-2 text-sm text-slate-700">
                                @foreach ($task->checklist_sop as $checklistItem)
                                    <li class="flex gap-2"><i class="fa-solid fa-circle-check mt-1 text-emerald-600"></i><span>{{ $checklistItem }}</span></li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-sm text-slate-500">Checklist SOP belum tersedia untuk tugas ini.</p>
                        @endif
                    </div>
                    <div class="mt-4 grid gap-2 text-sm text-slate-600 sm:grid-cols-2">
                        <p><span class="font-semibold text-slate-800">Tenggat:</span> {{ $task->deadline_at ? $task->deadline_at->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB' : '—' }}</p>
                        <p><span class="font-semibold text-slate-800">Mulai:</span> {{ $task->waktu_mulai ? $task->waktu_mulai->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB' : 'Belum check-in' }}</p>
                        @if ($task->waktu_selesai)
                            <p><span class="font-semibold text-slate-800">Selesai:</span> {{ $task->waktu_selesai->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
                            <p><span class="font-semibold text-slate-800">Realisasi:</span> {{ $task->realisasi_waktu_menit }} menit</p>
                        @endif
                    </div>

                    @if ($task->is_assigned_to_current_petugas && $task->bukti_lapangan_path)
                        <a href="{{ route('petugas.tugas.evidence', $task) }}" class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-blue-800 hover:text-emerald-700"><i class="fa-solid fa-paperclip"></i>Unduh bukti lapangan</a>
                    @endif

                    @if ($task->is_assigned_to_current_petugas && $task->status_tugas !== 'selesai')
                        <form method="POST" action="{{ route('petugas.tugas.progress', $task) }}" enctype="multipart/form-data" data-disable-on-submit data-progress-form class="mt-5 space-y-4 border-t border-slate-100 pt-4">
                            @csrf
                            <input type="hidden" name="form_token" value="{{ $formTokens[$task->id]['progress'] }}">
                            <h3 class="font-extrabold text-blue-950">Perbarui progres tugas</h3>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label for="status-progres-{{ $task->id }}" class="mb-1 block text-sm font-bold">Status progres</label>
                                    @if ($task->status_tugas === 'siaga')
                                        <input type="hidden" name="status_tugas" value="bertugas">
                                        <input id="status-progres-{{ $task->id }}" value="Bertugas" readonly class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm">
                                    @else
                                        <select id="status-progres-{{ $task->id }}" name="status_tugas" data-status-control required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                            <option value="bertugas" selected>Bertugas — simpan progres</option>
                                            <option value="selesai">Selesai — tutup tugas</option>
                                        </select>
                                    @endif
                                </div>
                                <div>
                                    <label for="realisasi-{{ $task->id }}" class="mb-1 block text-sm font-bold">Realisasi waktu (menit)</label>
                                    <input id="realisasi-{{ $task->id }}" name="realisasi_waktu_menit" type="number" min="1" max="10080" value="{{ $task->realisasi_waktu_menit }}" data-completion-field class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                </div>
                                <div>
                                    <label for="prosedur-{{ $task->id }}" class="mb-1 block text-sm font-bold">Prosedur SOP</label>
                                    <select id="prosedur-{{ $task->id }}" name="sesuai_prosedur" data-completion-field class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                        <option value="">Pilih hasil</option>
                                        <option value="1">Sesuai</option>
                                        <option value="0">Tidak sesuai</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="biaya-{{ $task->id }}" class="mb-1 block text-sm font-bold">Kesesuaian biaya</label>
                                    <select id="biaya-{{ $task->id }}" name="status_biaya" data-completion-field class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                        <option value="">Pilih hasil</option>
                                        <option value="gratis">Gratis</option>
                                        <option value="sesuai_standar">Sesuai standar</option>
                                        <option value="tidak_sesuai">Tidak sesuai</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="bukti-{{ $task->id }}" class="mb-1 block text-sm font-bold">Bukti lapangan <span class="font-normal text-slate-500">(opsional)</span></label>
                                    <input id="bukti-{{ $task->id }}" name="bukti_lapangan" type="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-slate-300 bg-white text-xs text-slate-600 file:mr-2 file:border-0 file:bg-slate-100 file:px-2 file:py-2">
                                    <p class="mt-1 text-xs text-slate-500">PDF/JPG/PNG, maksimal 10 MB.</p>
                                </div>
                            </div>
                            <div>
                                <label for="catatan-lapangan-{{ $task->id }}" class="mb-1 block text-sm font-bold">Catatan lapangan <span class="font-normal text-slate-500">(opsional)</span></label>
                                <textarea id="catatan-lapangan-{{ $task->id }}" name="catatan_lapangan" rows="3" maxlength="5000" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ $task->catatan_lapangan }}</textarea>
                            </div>
                            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-floppy-disk mr-2"></i>{{ $task->status_tugas === 'siaga' ? 'Mulai Tangani' : 'Simpan Progres' }}</button>
                        </form>
                    @endif

                    @if ($task->catatan_lapangan || $task->rekomendasi_manual)
                        <div class="mt-5 rounded-xl border border-blue-100 bg-blue-50 p-4">
                            <h3 class="text-sm font-extrabold text-blue-950">Catatan / rekomendasi kinerja</h3>
                            @if ($task->catatan_lapangan)
                                <p class="mt-2 text-sm text-slate-700"><span class="font-bold">Catatan lapangan:</span> {{ $task->catatan_lapangan }}</p>
                            @endif
                            @if ($task->rekomendasi_manual)
                                <p class="mt-2 text-sm text-slate-700"><span class="font-bold">Rekomendasi admin:</span> {{ $task->rekomendasi_manual }}</p>
                            @endif
                            <p class="mt-2 text-sm text-slate-700"><span class="font-bold">Rekomendasi sistem:</span> {{ $task->performance_indicator['rekomendasi'] }}</p>
                        </div>
                    @endif

                    @if ($task->is_assigned_to_current_petugas && $task->progressHistories->isNotEmpty())
                        <details class="mt-5 rounded-xl border border-slate-200 bg-white p-4">
                            <summary class="cursor-pointer text-sm font-bold text-blue-950">Riwayat progres ({{ $task->progressHistories->count() }})</summary>
                            <ol class="mt-4 space-y-3">
                                @foreach ($task->progressHistories as $history)
                                    @php
                                        $actionLabel = [
                                            'started' => 'Mulai tugas',
                                            'progress_updated' => 'Perbarui progres',
                                            'completed' => 'Selesaikan tugas',
                                            'admin_updated' => 'Diperbarui admin',
                                        ][$history->action] ?? 'Perubahan tugas';
                                        $statusLabels = ['siaga' => 'Siaga', 'bertugas' => 'Bertugas', 'selesai' => 'Selesai'];
                                    @endphp
                                    <li class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-sm font-bold text-slate-800">{{ $actionLabel }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $history->actor?->name ?? 'Sistem' }} · {{ $history->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
                                        @if (isset($history->after['status_tugas']))
                                            <p class="mt-2 text-xs text-slate-600">Status: {{ $statusLabels[$history->before['status_tugas'] ?? ''] ?? ($history->before['status_tugas'] ?? '—') }} → {{ $statusLabels[$history->after['status_tugas']] ?? $history->after['status_tugas'] }}</p>
                                        @endif
                                        @if (array_key_exists('realisasi_waktu_menit', $history->after))
                                            <p class="text-xs text-slate-600">Realisasi: {{ $history->before['realisasi_waktu_menit'] ?? '—' }} → {{ $history->after['realisasi_waktu_menit'] ?? '—' }} menit</p>
                                        @endif
                                        @if (array_key_exists('catatan_lapangan', $history->after) && filled($history->after['catatan_lapangan']))
                                            <p class="text-xs text-slate-600">Catatan: {{ $history->after['catatan_lapangan'] }}</p>
                                        @endif
                                        @if (array_key_exists('status_biaya', $history->after))
                                            <p class="text-xs text-slate-600">Biaya: {{ $history->before['status_biaya'] ?? '—' }} → {{ $history->after['status_biaya'] ?? '—' }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </details>
                    @endif

                    @if ($task->is_assigned_to_current_petugas && $task->status_tugas !== 'selesai')
                        <div class="mt-5 border-t border-slate-100 pt-4">
                            <h3 class="font-extrabold text-blue-950">Serah-terima tugas</h3>
                            @if ($assignablePetugas->isNotEmpty())
                                <form method="POST" action="{{ route('petugas.tugas.handover', $task) }}" data-disable-on-submit class="mt-3 grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                                    @csrf
                                    <input type="hidden" name="form_token" value="{{ $formTokens[$task->id]['handover'] }}">
                                    <select name="petugas_satpol_pp_id" required aria-label="Petugas penerima serah-terima" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                        <option value="">Pilih petugas/regu penerima</option>
                                        @foreach ($assignablePetugas->groupBy('regu_bidang') as $reguBidang => $recipients)
                                            <optgroup label="{{ $reguBidang }}">
                                                @foreach ($recipients as $recipient)
                                                    <option value="{{ $recipient->id }}">{{ $recipient->nama }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    <input name="catatan" maxlength="2000" placeholder="Catatan serah-terima (opsional)" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                    <button class="rounded-xl border border-blue-200 px-4 py-2.5 text-sm font-bold text-blue-900 hover:bg-blue-50">Serah-terima</button>
                                </form>
                            @else
                                <p class="mt-2 text-sm text-slate-500">Belum ada petugas lain yang siaga/bertugas dan memiliki akun login.</p>
                            @endif
                        </div>
                    @endif
                    @if (! $task->is_assigned_to_current_petugas)
                        <p class="mt-5 border-t border-slate-100 pt-4 text-sm text-slate-500">Tugas ini hanya dapat diperbarui oleh petugas penanggung jawab.</p>
                    @endif

                    @if ($task->handoffs->isNotEmpty())
                        <details class="mt-4 border-t border-slate-100 pt-4">
                            <summary class="cursor-pointer text-sm font-bold text-slate-700">Riwayat serah-terima ({{ $task->handoffs->count() }})</summary>
                            <ol class="mt-3 space-y-2">
                                @foreach ($task->handoffs as $handoff)
                                    <li class="text-sm text-slate-600">{{ $handoff->dari_nama ?: 'Penugasan awal' }} ({{ $handoff->dari_regu_bidang ?: '—' }}) → <span class="font-semibold">{{ $handoff->ke_nama }} ({{ $handoff->ke_regu_bidang }})</span><span class="block text-xs text-slate-500">{{ $handoff->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB{{ $handoff->catatan ? ' · '.$handoff->catatan : '' }}</span></li>
                                @endforeach
                            </ol>
                        </details>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-600">Belum ada tugas yang ditugaskan kepada Anda.</div>
            @endforelse
        </section>
        @if (method_exists($tasks, 'links'))
            <div class="mt-5">{{ $tasks->links() }}</div>
        @endif
    @endif
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-progress-form]').forEach((form) => {
            const statusControl = form.querySelector('[data-status-control]');
            const completionFields = form.querySelectorAll('[data-completion-field]');
            const syncCompletionFields = () => {
                const isCompleting = statusControl
                    ? statusControl.value === 'selesai'
                    : false;
                completionFields.forEach((field) => {
                    field.required = isCompleting;
                });
            };
            if (statusControl) {
                statusControl.addEventListener('change', syncCompletionFields);
            }
            syncCompletionFields();
        });

        document.querySelectorAll('[data-disable-on-submit]').forEach((form) => {
            form.querySelectorAll('input[type="file"]').forEach((input) => {
                input.addEventListener('change', () => {
                    const file = input.files && input.files[0];
                    input.setCustomValidity(file && file.size > 10 * 1024 * 1024
                        ? 'Ukuran bukti lapangan maksimal 10 MB.'
                        : '');
                });
            });
            form.addEventListener('submit', () => {
                const button = form.querySelector('button[type="submit"], button:not([type])');
                if (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                }
            }, { once: true });
        });
    </script>
@endpush
