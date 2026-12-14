<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BeritaKeamanan;
use App\Models\KomentarBeritaKeamanan;
use App\Models\ContentReport;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContentReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(ContentReport::STATUSES)],
        ]);

        $reports = ContentReport::query()
            ->with(['reportable', 'reviewer:id,name'])
            ->when(
                $filters['status'] ?? null,
                fn ($query, string $status) => $query->where('status', $status),
                fn ($query) => $query->where('status', 'pending'),
            )
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.content-reports.index', compact('reports', 'filters'));
    }

    public function review(
        Request $request,
        ContentReport $contentReport,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['reviewed', 'ignored', 'hidden'])],
        ]);

        DB::transaction(function () use ($request, $contentReport, $validated): void {
            $report = ContentReport::query()
                ->whereKey($contentReport->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($report->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Laporan ini sudah ditinjau sebelumnya.',
                ]);
            }

            if ($validated['status'] === 'hidden') {
                $content = match ($report->reportable_type) {
                    (new BeritaKeamanan)->getMorphClass() => BeritaKeamanan::query()
                        ->whereKey($report->reportable_id)
                        ->lockForUpdate()
                        ->firstOrFail(),
                    (new KomentarBeritaKeamanan)->getMorphClass() => KomentarBeritaKeamanan::query()
                        ->whereKey($report->reportable_id)
                        ->lockForUpdate()
                        ->firstOrFail(),
                    default => abort(404),
                };
                $content->update(match (true) {
                    $content instanceof BeritaKeamanan => ['is_published' => false],
                    $content instanceof KomentarBeritaKeamanan => ['is_visible' => false],
                });
            }

            $report->update([
                'status' => $validated['status'],
                'reviewed_by_user_id' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        return redirect()->route('admin.content-reports.index')
            ->with('success', match ($validated['status']) {
                'reviewed' => 'Laporan konten ditandai telah ditinjau.',
                'ignored' => 'Laporan konten diabaikan.',
                'hidden' => 'Konten dilaporkan berhasil disembunyikan.',
            });
    }
}
