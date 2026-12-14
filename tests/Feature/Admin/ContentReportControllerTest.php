<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\BeritaKeamanan;
use App\Models\ContentReport;
use App\Models\Kecamatan;
use App\Models\KomentarBeritaKeamanan;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_hide_reported_news_and_the_change_is_audited(): void
    {
        $wilayah = $this->createWilayah();
        $berita = $this->createBerita($wilayah);
        $tokens = $this->get(route('public.keamanan.news.show', $berita))->viewData('formTokens');
        $publicResponse = $this->post(route('public.keamanan.news.report', $berita), [
            'form_token' => $tokens['report_news'],
            'reason' => 'informasi_tidak_tepat',
        ]);
        $report = ContentReport::query()->firstOrFail();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $publicResponse->assertRedirect(route('public.keamanan.news.show', $berita));
        $this->actingAs($admin)
            ->post(route('admin.content-reports.review', $report), ['status' => 'hidden'])
            ->assertRedirect(route('admin.content-reports.index'));

        $this->assertFalse($berita->fresh()->is_published);
        $this->assertSame('hidden', $report->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'auditable_type' => 'berita_keamanan',
            'auditable_id' => $berita->id,
            'action' => 'updated',
        ]);
    }

    public function test_duplicate_pending_reports_for_one_item_are_not_added_to_the_queue(): void
    {
        $berita = $this->createBerita($this->createWilayah());

        foreach (range(1, 2) as $number) {
            $tokens = $this->get(route('public.keamanan.news.show', $berita))->viewData('formTokens');
            $this->post(route('public.keamanan.news.report', $berita), [
                'form_token' => $tokens['report_news'],
                'reason' => 'spam',
                'details' => 'Laporan warga '.$number,
            ])->assertRedirect();
        }

        $this->assertDatabaseCount('content_reports', 1);
    }

    public function test_public_can_report_a_visible_comment_for_admin_review(): void
    {
        $berita = $this->createBerita($this->createWilayah());
        $komentar = $berita->komentars()->create([
            'nama_pengirim' => 'Warga Pelapor',
            'isi_komentar' => 'Komentar yang perlu ditinjau.',
            'is_visible' => true,
        ]);
        $tokens = $this->get(route('public.keamanan.news.show', $berita))->viewData('formTokens');

        $this->post(route('public.keamanan.news.comments.report', [$berita, $komentar]), [
            'form_token' => $tokens['report_comments'][$komentar->id],
            'reason' => 'data_pribadi',
            'details' => 'Komentar memuat informasi pribadi.',
        ])->assertRedirect(route('public.keamanan.news.show', $berita).'#komentar');

        $this->assertDatabaseHas('content_reports', [
            'reportable_type' => KomentarBeritaKeamanan::class,
            'reportable_id' => $komentar->id,
            'reason' => 'data_pribadi',
            'details' => 'Komentar memuat informasi pribadi.',
            'status' => 'pending',
        ]);
    }

    public function test_petugas_cannot_review_public_content_reports(): void
    {
        $report = ContentReport::query()->create([
            'reportable_type' => BeritaKeamanan::class,
            'reportable_id' => 999,
            'reason' => 'spam',
        ]);
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->post(route('admin.content-reports.review', $report), ['status' => 'ignored'])
            ->assertForbidden();

        $this->assertSame('pending', $report->fresh()->status);
    }

    private function createWilayah(): WilayahLinmas
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Laporan Konten']);

        return WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'CR-01',
            'nama' => 'Desa Laporan Konten',
            'jenis' => 'desa',
        ]);
    }

    private function createBerita(WilayahLinmas $wilayah): BeritaKeamanan
    {
        return BeritaKeamanan::query()->create([
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'judul' => 'Berita untuk laporan konten',
            'kategori' => 'Kejadian',
            'isi_berita' => 'Informasi keamanan yang dapat ditinjau warga.',
            'is_published' => true,
        ]);
    }
}
