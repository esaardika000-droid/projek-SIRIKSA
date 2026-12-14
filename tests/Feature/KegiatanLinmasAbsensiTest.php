<?php

namespace Tests\Feature;

use App\Models\Kecamatan;
use App\Models\KegiatanLinmas;
use App\Models\PersonelLinmas;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KegiatanLinmasAbsensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_personel_can_register_qr_attendance_once_on_the_activity_date(): void
    {
        $this->travelTo(Carbon::parse('2026-03-15 05:00:00', 'UTC'));
        [$kegiatan, $personel] = $this->createScheduledActivity();
        $endpoint = route('public.kegiatan-linmas.absensi.store', $kegiatan->qr_token);

        $formResponse = $this->get(route('public.kegiatan-linmas.absensi.show', $kegiatan->qr_token));
        $formResponse->assertOk()
            ->assertSee($kegiatan->nama)
            ->assertSee($personel->nama);

        $this->post($endpoint, [
            'form_token' => $formResponse->viewData('formToken'),
            'personel_linmas_id' => $personel->id,
        ])
            ->assertRedirect(route('public.kegiatan-linmas.absensi.show', $kegiatan->qr_token))
            ->assertSessionHas('kegiatan_absensi_confirmed', $personel->id);

        $this->assertDatabaseHas('kegiatan_linmas_personel', [
            'kegiatan_linmas_id' => $kegiatan->id,
            'personel_linmas_id' => $personel->id,
            'hadir_at' => '2026-03-15 05:00:00',
        ]);
        $this->get(route('public.kegiatan-linmas.absensi.show', $kegiatan->qr_token))
            ->assertOk()
            ->assertSee('Kehadiran berhasil dicatat')
            ->assertSee('sudah hadir');

        $this->from(route('public.kegiatan-linmas.absensi.show', $kegiatan->qr_token))
            ->post($endpoint, ['personel_linmas_id' => $personel->id])
            ->assertSessionHasErrors([
                'personel_linmas_id' => 'Kehadiran personel untuk kegiatan ini sudah tercatat.',
            ]);
    }

    public function test_activity_qr_rejects_personel_not_on_its_required_roster(): void
    {
        $this->travelTo(Carbon::parse('2026-03-15 05:00:00', 'UTC'));
        [$kegiatan] = $this->createScheduledActivity();
        $unassigned = $kegiatan->wilayahLinmas->personelLinmas()->create([
            'nama' => 'Linmas Tidak Ditugaskan',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);

        $this->from(route('public.kegiatan-linmas.absensi.show', $kegiatan->qr_token))
            ->post(route('public.kegiatan-linmas.absensi.store', $kegiatan->qr_token), [
                'personel_linmas_id' => $unassigned->id,
            ])
            ->assertSessionHasErrors('personel_linmas_id');

        $this->assertDatabaseMissing('kegiatan_linmas_personel', [
            'kegiatan_linmas_id' => $kegiatan->id,
            'personel_linmas_id' => $unassigned->id,
        ]);
    }

    public function test_activity_qr_rejects_attendance_outside_the_scheduled_local_date(): void
    {
        $this->travelTo(Carbon::parse('2026-03-15 05:00:00', 'UTC'));
        [$kegiatan, $personel] = $this->createScheduledActivity('2026-03-16 10:00:00');

        $this->from(route('public.kegiatan-linmas.absensi.show', $kegiatan->qr_token))
            ->post(route('public.kegiatan-linmas.absensi.store', $kegiatan->qr_token), [
                'personel_linmas_id' => $personel->id,
            ])
            ->assertSessionHasErrors([
                'personel_linmas_id' => 'Absensi QR kegiatan hanya dapat dicatat pada tanggal kegiatan.',
            ]);

        $this->assertDatabaseHas('kegiatan_linmas_personel', [
            'kegiatan_linmas_id' => $kegiatan->id,
            'personel_linmas_id' => $personel->id,
            'hadir_at' => null,
        ]);
    }

    /**
     * @return array{KegiatanLinmas, PersonelLinmas}
     */
    private function createScheduledActivity(string $eventTime = '2026-03-15 10:00:00'): array
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan QR']);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'QR-D-01',
            'nama' => 'Desa QR',
            'jenis' => 'desa',
        ]);
        $personel = $wilayah->personelLinmas()->create([
            'nama' => 'Linmas QR',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $kegiatan = KegiatanLinmas::query()->create([
            'wilayah_linmas_id' => $wilayah->id,
            'nama' => 'Kegiatan QR Terjadwal',
            'waktu_kegiatan' => Carbon::parse($eventTime, 'Asia/Jakarta')->utc(),
        ]);
        $kegiatan->personelLinmas()->attach($personel->id);

        return [$kegiatan, $personel];
    }
}
