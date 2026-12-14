<?php

namespace Tests\Feature;

use App\Models\Kecamatan;
use App\Models\Laporan;
use App\Models\Layanan;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PemantauanPetugasSatpolPpProgressHistory;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use App\Models\WilayahLinmas;
use Database\Seeders\PetugasSatpolPpDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PetugasTugasTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_login_shows_team_tasks_read_only_and_hides_other_fields(): void
    {
        [$user, $petugas] = $this->createOfficer('Petugas Terhubung', 'siaga', [
            'email' => 'petugas-terhubung@example.test',
            'password' => 'petugas-password',
        ]);
        [, $otherPetugas] = $this->createOfficer('Petugas Satu Bidang');
        [, $otherFieldPetugas] = $this->createOfficer(
            'Petugas Bidang Lain',
            'siaga',
            [],
            'Penegakan Produk Hukum Daerah (Perda)',
        );
        $this->createTask($petugas, 'Tugas yang menjadi milik petugas');
        $this->createTask($otherPetugas, 'Tugas bidang yang hanya-baca');
        $this->createTask($otherFieldPetugas, 'Tugas bidang lain rahasia');

        $this->post(route('petugas.login.submit'), [
            'email' => 'petugas-terhubung@example.test',
            'password' => 'petugas-password',
        ])->assertRedirect(route('petugas.tugas.index'));

        $this->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee('Tugas Saya')
            ->assertSee('Tugas yang menjadi milik petugas')
            ->assertSee('Tugas bidang yang hanya-baca')
            ->assertSee('Tugas ini hanya dapat diperbarui oleh petugas penanggung jawab.')
            ->assertDontSee('Tugas bidang lain rahasia');

        $this->assertAuthenticatedAs($user);
    }

    public function test_petugas_can_check_in_and_complete_a_task_with_private_evidence(): void
    {
        Storage::fake('local');
        $startedAt = Carbon::parse('2026-03-15 09:00:00', 'Asia/Jakarta');
        [$user, $petugas] = $this->createOfficer('Petugas Pelaksana');
        $task = $this->createTask($petugas, 'Penanganan laporan warga', 30);
        $this->travelTo($startedAt);

        $tokens = $this->actingAs($user)->get(route('petugas.tugas.index'))->viewData('formTokens');
        $this->actingAs($user)
            ->post(route('petugas.tugas.start', $task), [
                'form_token' => $tokens[$task->id]['start'],
            ])
            ->assertRedirect(route('petugas.tugas.index'));

        $task->refresh();
        $this->assertSame('bertugas', $task->status_tugas);
        $this->assertTrue($task->waktu_mulai->equalTo($startedAt));
        $this->assertSame('bertugas', $petugas->fresh()->status_tugas);

        $finishedAt = $startedAt->copy()->addMinutes(20);
        $this->travelTo($finishedAt);
        $tokens = $this->actingAs($user)->get(route('petugas.tugas.index'))->viewData('formTokens');
        $this->post(route('petugas.tugas.complete', $task), [
            'form_token' => $tokens[$task->id]['complete'],
            'sesuai_prosedur' => '1',
            'status_biaya' => 'gratis',
            'realisasi_waktu_menit' => '20',
            'catatan_lapangan' => 'Pelaksanaan sesuai alur lapangan.',
            'bukti_lapangan' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('petugas.tugas.index'));

        $task->refresh();
        $this->assertSame('selesai', $task->status_tugas);
        $this->assertSame(20, $task->realisasi_waktu_menit);
        $this->assertSame(20, $task->realisasi_durasi_menit);
        $this->assertSame('Pelaksanaan sesuai alur lapangan.', $task->catatan_lapangan);
        $this->assertSame('sesuai', $task->status_kepatuhan);
        $this->assertTrue($task->sesuai_prosedur);
        $this->assertTrue($task->sesuai_biaya);
        $this->assertNotNull($task->bukti_lapangan_path);
        Storage::disk('local')->assertExists($task->bukti_lapangan_path);

        $this->get(route('petugas.tugas.evidence', $task))->assertOk();
        $this->post(route('petugas.tugas.complete', $task), [
            'form_token' => $tokens[$task->id]['complete'],
            'sesuai_prosedur' => '1',
            'status_biaya' => 'gratis',
            'realisasi_waktu_menit' => '20',
        ])->assertSessionHasErrors('tugas');
    }

    public function test_petugas_can_update_progress_and_complete_from_the_unified_form(): void
    {
        [$user, $petugas] = $this->createOfficer('Petugas Progres Terpadu');
        $task = $this->createTask($petugas, 'Tugas progres terpadu', 60);
        $startedAt = Carbon::parse('2026-03-15 09:00:00', 'Asia/Jakarta');
        $this->travelTo($startedAt);

        $tokens = $this->actingAs($user)->get(route('petugas.tugas.index'))->viewData('formTokens');
        $this->actingAs($user)
            ->post(route('petugas.tugas.progress', $task), [
                'form_token' => $tokens[$task->id]['progress'],
                'status_tugas' => 'bertugas',
                'realisasi_waktu_menit' => '20',
                'catatan_lapangan' => 'Pemeriksaan lapangan sedang berjalan.',
            ])
            ->assertRedirect(route('petugas.tugas.index'));

        $task->refresh();
        $this->assertSame('bertugas', $task->status_tugas);
        $this->assertSame(20, $task->realisasi_waktu_menit);
        $this->assertSame('Pemeriksaan lapangan sedang berjalan.', $task->catatan_lapangan);
        $this->assertSame('bertugas', $petugas->fresh()->status_tugas);

        $this->travelTo($startedAt->copy()->addMinutes(30));
        $tokens = $this->actingAs($user)->get(route('petugas.tugas.index'))->viewData('formTokens');
        $this->actingAs($user)
            ->post(route('petugas.tugas.progress', $task), [
                'form_token' => $tokens[$task->id]['progress'],
                'status_tugas' => 'selesai',
                'realisasi_waktu_menit' => '30',
                'catatan_lapangan' => 'Pemeriksaan selesai dan hasil sudah dicatat.',
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
            ])
            ->assertRedirect(route('petugas.tugas.index'));

        $task->refresh();
        $this->assertSame('selesai', $task->status_tugas);
        $this->assertSame(30, $task->realisasi_waktu_menit);
        $this->assertSame(30, $task->realisasi_durasi_menit);
        $this->assertSame('Pemeriksaan selesai dan hasil sudah dicatat.', $task->catatan_lapangan);
        $this->assertSame('sesuai', $task->status_kepatuhan);
        $this->assertSame('siaga', $petugas->fresh()->status_tugas);

        $history = PemantauanPetugasSatpolPpProgressHistory::query()
            ->where('pemantauan_petugas_satpol_pp_id', $task->id)
            ->orderBy('id')
            ->get();
        $this->assertSame(['started', 'completed'], $history->pluck('action')->all());
        $this->assertSame($user->id, $history->first()->actor_user_id);
        $this->assertSame('bertugas', $history->first()->after['status_tugas']);
        $this->assertSame('selesai', $history->last()->after['status_tugas']);

        $this->actingAs($user)
            ->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee('Riwayat progres')
            ->assertSee('Mulai tugas')
            ->assertSee('Selesaikan tugas');
    }

    public function test_petugas_progress_preserves_manual_fields_when_they_are_omitted(): void
    {
        [$user, $petugas] = $this->createOfficer('Petugas Preservasi');
        $task = $this->createTask($petugas, 'Tugas preserve manual');
        $task->forceFill([
            'status_tugas' => 'bertugas',
            'waktu_mulai' => Carbon::parse('2026-03-15 09:00:00', 'Asia/Jakarta')->utc(),
            'realisasi_waktu_menit' => 25,
            'catatan_lapangan' => 'CATATAN MANUAL DIPERTAHANKAN',
        ])->save();
        $tokens = $this->actingAs($user)->get(route('petugas.tugas.index'))->viewData('formTokens');

        $this->actingAs($user)
            ->post(route('petugas.tugas.progress', $task), [
                'form_token' => $tokens[$task->id]['progress'],
                'status_tugas' => 'bertugas',
            ])
            ->assertRedirect(route('petugas.tugas.index'));

        $task->refresh();
        $this->assertSame(25, $task->realisasi_waktu_menit);
        $this->assertSame('CATATAN MANUAL DIPERTAHANKAN', $task->catatan_lapangan);
    }

    public function test_petugas_portal_shows_task_details_summary_and_status_filter(): void
    {
        [$user, $petugas] = $this->createOfficer('Petugas Detail');
        $siagaTask = $this->createTask($petugas, 'Tugas Siaga Detail');
        $siagaTask->forceFill([
            'deskripsi_tugas' => 'Lakukan pemeriksaan lapangan sesuai arahan.',
            'checklist_sop' => ['Konfirmasi lokasi', 'Catat hasil'],
        ])->save();
        $completedTask = $this->createTask($petugas, 'Tugas Selesai Detail');
        $completedTask->forceFill([
            'status_tugas' => 'selesai',
            'waktu_mulai' => Carbon::parse('2026-03-15 09:00:00', 'Asia/Jakarta')->utc(),
            'waktu_selesai' => Carbon::parse('2026-03-15 09:30:00', 'Asia/Jakarta')->utc(),
            'realisasi_waktu_menit' => 30,
            'status_kepatuhan' => 'sesuai',
        ])->save();

        $response = $this->actingAs($user)->get(route('petugas.tugas.index'));

        $response->assertOk()
            ->assertSee('Tugas aktif milik Anda')
            ->assertSee('Tugas selesai milik Anda')
            ->assertSee('Deskripsi / arahan tugas lapangan')
            ->assertSee('Checklist / indikator SOP')
            ->assertSee('Lakukan pemeriksaan lapangan sesuai arahan.')
            ->assertSee('Konfirmasi lokasi')
            ->assertSee('Perbarui progres tugas')
            ->assertSee('name="realisasi_waktu_menit"', false);
        $this->assertSame(['aktif' => 1, 'selesai' => 1], $response->viewData('taskSummary'));

        $this->actingAs($user)
            ->get(route('petugas.tugas.index', ['status_tugas' => 'siaga']))
            ->assertOk()
            ->assertSee('Tugas Siaga Detail')
            ->assertDontSee('Tugas Selesai Detail');
    }

    public function test_petugas_portal_shows_sla_warning_for_near_deadline_and_overdue_tasks(): void
    {
        $this->travelTo(Carbon::parse('2026-03-15 12:00:00', 'Asia/Jakarta'));
        [$user, $petugas] = $this->createOfficer('Petugas SLA');
        $nearDeadline = $this->createTask($petugas, 'Tugas mendekati tenggat', 60);
        $nearDeadline->forceFill([
            'status_tugas' => 'bertugas',
            'waktu_mulai' => Carbon::parse('2026-03-15 11:00:00', 'Asia/Jakarta')->utc(),
            'deadline_at' => Carbon::parse('2026-03-15 12:10:00', 'Asia/Jakarta')->utc(),
        ])->save();
        $overdue = $this->createTask($petugas, 'Tugas melewati tenggat', 60);
        $overdue->forceFill([
            'status_tugas' => 'bertugas',
            'waktu_mulai' => Carbon::parse('2026-03-15 10:00:00', 'Asia/Jakarta')->utc(),
            'deadline_at' => Carbon::parse('2026-03-15 11:50:00', 'Asia/Jakarta')->utc(),
        ])->save();

        $this->actingAs($user)
            ->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee('Mendekati tenggat · 10 menit')
            ->assertSee('Melewati tenggat · 10 menit');
    }

    public function test_noncompliant_completion_and_invalid_evidence_are_rejected_or_recorded_correctly(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $petugas = $this->createProfile($user, 'Petugas Tidak Sesuai');
        $task = $this->createTask($petugas, 'Tugas tidak sesuai SOP', 10);
        $startedAt = Carbon::parse('2026-03-15 09:00:00', 'Asia/Jakarta');
        $this->travelTo($startedAt);
        $tokens = $this->actingAs($user)->get(route('petugas.tugas.index'))->viewData('formTokens');
        $this->actingAs($user)->post(route('petugas.tugas.start', $task), [
            'form_token' => $tokens[$task->id]['start'],
        ]);
        $this->travelTo($startedAt->copy()->addMinutes(12));
        $tokens = $this->actingAs($user)->get(route('petugas.tugas.index'))->viewData('formTokens');

        $this->post(route('petugas.tugas.complete', $task), [
            'form_token' => $tokens[$task->id]['complete'],
            'sesuai_prosedur' => '0',
            'status_biaya' => 'tidak_sesuai',
            'realisasi_waktu_menit' => '12',
            'catatan_lapangan' => 'Diperlukan evaluasi.',
            'bukti_lapangan' => UploadedFile::fake()->create('bukti.pdf', 10241, 'application/pdf'),
        ])->assertSessionHasErrors(['bukti_lapangan']);

        $this->post(route('petugas.tugas.complete', $task), [
            'form_token' => $tokens[$task->id]['complete'],
            'sesuai_prosedur' => '0',
            'status_biaya' => 'tidak_sesuai',
            'realisasi_waktu_menit' => '12',
            'catatan_lapangan' => 'Diperlukan evaluasi.',
            'bukti_lapangan' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('petugas.tugas.index'));

        $task->refresh();
        $this->assertSame(12, $task->realisasi_waktu_menit);
        $this->assertSame('tidak_sesuai', $task->status_kepatuhan);
        $this->assertSame('Diperlukan evaluasi.', $task->catatan_lapangan);
    }

    public function test_admin_configures_service_sla_and_assignments_inherit_the_service_deadline(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        [, $petugas] = $this->createOfficer('Petugas Penugasan');
        $assignedAt = Carbon::parse('2026-03-15 10:00:00', 'Asia/Jakarta');
        $this->travelTo($assignedAt);

        $this->actingAs($admin)
            ->post(route('admin.layanan.store'), [
                'nama_layanan' => 'Layanan Penugasan Uji',
                'deskripsi' => 'Layanan untuk pengujian SLA penugasan.',
                'persyaratan' => 'Identitas pemohon.',
                'waktu_proses' => 'Satu hari kerja.',
                'standar_waktu_menit' => 45,
                'biaya_layanan' => 'GRATIS (Rp 0)',
                'dasar_hukum' => '',
                'prosedur' => 'Verifikasi dan tindak lanjuti.',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.layanan.index'));
        $layanan = Layanan::query()->where('nama_layanan', 'Layanan Penugasan Uji')->firstOrFail();
        $this->assertSame(45, $layanan->standar_waktu_menit);

        $this->post(route('admin.pemantauan-satpol-pp.assign'), [
            'petugas_satpol_pp_id' => $petugas->id,
            'layanan_id' => $layanan->id,
            'prioritas' => 'tinggi',
            'catatan_tindak_lanjut' => 'Periksa lokasi dan dokumentasikan hasil.',
        ])->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

        $scheduledTask = PemantauanPetugasSatpolPp::query()->firstOrFail();
        $this->assertSame('siaga', $scheduledTask->status_tugas);
        $this->assertNull($scheduledTask->waktu_mulai);
        $this->assertSame($layanan->id, $scheduledTask->layanan_id);
        $this->assertSame(45, $scheduledTask->standar_waktu_menit);
        $this->assertTrue($scheduledTask->deadline_at->equalTo($assignedAt->copy()->addMinutes(45)));
        $this->assertSame('tinggi', $scheduledTask->prioritas);

        $report = $this->createReport($layanan);
        $this->post(route('admin.laporan.assign', $report), [
            'petugas_satpol_pp_id' => $petugas->id,
            'prioritas' => 'sedang',
            'catatan_tindak_lanjut' => 'Tindak lanjuti laporan warga.',
        ])->assertRedirect(route('admin.laporan.show', $report));

        $report->refresh();
        $reportTask = $report->pemantauans()->firstOrFail();
        $this->assertSame('diproses', $report->status);
        $this->assertTrue($report->deadline_at->equalTo($report->created_at->copy()->addMinutes(45)));
        $this->assertSame($report->deadline_at->toDateTimeString(), $reportTask->deadline_at->toDateTimeString());
    }

    public function test_petugas_can_handover_a_task_and_the_transfer_is_audited(): void
    {
        [$user, $petugasAwal] = $this->createOfficer('Petugas Awal');
        [, $petugasTujuan] = $this->createOfficer('Petugas Tujuan');
        $task = $this->createTask($petugasAwal, 'Tugas serah-terima');
        $tokens = $this->actingAs($user)->get(route('petugas.tugas.index'))->viewData('formTokens');

        $this->actingAs($user)
            ->post(route('petugas.tugas.handover', $task), [
                'form_token' => $tokens[$task->id]['handover'],
                'petugas_satpol_pp_id' => $petugasTujuan->id,
                'catatan' => 'Dilanjutkan oleh regu berikutnya.',
            ])
            ->assertRedirect(route('petugas.tugas.index'));

        $this->assertSame($petugasTujuan->id, $task->fresh()->petugas_satpol_pp_id);
        $this->assertDatabaseHas('pemantauan_petugas_satpol_pp_handoffs', [
            'pemantauan_petugas_satpol_pp_id' => $task->id,
            'dari_petugas_satpol_pp_id' => $petugasAwal->id,
            'ke_petugas_satpol_pp_id' => $petugasTujuan->id,
            'dari_nama' => 'Petugas Awal',
            'ke_nama' => 'Petugas Tujuan',
            'catatan' => 'Dilanjutkan oleh regu berikutnya.',
        ]);

        $this->actingAs($user)->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee('Tugas serah-terima')
            ->assertSee('Tugas ini hanya dapat diperbarui oleh petugas penanggung jawab.');
        $this->actingAs($petugasTujuan->user)->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee('Tugas serah-terima')
            ->assertSee('Mulai Tangani')
            ->assertDontSee('Tugas ini hanya dapat diperbarui oleh petugas penanggung jawab.')
            ->assertSee('Riwayat serah-terima');
    }

    public function test_petugas_cannot_start_another_profiles_task(): void
    {
        $attacker = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $this->createProfile($attacker, 'Petugas Tidak Berwenang');
        $ownerUser = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $owner = $this->createProfile($ownerUser, 'Petugas Pemilik');
        $task = $this->createTask($owner, 'Tugas milik orang lain');

        $this->actingAs($attacker)
            ->post(route('petugas.tugas.start', $task))
            ->assertNotFound();

        $this->assertSame('siaga', $task->fresh()->status_tugas);
        $this->assertNull($task->fresh()->waktu_mulai);
    }

    public function test_petugas_cannot_handover_a_task_to_another_field(): void
    {
        [$user, $petugas] = $this->createOfficer('Petugas Tibumtranmas');
        [, $targetPetugas] = $this->createOfficer(
            'Petugas Perda',
            'siaga',
            [],
            'Penegakan Produk Hukum Daerah (Perda)',
        );
        $task = $this->createTask($petugas, 'Tugas lintas bidang');
        $tokens = $this->actingAs($user)->get(route('petugas.tugas.index'))->viewData('formTokens');

        $this->actingAs($user)
            ->post(route('petugas.tugas.handover', $task), [
                'form_token' => $tokens[$task->id]['handover'],
                'petugas_satpol_pp_id' => $targetPetugas->id,
            ])
            ->assertSessionHasErrors('petugas_satpol_pp_id');

        $this->assertSame($petugas->id, $task->fresh()->petugas_satpol_pp_id);
    }

    public function test_admin_cannot_access_the_petugas_task_portal(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('petugas.tugas.index'))
            ->assertForbidden();
    }

    public function test_petugas_without_a_linked_profile_cannot_access_the_task_portal(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($user)
            ->get(route('petugas.tugas.index'))
            ->assertForbidden();
    }

    public function test_nonaktif_petugas_cannot_access_the_task_portal(): void
    {
        [$user] = $this->createOfficer('Petugas Nonaktif', 'nonaktif');

        $this->actingAs($user)
            ->get(route('petugas.tugas.index'))
            ->assertForbidden();
    }

    public function test_admin_cannot_assign_tasks_until_the_service_has_a_numeric_sla(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        [, $petugas] = $this->createOfficer('Petugas Tanpa SLA');
        $layanan = Layanan::query()->create([
            'nama_layanan' => 'Layanan Tanpa SLA',
            'deskripsi' => 'Layanan untuk menguji konfigurasi SLA wajib.',
            'persyaratan' => 'Identitas pemohon.',
            'waktu_proses' => 'Sesuai ketentuan.',
            'biaya_layanan' => 'GRATIS (Rp 0)',
            'prosedur' => 'Verifikasi dan tindak lanjuti.',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pemantauan-satpol-pp.assign'), [
                'petugas_satpol_pp_id' => $petugas->id,
                'layanan_id' => $layanan->id,
                'prioritas' => 'sedang',
            ])
            ->assertSessionHasErrors('layanan_id');

        $this->assertDatabaseCount('pemantauan_petugas_satpol_pps', 0);
    }

    public function test_demo_seeder_preserves_existing_passwords_and_is_blocked_in_production(): void
    {
        $existingUser = User::factory()->create([
            'email' => 'petugas-ketertiban@siriksa.test',
            'password' => 'local-original-password',
            'role' => User::ROLE_PETUGAS,
        ]);

        $this->seed(PetugasSatpolPpDemoSeeder::class);
        $this->seed(PetugasSatpolPpDemoSeeder::class);

        $this->assertTrue(Hash::check('local-original-password', $existingUser->fresh()->password));
        $this->assertSame(3, User::query()->where('role', User::ROLE_PETUGAS)->count());
        $this->assertSame(3, PetugasSatpolPp::query()->whereIn('regu_bidang', [
            'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
            'Penegakan Produk Hukum Daerah (Perda)',
            'Perlindungan Masyarakat (Linmas)',
        ])->count());
        $this->assertSame(9, PemantauanPetugasSatpolPp::query()->count());
        $this->assertSame(3, PemantauanPetugasSatpolPp::query()
            ->where('demo_key', 'like', 'satpol-demo:tibumtranmas%')
            ->count());
        $this->assertSame(3, PemantauanPetugasSatpolPp::query()
            ->where('demo_key', 'like', 'satpol-demo:perda%')
            ->count());
        $this->assertSame(3, PemantauanPetugasSatpolPp::query()
            ->where('demo_key', 'like', 'satpol-demo:linmas%')
            ->count());

        $demoTask = PemantauanPetugasSatpolPp::query()
            ->where('demo_key', 'satpol-demo:perda')
            ->firstOrFail();
        $demoTask->forceFill([
            'status_tugas' => 'bertugas',
            'waktu_selesai' => null,
            'realisasi_waktu_menit' => null,
            'catatan_lapangan' => 'CATATAN USER DIPERTAHANKAN',
            'rekomendasi_manual' => 'REKOMENDASI USER DIPERTAHANKAN',
        ])->save();

        $this->seed(PetugasSatpolPpDemoSeeder::class);

        $demoTask->refresh();
        $this->assertSame('bertugas', $demoTask->status_tugas);
        $this->assertNull($demoTask->waktu_selesai);
        $this->assertSame('CATATAN USER DIPERTAHANKAN', $demoTask->catatan_lapangan);
        $this->assertSame('REKOMENDASI USER DIPERTAHANKAN', $demoTask->rekomendasi_manual);

        config(['app.env' => 'production']);
        $this->expectException(RuntimeException::class);
        $this->seed(PetugasSatpolPpDemoSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $userAttributes
     * @return array{0: User, 1: PetugasSatpolPp}
     */
    private function createOfficer(
        string $name,
        string $status = 'siaga',
        array $userAttributes = [],
        string $reguBidang = 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
    ): array {
        $user = User::factory()->create([
            'role' => User::ROLE_PETUGAS,
            ...$userAttributes,
        ]);

        return [$user, $this->createProfile($user, $name, $status, $reguBidang)];
    }

    private function createProfile(
        User $user,
        string $name,
        string $status = 'siaga',
        string $reguBidang = 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
    ): PetugasSatpolPp {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan '.$user->id]);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'PT-'.$user->id,
            'nama' => 'Desa Tugas '.$user->id,
            'jenis' => 'desa',
        ]);

        return PetugasSatpolPp::query()->create([
            'nama' => $name,
            'user_id' => $user->id,
            'nip_nrp' => 'TEST-PETUGAS-'.$user->id,
            'regu_bidang' => $reguBidang,
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => $status,
        ]);
    }

    private function createTask(
        PetugasSatpolPp $petugas,
        string $judul,
        int $standard = 60,
    ): PemantauanPetugasSatpolPp {
        return PemantauanPetugasSatpolPp::query()->create([
            'petugas_satpol_pp_id' => $petugas->id,
            'jenis_layanan_tugas' => $judul,
            'status_tugas' => 'siaga',
            'prioritas' => 'sedang',
            'standar_waktu_menit' => $standard,
            'sesuai_prosedur' => false,
            'prosedur_sesuai' => false,
            'sesuai_biaya' => false,
            'status_biaya' => 'gratis',
        ]);
    }

    private function createReport(Layanan $layanan): Laporan
    {
        return Laporan::query()->create([
            'nomor_tiket' => 'WPP-TUGAS-'.fake()->unique()->numerify('####'),
            'layanan_id' => $layanan->id,
            'nama_pelapor' => 'Pelapor Tugas',
            'kontak_pelapor' => 'pelapor@example.test',
            'judul_laporan' => 'Laporan untuk penugasan',
            'uraian_laporan' => 'Uraian laporan yang memerlukan tindak lanjut petugas lapangan.',
            'status' => 'menunggu',
        ]);
    }
}
