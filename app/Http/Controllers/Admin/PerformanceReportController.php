<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use App\Services\PerformanceReportSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerformanceReportController extends Controller
{
    public function index(Request $request, PerformanceReportSummary $summary): View
    {
        $data = $this->reportData($request, $summary);

        return view('admin.performance-reports.index', [
            ...$data,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function print(Request $request, PerformanceReportSummary $summary): View
    {
        return view('admin.performance-reports.print', $this->reportData($request, $summary));
    }

    public function csv(Request $request, PerformanceReportSummary $summary): StreamedResponse
    {
        $data = $this->reportData($request, $summary);
        $filename = 'rekap-kinerja-siriksa-'.$data['periodStart']->format('Ymd').'-'.$data['periodEnd']->format('Ymd').'.csv';

        return Response::streamDownload(function () use ($data): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Berkas CSV rekap kinerja tidak dapat dibuat.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Rekap Kinerja SIRIKSA']);
            fputcsv($output, ['Periode', $data['summary']['period_start']->format('d/m/Y').' - '.$data['summary']['period_end']->format('d/m/Y')]);
            fputcsv($output, ['Kecamatan', $data['selectedKecamatan']?->nama ?? 'Semua kecamatan']);
            fputcsv($output, ['Laporan masuk', $data['summary']['report_count']]);
            fputcsv($output, ['Laporan selesai', $data['summary']['completed_report_count']]);
            fputcsv($output, ['Rata-rata waktu penanganan laporan', $data['summary']['average_report_duration']]);
            fputcsv($output, ['Tugas selesai', $data['summary']['completed_monitoring_count']]);
            fputcsv($output, ['Tugas sesuai standar', $data['summary']['compliant_monitoring_count']]);
            fputcsv($output, ['Tingkat kepatuhan (%)', $data['summary']['compliance_rate']]);
            fputcsv($output, ['Catatan kehadiran masuk Linmas', $data['summary']['linmas_attendance_count']]);
            fputcsv($output, []);
            fputcsv($output, ['Kinerja Petugas', 'Regu', 'Kecamatan', 'Jumlah Tugas', 'Rata-rata Realisasi (menit)', 'Sesuai Standar']);
            foreach ($data['summary']['officer_rows'] as $officer) {
                fputcsv($output, [
                    $officer->name,
                    $officer->team,
                    $officer->district,
                    $officer->task_count,
                    $officer->average_minutes,
                    $officer->compliant_count,
                ]);
            }
            fputcsv($output, []);
            fputcsv($output, ['Kepatuhan per Layanan', 'Standar Waktu (menit)', 'Rata-rata Realisasi (menit)', 'Jumlah Layanan', 'Status']);
            foreach ($data['summary']['service_rows'] as $service) {
                fputcsv($output, [
                    $service->name,
                    $service->standard_minutes,
                    $service->average_minutes,
                    $service->count,
                    $service->compliant ? 'Sesuai Standar' : 'Tidak Sesuai',
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{
     *     summary: array<string, mixed>,
     *     filters: array<string, mixed>,
     *     periodStart: Carbon,
     *     periodEnd: Carbon,
     *     selectedKecamatan: ?Kecamatan
     * }
     */
    private function reportData(Request $request, PerformanceReportSummary $summary): array
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'dari' => ['nullable', 'required_with:sampai', 'date'],
            'sampai' => ['nullable', 'required_with:dari', 'date', 'after_or_equal:dari'],
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
        ]);

        if (filled($filters['bulan'] ?? null)
            && (filled($filters['dari'] ?? null) || filled($filters['sampai'] ?? null))) {
            throw ValidationException::withMessages([
                'bulan' => 'Pilih periode bulan atau rentang tanggal, bukan keduanya.',
            ]);
        }

        $timezone = 'Asia/Jakarta';
        if (filled($filters['bulan'] ?? null)) {
            $periodStart = Carbon::createFromFormat('Y-m-d', $filters['bulan'].'-01', $timezone)->startOfDay();
            $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();
        } elseif (filled($filters['dari'] ?? null)) {
            $periodStart = Carbon::parse($filters['dari'], $timezone)->startOfDay();
            $periodEnd = Carbon::parse($filters['sampai'], $timezone)->endOfDay();
        } else {
            $filters['bulan'] = now($timezone)->format('Y-m');
            $periodStart = Carbon::createFromFormat('Y-m-d', $filters['bulan'].'-01', $timezone)->startOfDay();
            $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();
        }

        $kecamatanId = isset($filters['kecamatan_id']) ? (int) $filters['kecamatan_id'] : null;

        return [
            'summary' => $summary->summarize($periodStart, $periodEnd, $kecamatanId),
            'filters' => $filters,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'selectedKecamatan' => $kecamatanId
                ? Kecamatan::query()->findOrFail($kecamatanId)
                : null,
        ];
    }
}
