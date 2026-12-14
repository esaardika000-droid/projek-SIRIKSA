<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Layanan;
use App\Services\DemoCredentialsWarning;
use App\Services\SatpolPpMonitoringSummary;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(
        SatpolPpMonitoringSummary $satpolPpMonitoringSummary,
        DemoCredentialsWarning $demoCredentialsWarning,
    ): View {
        $canManageUsers = auth()->user()->can('manage-users');

        return view('admin.dashboard', [
            'satpolPpSummary' => $satpolPpMonitoringSummary->forCurrentMonth(),
            'hasActiveDemoCredentials' => $canManageUsers
                && $demoCredentialsWarning->hasActiveDefaultCredentials(),
            'satpolPpRows' => $canManageUsers
                ? $satpolPpMonitoringSummary->dashboardRows(limit: 8)
                : collect(),
            'stats' => [
                'total' => Laporan::query()->count(),
                'menunggu' => Laporan::query()->where('status', 'menunggu')->count(),
                'diproses' => Laporan::query()->where('status', 'diproses')->count(),
                'selesai' => Laporan::query()->where('status', 'selesai')->count(),
                'ditolak' => Laporan::query()->where('status', 'ditolak')->count(),
                'melewati_sla' => Laporan::query()->overdueForSla()->count(),
                'layanan' => Layanan::query()->where('is_active', true)->count(),
            ],
            'terbaru' => Laporan::query()
                ->with('layanan')
                ->whereIn('status', ['menunggu', 'diproses'])
                ->latest()
                ->take(5)
                ->get(),
        ]);
    }
}
