<?php

namespace App\Http\Controllers;

use App\Models\BeritaKeamanan;
use App\Models\Kecamatan;
use App\Models\Laporan;
use App\Models\Layanan;
use App\Models\LinmasRegistrationToken;
use App\Models\PetugasSatpolPp;
use App\Services\FormSubmissionTokenManager;
use App\Services\SatpolPpMonitoringSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class PublicController extends Controller
{
    public function index(): View
    {
        return view('public.home', [
            'layanans' => Layanan::query()->where('is_active', true)->latest()->get(),
            'beritaTerkini' => BeritaKeamanan::query()
                ->with(['kecamatan', 'wilayahLinmas.kecamatan'])
                ->where('is_published', true)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get(),
            ...$this->unifiedRegistrationViewData(),
            'stats' => [
                'layanan' => Layanan::query()->where('is_active', true)->count(),
                'laporan' => Laporan::query()->count(),
                'diproses' => Laporan::query()->where('status', 'diproses')->count(),
                'selesai' => Laporan::query()->where('status', 'selesai')->count(),
            ],
        ]);
    }

    public function landing(Request $request, SatpolPpMonitoringSummary $satpolPpMonitoringSummary): View
    {
        $reguBidangOptions = collect(PetugasSatpolPp::BIDANG_RESMI);
        $filters = $request->validate([
            'regu_bidang' => ['nullable', Rule::in($reguBidangOptions->all())],
        ]);
        $reguBidang = $filters['regu_bidang'] ?? null;

        return view('public.landing', [
            ...$this->unifiedRegistrationViewData(),
            'reguBidangOptions' => $reguBidangOptions,
            'filters' => $filters,
            'satpolPpSummary' => $satpolPpMonitoringSummary->forCurrentMonth($reguBidang),
            'satpolPpFieldSummaries' => collect(PetugasSatpolPp::BIDANG_RESMI)
                ->mapWithKeys(fn (string $bidang): array => [
                    $bidang => $satpolPpMonitoringSummary->forCurrentMonth($bidang),
                ]),
        ]);
    }

    /**
     * @return array{unifiedRegistrationTokenActive: bool, unifiedRegistrationUrl: ?string}
     */
    private function unifiedRegistrationViewData(): array
    {
        $unifiedRegistrationToken = LinmasRegistrationToken::query()->find(1);
        $unifiedRegistrationTokenActive = $unifiedRegistrationToken?->token_hash !== null;
        $unifiedRegistrationUrl = $unifiedRegistrationTokenActive
            && filled($unifiedRegistrationToken->token_encrypted)
            && hash_equals(
                $unifiedRegistrationToken->token_hash,
                hash('sha256', $unifiedRegistrationToken->token_encrypted),
            )
                ? route('public.linmas-registration-unified.create', [
                    'token' => $unifiedRegistrationToken->token_encrypted,
                ])
                : null;

        return [
            'unifiedRegistrationTokenActive' => $unifiedRegistrationTokenActive,
            'unifiedRegistrationUrl' => $unifiedRegistrationUrl,
        ];
    }

    public function showService(Layanan $layanan): View
    {
        abort_unless($layanan->is_active, 404);

        return view('public.services.show', compact('layanan'));
    }

    public function createSubmission(
        Request $request,
        FormSubmissionTokenManager $tokenManager,
    ): View {
        return view('public.reports.create', [
            'layanans' => Layanan::query()->where('is_active', true)->orderBy('nama_layanan')->get(),
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'selectedLayanan' => $request->query('layanan'),
            'formToken' => $tokenManager->issue($request, 'public.report.create'),
        ]);
    }

    public function storeSubmission(
        Request $request,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse {
        $validated = $request->validate([
            'layanan_id' => ['required', Rule::exists('layanans', 'id')->where('is_active', true)],
            'nama_pelapor' => ['required', 'string', 'max:255'],
            'kontak_pelapor' => ['required', 'string', 'max:255'],
            'kecamatan_id' => ['required', 'integer', 'exists:kecamatans,id'],
            'wilayah_linmas_id' => [
                'required',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where('kecamatan_id', $request->input('kecamatan_id')),
            ],
            'alamat_lokasi' => ['required', 'string', 'max:2000'],
            'judul_laporan' => ['required', 'string', 'max:255'],
            'uraian_laporan' => ['required', 'string', 'min:20', 'max:10000'],
            'detail_tambahan' => ['required', 'array'],
            'file_persyaratan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'layanan_id.required' => 'Silakan pilih jenis layanan.',
            'layanan_id.exists' => 'Layanan yang dipilih tidak tersedia.',
            'wilayah_linmas_id.exists' => 'Desa/kelurahan harus sesuai dengan kecamatan yang dipilih.',
            'alamat_lokasi.required' => 'Alamat lengkap, dusun, RT/RW, atau patokan lokasi wajib diisi.',
            'judul_laporan.required' => 'Judul laporan wajib diisi.',
            'uraian_laporan.min' => 'Uraian laporan harus terdiri dari sedikitnya 20 karakter.',
            'file_persyaratan.mimes' => 'Lampiran harus berupa PDF, JPG, atau PNG.',
            'file_persyaratan.max' => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $layanan = Layanan::query()->findOrFail($validated['layanan_id']);
        $formType = $layanan->submissionFormType();

        if ($formType === null) {
            throw ValidationException::withMessages([
                'layanan_id' => 'Jenis layanan ini belum memiliki formulir pengajuan yang tersedia.',
            ]);
        }

        $detailTambahan = validator(
            ['detail_tambahan' => $validated['detail_tambahan']],
            $this->detailRulesFor($formType),
        )->validate()['detail_tambahan'];

        $path = null;
        try {
            $laporan = DB::transaction(function () use (
                $request,
                $tokenManager,
                $validated,
                $detailTambahan,
                $layanan,
                &$path,
            ): Laporan {
                $tokenManager->consume($request, 'public.report.create');

                if ($request->hasFile('file_persyaratan')) {
                    $path = $request->file('file_persyaratan')->store('laporan/persyaratan', 'local');
                    if ($path === false) {
                        throw new RuntimeException('Lampiran laporan gagal disimpan.');
                    }
                }

                do {
                    $ticket = 'WPP-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));
                } while (Laporan::query()->where('nomor_tiket', $ticket)->exists());

                $laporan = Laporan::query()->create([
                    'layanan_id' => $validated['layanan_id'],
                    'wilayah_linmas_id' => $validated['wilayah_linmas_id'],
                    'nama_pelapor' => $validated['nama_pelapor'],
                    'kontak_pelapor' => $validated['kontak_pelapor'],
                    'judul_laporan' => $validated['judul_laporan'],
                    'alamat_lokasi' => $validated['alamat_lokasi'],
                    'uraian_laporan' => $validated['uraian_laporan'],
                    'detail_tambahan' => $detailTambahan,
                    'nomor_tiket' => $ticket,
                    'file_persyaratan' => $path,
                ]);

                if ($layanan->standar_waktu_menit !== null) {
                    $laporan->forceFill([
                        'deadline_at' => $laporan->created_at
                            ->copy()
                            ->addMinutes($layanan->standar_waktu_menit),
                    ])->save();
                }

                return $laporan;
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()->route('public.receipt', $laporan->nomor_tiket);
    }

    public function receipt(string $nomorTiket): View
    {
        $laporan = Laporan::query()
            ->with(['layanan', 'wilayahLinmas.kecamatan'])
            ->where('nomor_tiket', $nomorTiket)
            ->firstOrFail();

        return view('public.reports.receipt', compact('laporan'));
    }

    public function tracking(
        Request $request,
        FormSubmissionTokenManager $tokenManager,
    ): View {
        $ticket = $request->query('nomor_tiket');
        $laporan = null;
        $searched = filled($ticket);

        if ($searched) {
            validator(['nomor_tiket' => $ticket], [
                'nomor_tiket' => ['required', 'string', 'max:32'],
            ])->validate();

            $laporan = Laporan::query()
                ->with(['layanan', 'ulasan', 'wilayahLinmas.kecamatan'])
                ->where('nomor_tiket', strtoupper(trim($ticket)))
                ->first();
        }

        return view('public.reports.tracking', [
            'laporan' => $laporan,
            'searched' => $searched,
            'ticket' => $ticket,
            'formToken' => $laporan?->status === 'selesai' && ! $laporan->ulasan
                ? $tokenManager->issue($request, 'public.survey.submit:'.$laporan->id)
                : null,
        ]);
    }

    public function downloadResult(string $nomorTiket)
    {
        $laporan = Laporan::query()->where('nomor_tiket', $nomorTiket)->firstOrFail();
        abort_unless($laporan->status === 'selesai' && $laporan->file_hasil, 404);
        abort_unless(Storage::disk('local')->exists($laporan->file_hasil), 404);

        return Storage::disk('local')->download($laporan->file_hasil);
    }

    public function submitSurvey(
        Request $request,
        string $nomorTiket,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse {
        $laporan = Laporan::query()->where('nomor_tiket', $nomorTiket)->firstOrFail();
        abort_unless($laporan->status === 'selesai', 403);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $tokenManager, $laporan, $validated): void {
            $tokenManager->consume($request, 'public.survey.submit:'.$laporan->id);
            $laporan->ulasan()->updateOrCreate([], $validated);
        });

        return redirect()->route('public.tracking', ['nomor_tiket' => $laporan->nomor_tiket])
            ->with('success', 'Terima kasih. Penilaian Anda telah tercatat.');
    }

    /**
     * @return array<string, array<int, string|In>>
     */
    private function detailRulesFor(string $formType): array
    {
        return match ($formType) {
            'trantibum' => [
                'detail_tambahan' => ['required', 'array:kategori_gangguan,waktu_kejadian'],
                'detail_tambahan.kategori_gangguan' => [
                    'required',
                    'string',
                    Rule::in([
                        'PKL/Trotoar',
                        'Parkir Liar',
                        'Keributan/Kebisingan',
                        'Reklame Ilegal',
                        'Pungli/Ormas',
                        'Penyakit Masyarakat',
                        'Lainnya',
                    ]),
                ],
                'detail_tambahan.waktu_kejadian' => ['required', 'date'],
            ],
            'perda' => [
                'detail_tambahan' => ['required', 'array:jenis_pelanggaran,nama_objek,waktu_kejadian'],
                'detail_tambahan.jenis_pelanggaran' => [
                    'required',
                    'string',
                    Rule::in([
                        'Bangunan Liar',
                        'Pelanggaran Usaha/Jam Operasional',
                        'Perusakan Fasilitas Umum',
                        'Lainnya',
                    ]),
                ],
                'detail_tambahan.nama_objek' => ['nullable', 'string', 'max:255'],
                'detail_tambahan.waktu_kejadian' => ['required', 'date'],
            ],
            'satlinmas' => [
                'detail_tambahan' => ['required', 'array:kategori_keamanan,waktu_kejadian'],
                'detail_tambahan.kategori_keamanan' => [
                    'required',
                    'string',
                    Rule::in([
                        'Kecolongan/Kehilangan',
                        'Kerawanan Lingkungan',
                        'Permintaan Patroli/Pemantauan Linmas',
                        'Lainnya',
                    ]),
                ],
                'detail_tambahan.waktu_kejadian' => ['required', 'date'],
            ],
            'pengamanan' => [
                'detail_tambahan' => ['required', 'array:jenis_kegiatan,tanggal_jam_acara,tanggal_jam_selesai,perkiraan_peserta'],
                'detail_tambahan.jenis_kegiatan' => [
                    'required',
                    'string',
                    Rule::in([
                        'Hajatan/Pernikahan',
                        'Acara Adat/Budaya',
                        'Kegiatan Keagamaan',
                        'Keramaian/Olahraga',
                        'Lainnya',
                    ]),
                ],
                'detail_tambahan.tanggal_jam_acara' => ['required', 'date'],
                'detail_tambahan.tanggal_jam_selesai' => [
                    'required',
                    'date',
                    'after:detail_tambahan.tanggal_jam_acara',
                ],
                'detail_tambahan.perkiraan_peserta' => ['required', 'integer', 'between:1,100000'],
            ],
            'ppid' => [
                'detail_tambahan' => ['required', 'array:topik_permohonan'],
                'detail_tambahan.topik_permohonan' => [
                    'required',
                    'string',
                    Rule::in([
                        'Permintaan Informasi Publik',
                        'Konsultasi Perda/Perkada',
                        'Konsultasi Pembinaan Linmas',
                    ]),
                ],
            ],
            default => [],
        };
    }
}
