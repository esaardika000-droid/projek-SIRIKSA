<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use App\Models\WilayahLinmas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LinmasRegistrationLinkController extends Controller
{
    private const RESULTS_SESSION_KEY = 'registration_link_results';

    public function store(Request $request, WilayahLinmas $wilayahLinma): RedirectResponse
    {
        if (! $this->issueSingleLink($wilayahLinma->id, false)) {
            return back()->withErrors([
                'registration_link' => 'Wilayah ini sudah memiliki link aktif. Gunakan aksi Ganti link.',
            ]);
        }

        $request->session()->forget(self::RESULTS_SESSION_KEY);

        return back()->with('success', 'Link pendaftaran berhasil dibuat.');
    }

    public function replace(Request $request, WilayahLinmas $wilayahLinma): RedirectResponse
    {
        if (! $this->issueSingleLink($wilayahLinma->id, true)) {
            return back()->withErrors([
                'registration_link' => 'Wilayah ini belum memiliki link untuk diganti. Gunakan aksi Buat link.',
            ]);
        }

        $request->session()->forget(self::RESULTS_SESSION_KEY);

        return back()->with('success', 'Link pendaftaran berhasil diganti. Link lama sudah tidak berlaku.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['create_missing', 'replace_all'])],
            'scope' => ['required', Rule::in(['all', 'kecamatan'])],
            'kecamatan_id' => ['nullable', 'required_if:scope,kecamatan', 'integer', 'exists:kecamatans,id'],
        ]);

        $registrationLinks = DB::transaction(function () use ($validated): array {
            $query = WilayahLinmas::query()
                ->with('kecamatan')
                ->whereIn('jenis', WilayahLinmas::JENIS)
                ->when(
                    $validated['scope'] === 'kecamatan',
                    fn ($query) => $query->where('kecamatan_id', $validated['kecamatan_id']),
                )
                ->orderBy('id')
                ->lockForUpdate();

            if ($validated['action'] === 'create_missing') {
                $query->whereNull('registration_token_hash');
            }

            $wilayahList = $query->get();
            $registrationLinks = [];

            foreach ($wilayahList as $wilayah) {
                $token = Str::random(64);
                $wilayah->registration_token_hash = hash('sha256', $token);
                $wilayah->registration_token_encrypted = $token;
                $wilayah->save();
                $registrationLinks[] = $this->linkData($wilayah, $token);
            }

            return $registrationLinks;
        });

        $request->session()->put(
            self::RESULTS_SESSION_KEY,
            Crypt::encryptString(json_encode($registrationLinks, JSON_THROW_ON_ERROR)),
        );

        $scopeLabel = $validated['scope'] === 'all'
            ? 'seluruh wilayah'
            : 'wilayah di Kecamatan '.Kecamatan::query()->findOrFail($validated['kecamatan_id'])->nama;
        $successMessage = $validated['action'] === 'create_missing'
            ? sprintf('Berhasil membuat %d link baru untuk %s. Link yang sudah tersedia tidak diubah.', count($registrationLinks), $scopeLabel)
            : sprintf('Berhasil mengganti link untuk %d wilayah di %s. Link lama sudah tidak berlaku.', count($registrationLinks), $scopeLabel);

        if ($validated['action'] === 'create_missing' && $registrationLinks === []) {
            $successMessage = 'Semua wilayah di '.$scopeLabel.' sudah memiliki link aktif; tidak ada link baru dibuat.';
        }

        return back()->with('success', $successMessage);
    }

    public function export(Request $request): StreamedResponse
    {
        $registrationLinks = $this->temporaryResults($request);
        abort_if($registrationLinks === [], 404);

        return response()->streamDownload(function () use ($registrationLinks): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new \RuntimeException('Gagal membuka stream ekspor link pendaftaran.');
            }

            fputcsv($output, ['Wilayah', 'Kecamatan', 'Link Pendaftaran'], ',', '"', '');

            foreach ($registrationLinks as $registrationLink) {
                fputcsv($output, [
                    $this->safeCsvValue($registrationLink['area']),
                    $this->safeCsvValue($registrationLink['kecamatan']),
                    $this->safeCsvValue($registrationLink['url']),
                ], ',', '"', '');
            }

            fclose($output);
        }, 'link-pendaftaran-linmas.csv', [
            'Cache-Control' => 'no-store, private',
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function clearResults(Request $request): RedirectResponse
    {
        $request->session()->forget(self::RESULTS_SESSION_KEY);

        return back()->with('success', 'Daftar link sementara telah dihapus dari sesi.');
    }

    private function issueSingleLink(int $wilayahId, bool $replace): bool
    {
        return DB::transaction(function () use ($wilayahId, $replace): bool {
            $wilayah = WilayahLinmas::query()
                ->lockForUpdate()
                ->findOrFail($wilayahId);

            if (
                (! $replace && $wilayah->registration_token_hash !== null)
                || ($replace && $wilayah->registration_token_hash === null)
            ) {
                return false;
            }

            $token = Str::random(64);
            $wilayah->registration_token_hash = hash('sha256', $token);
            $wilayah->registration_token_encrypted = $token;
            $wilayah->save();

            return true;
        });
    }

    /**
     * @return list<array{area: string, kecamatan: string, url: string}>
     */
    private function temporaryResults(Request $request): array
    {
        $encryptedResults = $request->session()->get(self::RESULTS_SESSION_KEY);

        if (! is_string($encryptedResults)) {
            return [];
        }

        $results = json_decode(
            Crypt::decryptString($encryptedResults),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        if (! is_array($results)) {
            throw new \UnexpectedValueException('Data link pendaftaran sementara tidak valid.');
        }

        return $results;
    }

    /**
     * @return array{area: string, kecamatan: string, url: string}
     */
    private function linkData(WilayahLinmas $wilayah, string $token): array
    {
        return [
            'area' => ($wilayah->jenis === 'desa' ? 'Desa ' : 'Kelurahan ').$wilayah->nama,
            'kecamatan' => $wilayah->kecamatan->nama,
            'url' => route('public.linmas-registration.create', ['token' => $token]),
        ];
    }

    private function safeCsvValue(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
