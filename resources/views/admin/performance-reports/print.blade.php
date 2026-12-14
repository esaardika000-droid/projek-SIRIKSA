<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Kinerja SIRIKSA</title>
    <style>
        body { color: #111827; font-family: Arial, sans-serif; font-size: 10pt; margin: 0; }
        main { margin: 1.2cm auto; max-width: 18.6cm; }
        header { border-bottom: 2px solid #111827; padding-bottom: 12px; text-align: center; }
        h1 { font-size: 17pt; margin: 8px 0; }
        h2 { font-size: 12pt; margin: 18px 0 8px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #64748b; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #e2e8f0; }
        .summary { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px 20px; margin: 14px 0; }
        .signature { display: flex; justify-content: flex-end; margin-top: 40px; }
        .signature div { min-width: 6cm; text-align: center; }
        .signature .space { height: 2cm; }
        .no-print { margin-bottom: 16px; }
        @page { size: 21cm 33cm portrait; margin: 1.2cm; }
        @media print {
            body { font-size: 9pt; }
            main { margin: 0; max-width: none; }
            .no-print { display: none !important; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <main>
        <div class="no-print">
            <a href="{{ route('admin.performance-reports.index', $filters) }}">Kembali</a>
            <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
        <header>
            <strong>SIRIKSA</strong>
            <p>Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat</p>
            <h1>Rekap Kinerja &amp; Kepatuhan Pelayanan</h1>
            <p>Periode {{ $periodStart->format('d/m/Y') }} s.d. {{ $periodEnd->format('d/m/Y') }}</p>
            <p>{{ $selectedKecamatan?->nama ?? 'Semua kecamatan' }} · Dicetak {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
        </header>

        <section class="summary">
            <div><strong>Laporan masuk:</strong> {{ $summary['report_count'] }}</div>
            <div><strong>Laporan selesai:</strong> {{ $summary['completed_report_count'] }}</div>
            <div><strong>Rata-rata penanganan laporan:</strong> {{ $summary['average_report_duration'] }}</div>
            <div><strong>Tugas selesai:</strong> {{ $summary['completed_monitoring_count'] }}</div>
            <div><strong>Tugas sesuai standar:</strong> {{ $summary['compliant_monitoring_count'] }}</div>
            <div><strong>Tingkat kepatuhan:</strong> {{ $summary['compliance_rate'] === null ? '—' : number_format($summary['compliance_rate'], 1, ',', '.').'%' }}</div>
            <div><strong>Catatan hadir masuk Linmas:</strong> {{ $summary['linmas_attendance_count'] }}</div>
        </section>

        <h2>Kinerja Petugas Satpol PP</h2>
        <table>
            <thead><tr><th>Nama &amp; Regu</th><th>Kecamatan</th><th>Jumlah tugas</th><th>Rata-rata realisasi (menit)</th><th>Sesuai standar</th></tr></thead>
            <tbody>
                @forelse ($summary['officer_rows'] as $officer)
                    <tr><td>{{ $officer->name }}<br>{{ $officer->team }}</td><td>{{ $officer->district }}</td><td>{{ $officer->task_count }}</td><td>{{ number_format($officer->average_minutes, 1, ',', '.') }}</td><td>{{ $officer->compliant_count }} / {{ $officer->task_count }}</td></tr>
                @empty
                    <tr><td colspan="5">Belum ada tugas selesai pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2>Kepatuhan per Jenis Layanan</h2>
        <table>
            <thead><tr><th>Jenis pelayanan</th><th>Standar (menit)</th><th>Rata-rata realisasi (menit)</th><th>Jumlah layanan</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($summary['service_rows'] as $service)
                    <tr><td>{{ $service->name }}</td><td>{{ number_format($service->standard_minutes, 1, ',', '.') }}</td><td>{{ number_format($service->average_minutes, 1, ',', '.') }}</td><td>{{ $service->count }}</td><td>{{ $service->compliant ? 'Sesuai Standar' : 'Tidak Sesuai' }}</td></tr>
                @empty
                    <tr><td colspan="5">Belum ada data kepatuhan layanan selesai pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="signature">
            <div>
                <p>Sumedang, {{ now('Asia/Jakarta')->format('d F Y') }}</p>
                <p>Pimpinan</p>
                <div class="space"></div>
                <strong>________________________</strong>
                <p>NIP. ____________________</p>
            </div>
        </div>
    </main>
</body>
</html>
