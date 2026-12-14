<?php

namespace App\Http\Controllers;

use App\Models\BeritaKeamanan;
use App\Models\ContentReport;
use App\Models\Kecamatan;
use App\Models\KomentarBeritaKeamanan;
use App\Services\FormSubmissionTokenManager;
use App\Services\PublicSensitiveDataRedactor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicBeritaKeamananController extends Controller
{
    public function createSubmission(
        Request $request,
        FormSubmissionTokenManager $tokenManager,
    ): View {
        return view('public.keamanan.berita.create', [
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(['id', 'nama']),
            'formToken' => $tokenManager->issue($request, 'public.news.submit'),
        ]);
    }

    public function storeSubmission(
        Request $request,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse {
        $validated = $request->validate([
            'kecamatan_id' => ['required', 'integer', 'exists:kecamatans,id'],
            'wilayah_linmas_id' => [
                'nullable',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where(
                    'kecamatan_id',
                    $request->input('kecamatan_id'),
                ),
            ],
            'judul' => ['required', 'string', 'max:180'],
            'kategori' => ['required', Rule::in(BeritaKeamanan::KATEGORI)],
            'isi_berita' => ['required', 'string', 'min:10', 'max:50000'],
            'is_anonymous' => ['required', 'boolean'],
            'nama_pengirim' => ['nullable', 'string', 'max:100'],
            'kontak_pengirim' => ['nullable', 'string', 'max:255'],
        ]);
        $isAnonymous = (bool) $validated['is_anonymous'];
        $submitterName = $validated['nama_pengirim'] ?? null;
        if (! $isAnonymous && blank($submitterName)) {
            $submitterName = 'Warga';
        }

        DB::transaction(function () use ($request, $tokenManager, $validated, $isAnonymous, $submitterName): void {
            $tokenManager->consume($request, 'public.news.submit');
            BeritaKeamanan::query()->create([
                'kecamatan_id' => $validated['kecamatan_id'],
                'wilayah_linmas_id' => $validated['wilayah_linmas_id'] ?? null,
                'judul' => $validated['judul'],
                'kategori' => $validated['kategori'],
                'isi_berita' => $validated['isi_berita'],
                'is_published' => false,
                'status' => BeritaKeamanan::STATUS_PENDING,
                'is_anonymous' => $isAnonymous,
                'nama_pengirim' => $submitterName,
                'kontak_pengirim' => $validated['kontak_pengirim'] ?? null,
            ]);
        });

        return redirect()->route('public.keamanan.index')
            ->with('success', 'Berita Anda berhasil dikirim dan menunggu pemeriksaan Admin.');
    }

    public function show(
        Request $request,
        BeritaKeamanan $beritaKeamanan,
        FormSubmissionTokenManager $tokenManager,
    ): View {
        abort_unless($beritaKeamanan->is_published, 404);

        $beritaKeamanan->load([
            'kecamatan',
            'wilayahLinmas.kecamatan',
            'komentars' => fn (HasMany $query) => $query->where('is_visible', true)->oldest(),
        ]);
        $commentReportTokens = $beritaKeamanan->komentars->mapWithKeys(
            fn (KomentarBeritaKeamanan $komentar): array => [
                $komentar->id => $tokenManager->issue(
                    $request,
                    'public.news.comment-report:'.$beritaKeamanan->id.':'.$komentar->id,
                ),
            ],
        );

        return view('public.keamanan.berita.show', [
            'berita' => $beritaKeamanan,
            'formTokens' => [
                'comment' => $tokenManager->issue($request, 'public.news.comment:'.$beritaKeamanan->id),
                'report_news' => $tokenManager->issue($request, 'public.news.report:'.$beritaKeamanan->id),
                'report_comments' => $commentReportTokens,
            ],
        ]);
    }

    public function storeComment(
        Request $request,
        BeritaKeamanan $beritaKeamanan,
        PublicSensitiveDataRedactor $redactor,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse {
        abort_unless($beritaKeamanan->is_published, 404);

        $validated = $request->validate([
            'nama_pengirim' => ['required', 'string', 'min:2', 'max:100'],
            'isi_komentar' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $beritaKeamanan, $validated, $redactor, $tokenManager): void {
            $tokenManager->consume($request, 'public.news.comment:'.$beritaKeamanan->id);
            $beritaKeamanan->komentars()->create([
                'nama_pengirim' => $redactor->redact($validated['nama_pengirim']),
                'isi_komentar' => $redactor->redact($validated['isi_komentar']),
                'is_visible' => true,
            ]);
        });

        return redirect()->to(route('public.keamanan.news.show', $beritaKeamanan).'#komentar')
            ->with('success', 'Komentar Anda berhasil dikirim.');
    }

    public function reportNews(
        Request $request,
        BeritaKeamanan $beritaKeamanan,
        PublicSensitiveDataRedactor $redactor,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse {
        abort_unless($beritaKeamanan->is_published, 404);
        $validated = $request->validate([
            'reason' => ['required', Rule::in(ContentReport::REASONS)],
            'details' => ['nullable', 'string', 'max:500'],
        ]);
        $validated['details'] = isset($validated['details'])
            ? $redactor->redact($validated['details'])
            : null;

        $this->createReport(
            $request,
            $tokenManager,
            $beritaKeamanan,
            $validated,
            'public.news.report:'.$beritaKeamanan->id,
        );

        return redirect()->route('public.keamanan.news.show', $beritaKeamanan)
            ->with('success', 'Laporan berita telah dikirim untuk ditinjau admin.');
    }

    public function reportComment(
        Request $request,
        BeritaKeamanan $beritaKeamanan,
        KomentarBeritaKeamanan $komentarBeritaKeamanan,
        PublicSensitiveDataRedactor $redactor,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse {
        abort_unless($beritaKeamanan->is_published, 404);
        abort_unless(
            $komentarBeritaKeamanan->berita_keamanan_id === $beritaKeamanan->id
                && $komentarBeritaKeamanan->is_visible,
            404,
        );
        $validated = $request->validate([
            'reason' => ['required', Rule::in(ContentReport::REASONS)],
            'details' => ['nullable', 'string', 'max:500'],
        ]);
        $validated['details'] = isset($validated['details'])
            ? $redactor->redact($validated['details'])
            : null;

        $this->createReport(
            $request,
            $tokenManager,
            $komentarBeritaKeamanan,
            $validated,
            'public.news.comment-report:'.$beritaKeamanan->id.':'.$komentarBeritaKeamanan->id,
        );

        return redirect()->to(route('public.keamanan.news.show', $beritaKeamanan).'#komentar')
            ->with('success', 'Laporan komentar telah dikirim untuk ditinjau admin.');
    }

    public function photo(BeritaKeamanan $beritaKeamanan): StreamedResponse
    {
        abort_unless($beritaKeamanan->is_published && $beritaKeamanan->foto, 404);
        abort_unless(Storage::disk('local')->exists($beritaKeamanan->foto), 404);

        return Storage::disk('local')->response(
            $beritaKeamanan->foto,
            null,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }

    /**
     * @param  array{reason: string, details?: ?string}  $validated
     */
    private function createReport(
        Request $request,
        FormSubmissionTokenManager $tokenManager,
        Model $content,
        array $validated,
        string $purpose,
    ): void {
        DB::transaction(function () use ($request, $tokenManager, $content, $validated, $purpose): void {
            $tokenManager->consume($request, $purpose);
            $existingReport = ContentReport::query()
                ->where('reportable_type', $content->getMorphClass())
                ->where('reportable_id', $content->getKey())
                ->where('status', 'pending')
                ->exists();
            if ($existingReport) {
                return;
            }

            ContentReport::query()->create([
                'reportable_type' => $content->getMorphClass(),
                'reportable_id' => $content->getKey(),
                'reason' => $validated['reason'],
                'details' => $validated['details'] ?? null,
            ]);
        });
    }
}
