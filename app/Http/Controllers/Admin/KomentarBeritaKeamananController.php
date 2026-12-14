<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KomentarBeritaKeamanan;
use Illuminate\Http\RedirectResponse;

class KomentarBeritaKeamananController extends Controller
{
    public function toggleVisibility(KomentarBeritaKeamanan $komentarBeritaKeamanan): RedirectResponse
    {
        $komentarBeritaKeamanan->update([
            'is_visible' => ! $komentarBeritaKeamanan->is_visible,
        ]);

        return redirect()->route('admin.berita-keamanan.show', $komentarBeritaKeamanan->beritaKeamanan)
            ->with('success', $komentarBeritaKeamanan->is_visible
                ? 'Komentar berhasil ditampilkan.'
                : 'Komentar berhasil disembunyikan.');
    }

    public function destroy(KomentarBeritaKeamanan $komentarBeritaKeamanan): RedirectResponse
    {
        $berita = $komentarBeritaKeamanan->beritaKeamanan;
        $komentarBeritaKeamanan->delete();

        return redirect()->route('admin.berita-keamanan.show', $berita)
            ->with('success', 'Komentar berhasil dihapus.');
    }
}
