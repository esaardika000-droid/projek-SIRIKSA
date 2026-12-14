<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in([
                'laporan',
                'pemantauan_petugas_satpol_pp',
                'petugas_satpol_pp',
                'berita_keamanan',
                'komentar_berita_keamanan',
            ])],
            'action' => ['nullable', Rule::in(['created', 'updated'])],
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $auditLogs = AuditLog::query()
            ->with('actor:id,name,email')
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('auditable_type', $type))
            ->when($filters['action'] ?? null, fn ($query, string $action) => $query->where('action', $action))
            ->when($filters['from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['until'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-logs.index', compact('auditLogs', 'filters'));
    }
}
