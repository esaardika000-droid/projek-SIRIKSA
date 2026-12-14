<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class LaporanHandlingDuration
{
    public static function sqlExpression(): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => '(julianday(laporans.completed_at) - julianday(laporans.created_at)) * 86400',
            'mysql', 'mariadb' => 'TIMESTAMPDIFF(SECOND, laporans.created_at, laporans.completed_at)',
            'pgsql' => 'EXTRACT(EPOCH FROM (laporans.completed_at - laporans.created_at))',
            default => throw new RuntimeException('Database driver belum didukung untuk menghitung durasi laporan.'),
        };
    }

    public static function format(?float $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        $hours = $seconds / 3600;

        return $hours >= 24
            ? number_format($hours / 24, 1).' hari'
            : number_format($hours, 1).' jam';
    }
}
