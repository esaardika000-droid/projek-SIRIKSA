<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Kecamatan;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_list_records_petugas_changes_without_sensitive_fields(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = Kecamatan::query()->create(['nama' => 'Sumedang Utara']);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'AUD-01',
            'nama' => 'Jatihurip',
            'jenis' => 'desa',
        ]);
        $this->actingAs($admin);

        $petugas = PetugasSatpolPp::query()->create([
            'nama' => 'Petugas Audit',
            'nip_nrp' => 'NIP-RAHASIA-123',
            'regu_bidang' => 'Ketertiban Umum',
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => 'siaga',
        ]);
        $petugas->update(['status_tugas' => 'bertugas']);

        $entry = AuditLog::query()
            ->where('auditable_type', 'petugas_satpol_pp')
            ->where('auditable_id', $petugas->id)
            ->where('action', 'updated')
            ->firstOrFail();

        $this->assertSame(['status_tugas' => 'siaga'], $entry->before);
        $this->assertSame(['status_tugas' => 'bertugas'], $entry->after);
        $this->assertArrayNotHasKey('nip_nrp', $entry->after);

        $this->get(route('admin.audit-logs.index', ['type' => 'petugas_satpol_pp']))
            ->assertOk()
            ->assertSee('Riwayat Audit')
            ->assertSee('Petugas Audit')
            ->assertSee('bertugas')
            ->assertDontSee('NIP-RAHASIA-123');
    }

    public function test_petugas_cannot_access_audit_history(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();
    }

    public function test_task_changes_are_audited_and_filterable_by_type(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Audit Tugas']);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'AUD-TASK-01',
            'nama' => 'Desa Audit Tugas',
            'jenis' => 'desa',
        ]);
        $petugas = PetugasSatpolPp::query()->create([
            'nama' => 'Petugas Audit Tugas',
            'regu_bidang' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => 'siaga',
        ]);
        $task = PemantauanPetugasSatpolPp::query()->create([
            'petugas_satpol_pp_id' => $petugas->id,
            'jenis_layanan_tugas' => 'Audit progres tugas',
            'status_tugas' => 'siaga',
            'standar_waktu_menit' => 60,
            'sesuai_prosedur' => false,
            'sesuai_biaya' => false,
            'status_biaya' => 'gratis',
        ]);

        $this->actingAs($admin);
        $task->update([
            'status_tugas' => 'bertugas',
            'waktu_mulai' => '2026-03-15 09:00:00',
            'realisasi_waktu_menit' => 20,
            'catatan_lapangan' => 'Catatan audit tugas',
        ]);

        $entry = AuditLog::query()
            ->where('auditable_type', 'pemantauan_petugas_satpol_pp')
            ->where('auditable_id', $task->id)
            ->where('action', 'updated')
            ->firstOrFail();

        $this->assertSame($admin->id, $entry->actor_user_id);
        $this->assertSame('siaga', $entry->before['status_tugas']);
        $this->assertSame('bertugas', $entry->after['status_tugas']);
        $this->assertSame(20, $entry->after['realisasi_waktu_menit']);

        $this->get(route('admin.audit-logs.index', [
            'type' => 'pemantauan_petugas_satpol_pp',
        ]))
            ->assertOk()
            ->assertSee('Tugas Petugas Satpol PP')
            ->assertSee('bertugas')
            ->assertSee('Catatan audit tugas');
    }
}
