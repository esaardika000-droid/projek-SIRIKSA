<?php

namespace Tests\Feature;

use App\Models\AbsensiLinmas;
use App\Models\Kecamatan;
use App\Models\User;
use App\Models\WilayahLinmas;
use App\Services\FormSubmissionTokenManager;
use Database\Seeders\WilayahLinmasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiriksaLinmasAbsensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_area_qr_opens_a_public_form_with_only_active_personnel(): void
    {
        [$kecamatan, $wilayah] = $this->seedArea();
        $activePersonel = $wilayah->personelLinmas()->create([
            'nama' => 'Asep Linmas',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $wilayah->personelLinmas()->create([
            'nama' => 'Personel Nonaktif',
            'jabatan_peran' => 'Anggota',
            'status' => 'nonaktif',
        ]);

        $this->assertSame(64, strlen($wilayah->qr_token));
        $this->get(route('public.linmas.absensi.show', $wilayah->qr_token))
            ->assertOk()
            ->assertSee($kecamatan->nama)
            ->assertSee($wilayah->nama)
            ->assertSee($activePersonel->nama)
            ->assertDontSee('Personel Nonaktif')
            ->assertSee('Kirim Absensi');

        $this->get(route('public.linmas.absensi.show', 'token-tidak-valid'))->assertNotFound();
    }

    public function test_personnel_can_submit_private_evidenced_attendance_and_see_confirmation(): void
    {
        Storage::fake('local');
        [, $wilayah] = $this->seedArea();
        $personel = $wilayah->personelLinmas()->create([
            'nama' => 'Dadan Petugas',
            'jabatan_peran' => 'Komandan Regu',
            'status' => 'aktif',
        ]);

        $this->travelTo(Carbon::parse('2026-11-24 03:00:00', 'UTC'));
        $this->post(route('public.linmas.absensi.store', $wilayah->qr_token), [
            'form_token' => $this->attendanceToken($wilayah->qr_token),
            'personel_linmas_id' => $personel->id,
            'jenis_absensi' => 'masuk',
            'catatan_lokasi' => 'Posko utama.',
            'foto_bukti' => UploadedFile::fake()->image('posko.jpg'),
        ])->assertRedirect(route('public.linmas.absensi.show', $wilayah->qr_token));

        $this->get(route('public.linmas.absensi.show', $wilayah->qr_token))
            ->assertOk()
            ->assertSee('Absensi berhasil dicatat')
            ->assertSee('Dadan Petugas')
            ->assertSee('Masuk Piket/Ronda')
            ->assertSee('24/11/2026 10:00:00 WIB')
            ->assertSee($wilayah->nama);

        $absensi = AbsensiLinmas::query()->firstOrFail();
        $this->assertDatabaseHas('absensi_linmas', [
            'id' => $absensi->id,
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'personel_linmas_id' => $personel->id,
            'nama_personel' => 'Dadan Petugas',
            'jenis_absensi' => 'masuk',
            'catatan_lokasi' => 'Posko utama.',
        ]);
        $this->assertNotNull($absensi->waktu_absen);
        Storage::disk('local')->assertExists($absensi->foto_bukti);
        $this->get(route('admin.absensi-linmas.photo', $absensi))
            ->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('admin.absensi-linmas.photo', $absensi))
            ->assertOk();
    }

    public function test_manual_names_are_allowed_and_registered_personnel_must_belong_to_qr_area(): void
    {
        [$kecamatan, $wilayah] = $this->seedArea();
        $otherDistrict = Kecamatan::query()->where('nama', 'Cibugel')->firstOrFail();
        $otherArea = WilayahLinmas::query()->where('kecamatan_id', $otherDistrict->id)->firstOrFail();
        $otherPersonel = $otherArea->personelLinmas()->create([
            'nama' => 'Personel Wilayah Lain',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);

        $this->from(route('public.linmas.absensi.show', $wilayah->qr_token))
            ->post(route('public.linmas.absensi.store', $wilayah->qr_token), [
                'personel_linmas_id' => $otherPersonel->id,
                'jenis_absensi' => 'masuk',
            ])
            ->assertSessionHasErrors('personel_linmas_id');

        $this->post(route('public.linmas.absensi.store', $wilayah->qr_token), [
            'form_token' => $this->attendanceToken($wilayah->qr_token),
            'nama_personel' => '  Nama   Manual  ',
            'jenis_absensi' => 'patroli',
        ])->assertRedirect(route('public.linmas.absensi.show', $wilayah->qr_token));

        $this->assertDatabaseHas('absensi_linmas', [
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'personel_linmas_id' => null,
            'nama_personel' => 'Nama Manual',
            'jenis_absensi' => 'patroli',
        ]);
    }

    public function test_masuk_and_pulang_are_limited_daily_while_patrol_can_repeat(): void
    {
        [, $wilayah] = $this->seedArea();
        $this->freezeTime();
        $personel = $wilayah->personelLinmas()->create([
            'nama' => 'Petugas Ronda',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $endpoint = route('public.linmas.absensi.store', $wilayah->qr_token);
        $basePayload = ['personel_linmas_id' => $personel->id];

        $this->post($endpoint, [
            ...$basePayload,
            'form_token' => $this->attendanceToken($wilayah->qr_token),
            'jenis_absensi' => 'masuk',
        ])->assertSessionDoesntHaveErrors();
        $sameNamePersonel = $wilayah->personelLinmas()->create([
            'nama' => 'Petugas Ronda',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $this->post($endpoint, [
            'personel_linmas_id' => $sameNamePersonel->id,
            'form_token' => $this->attendanceToken($wilayah->qr_token),
            'jenis_absensi' => 'masuk',
        ])
            ->assertSessionDoesntHaveErrors();
        $this->post($endpoint, [...$basePayload, 'jenis_absensi' => 'masuk'])
            ->assertSessionHasErrors('jenis_absensi');
        $this->post($endpoint, [
            ...$basePayload,
            'form_token' => $this->attendanceToken($wilayah->qr_token),
            'jenis_absensi' => 'pulang',
        ])->assertSessionDoesntHaveErrors();
        $this->post($endpoint, [...$basePayload, 'jenis_absensi' => 'pulang'])
            ->assertSessionHasErrors('jenis_absensi');
        $this->post($endpoint, [
            ...$basePayload,
            'form_token' => $this->attendanceToken($wilayah->qr_token),
            'jenis_absensi' => 'patroli',
        ])->assertSessionDoesntHaveErrors();
        $this->post($endpoint, [
            ...$basePayload,
            'form_token' => $this->attendanceToken($wilayah->qr_token),
            'jenis_absensi' => 'patroli',
        ])->assertRedirect(route('public.linmas.absensi.show', $wilayah->qr_token))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame(
            5,
            AbsensiLinmas::query()->count(),
            AbsensiLinmas::query()->get(['personel_linmas_id', 'jenis_absensi'])->toJson(),
        );
    }

    public function test_masuk_is_limited_by_the_local_day_across_utc_midnight(): void
    {
        [, $wilayah] = $this->seedArea();
        $personel = $wilayah->personelLinmas()->create([
            'nama' => 'Petugas Ronda',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $this->travelTo(Carbon::parse('2026-01-02 00:30:00', 'UTC'));
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $wilayah->kecamatan_id,
            'personel_linmas_id' => $personel->id,
            'nama_personel' => $personel->nama,
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-01-01 17:10:00', 'UTC'),
        ]);

        $this->post(route('public.linmas.absensi.store', $wilayah->qr_token), [
            'form_token' => $this->attendanceToken($wilayah->qr_token),
            'personel_linmas_id' => $personel->id,
            'jenis_absensi' => 'masuk',
        ])->assertSessionHasErrors('jenis_absensi');

        $this->assertDatabaseCount('absensi_linmas', 1);
    }

    public function test_masuk_is_allowed_after_the_local_day_changes_within_the_same_utc_day(): void
    {
        [, $wilayah] = $this->seedArea();
        $personel = $wilayah->personelLinmas()->create([
            'nama' => 'Petugas Ronda',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $this->travelTo(Carbon::parse('2026-01-02 17:10:00', 'UTC'));
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $wilayah->kecamatan_id,
            'personel_linmas_id' => $personel->id,
            'nama_personel' => $personel->nama,
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-01-02 16:50:00', 'UTC'),
        ]);

        $this->post(route('public.linmas.absensi.store', $wilayah->qr_token), [
            'form_token' => $this->attendanceToken($wilayah->qr_token),
            'personel_linmas_id' => $personel->id,
            'jenis_absensi' => 'masuk',
        ])->assertSessionDoesntHaveErrors();

        $this->assertDatabaseCount('absensi_linmas', 2);
    }

    public function test_admin_can_filter_records_render_and_rotate_area_qr_token(): void
    {
        [$kecamatan, $wilayah] = $this->seedArea();
        $this->freezeTime();
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Petugas Terpilih',
            'jenis_absensi' => 'patroli',
            'waktu_absen' => now(),
            'catatan_lokasi' => 'Rute posko ke balai desa.',
        ]);
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Petugas Tidak Terpilih',
            'jenis_absensi' => 'patroli',
            'waktu_absen' => now(),
        ]);

        $this->get(route('admin.absensi-linmas.index'))->assertRedirect(route('login'));

        $admin = User::factory()->create();
        $url = route('public.linmas.absensi.show', $wilayah->qr_token);
        $this->actingAs($admin)
            ->get(route('admin.absensi-linmas.index', [
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayah->id,
                'dari' => now(AbsensiLinmas::LOCAL_TIMEZONE)->toDateString(),
                'sampai' => now(AbsensiLinmas::LOCAL_TIMEZONE)->toDateString(),
                'jenis_absensi' => 'patroli',
                'q' => 'Petugas Terpilih',
                'qr_kecamatan_id' => $kecamatan->id,
                'qr_wilayah_id' => $wilayah->id,
            ]))
            ->assertOk()
            ->assertSee('Petugas Terpilih')
            ->assertSee(now(AbsensiLinmas::LOCAL_TIMEZONE)->format('d/m/Y H:i:s').' WIB')
            ->assertDontSee('Petugas Tidak Terpilih')
            ->assertSee('value="Petugas Terpilih"', false)
            ->assertSee('data-qr-url="'.$url.'"', false)
            ->assertSee('qrcode.min.js');

        $oldToken = $wilayah->qr_token;
        $this->post(route('admin.wilayah-linmas.qr-token', $wilayah))
            ->assertRedirect(route('admin.absensi-linmas.index', [
                'qr_kecamatan_id' => $kecamatan->id,
                'qr_wilayah_id' => $wilayah->id,
            ]));

        $newToken = $wilayah->fresh()->qr_token;
        $this->assertNotSame($oldToken, $newToken);
        $this->get(route('public.linmas.absensi.show', $oldToken))->assertNotFound();
        $this->get(route('public.linmas.absensi.show', $newToken))->assertOk();
    }

    public function test_admin_can_save_complete_coordinates_but_not_a_partial_pair(): void
    {
        [, $wilayah] = $this->seedArea();
        $admin = User::factory()->create();
        $endpoint = route('admin.wilayah-linmas.update', $wilayah);

        $this->actingAs($admin)
            ->put($endpoint, [
                'nama' => $wilayah->nama,
                'latitude' => '-6.8612345',
            ])
            ->assertSessionHasErrors('longitude');

        $this->put($endpoint, [
            'nama' => $wilayah->nama,
            'latitude' => '-6.8612345',
            'longitude' => '107.9123456',
        ])->assertRedirect(route('admin.wilayah-linmas.index'));

        $this->assertDatabaseHas('wilayah_linmas', [
            'id' => $wilayah->id,
            'latitude' => '-6.8612345',
            'longitude' => '107.9123456',
        ]);
    }

    public function test_attendance_map_filters_open_masuk_records_and_excludes_personal_data_from_markers(): void
    {
        [$kecamatan, $wilayah] = $this->seedArea();
        $wilayah->update(['latitude' => -6.8612345, 'longitude' => 107.9123456]);
        $personel = $wilayah->personelLinmas()->create([
            'nama' => 'Linmas Rahasia',
            'jabatan_peran' => 'Anggota',
            'no_hp_posko' => '081234567890',
            'status' => 'aktif',
        ]);
        $this->travelTo(Carbon::parse('2026-11-24 04:00:00', 'UTC'));

        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'personel_linmas_id' => $personel->id,
            'nama_personel' => $personel->nama,
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-11-24 02:00:00', 'UTC'),
        ]);
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'personel_linmas_id' => $personel->id,
            'nama_personel' => $personel->nama,
            'jenis_absensi' => 'pulang',
            'waktu_absen' => Carbon::parse('2026-11-24 03:00:00', 'UTC'),
        ]);
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Nama Manual',
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-11-23 02:30:00', 'UTC'),
        ]);
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Nama Manual',
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-11-24 02:30:00', 'UTC'),
        ]);
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Nama Manual Kedua',
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-11-24 02:45:00', 'UTC'),
        ]);
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Absen di Luar Periode',
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-11-22 02:00:00', 'UTC'),
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.absensi-linmas.index', [
                'kecamatan_id' => $kecamatan->id,
                'dari' => '2026-11-23',
                'sampai' => '2026-11-24',
            ]))
            ->assertOk()
            ->assertSee('leaflet@1.9.4/dist/leaflet.css')
            ->assertSee('Topografi (OpenTopoMap)')
            ->assertSee('Peta Jalan (OpenStreetMap)')
            ->assertSee('Khusus Sumedang')
            ->assertSee('Jawa Barat')
            ->assertSee('Peta Dunia')
            ->assertSee('sumedang-boundary.geojson')
            ->assertSee('CC BY 3.0 IGO')
            ->assertSee('tile.opentopomap.org/{z}/{x}/{y}.png', false)
            ->assertSee('tile.openstreetmap.org/{z}/{x}/{y}.png', false)
            ->assertSee('Desa Bojongloa')
            ->assertSee('Kecamatan Buahdua');

        $attendanceMap = $response->viewData('attendanceMap');
        $markers = $attendanceMap['markers'];
        $areas = $attendanceMap['areas'];
        $this->assertCount(1, $areas);
        $this->assertSame(2, $attendanceMap['total']);
        $this->assertSame(2, $areas->first()['jumlah']);
        $this->assertCount(2, $markers);
        $this->assertSame([
            'wilayahId',
            'latitude',
            'longitude',
            'wilayah',
            'kecamatan',
            'waktuMasuk',
        ], array_keys($markers->first()));
        $this->assertStringNotContainsString('Linmas Rahasia', json_encode($markers));
        $this->assertStringNotContainsString('081234567890', json_encode($markers));
    }

    public function test_admin_attendance_map_renders_without_google_maps_configuration(): void
    {
        [$kecamatan, $wilayah] = $this->seedArea();
        $wilayah->update(['latitude' => -6.8612345, 'longitude' => 107.9123456]);
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Personel Bertugas',
            'jenis_absensi' => 'masuk',
            'waktu_absen' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.absensi-linmas.index'))
            ->assertOk()
            ->assertSee('leaflet@1.9.4/dist/leaflet.js')
            ->assertSee('data-focus-village')
            ->assertSee('map.setMaxBounds(null)')
            ->assertSee('map.flyTo(sumedangCenter, 10)')
            ->assertDontSee('maps.googleapis.com');
    }

    public function test_admin_can_change_masuk_to_pulang_and_the_maps_stop_counting_it(): void
    {
        [$kecamatan, $wilayah] = $this->seedArea();
        $wilayah->update(['latitude' => -6.8612345, 'longitude' => 107.9123456]);
        $this->travelTo(Carbon::parse('2026-11-24 04:00:00', 'UTC'));

        $absensi = $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Petugas Ronda',
            'jenis_absensi' => 'masuk',
            'waktu_absen' => now()->subHour(),
        ]);
        $attendancePage = route('admin.absensi-linmas.index', [
            'kecamatan_id' => $kecamatan->id,
            'dari' => '2026-11-24',
            'sampai' => '2026-11-24',
        ]);

        $this->from($attendancePage)
            ->post(route('admin.absensi-linmas.mark-pulang', $absensi))
            ->assertRedirect(route('login'));
        $this->assertSame('masuk', $absensi->fresh()->jenis_absensi);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_WARGA]))
            ->from($attendancePage)
            ->post(route('admin.absensi-linmas.mark-pulang', $absensi))
            ->assertForbidden();
        $this->assertSame('masuk', $absensi->fresh()->jenis_absensi);

        $this->actingAs(User::factory()->create())
            ->from($attendancePage)
            ->post(route('admin.absensi-linmas.mark-pulang', $absensi))
            ->assertRedirect($attendancePage)
            ->assertSessionHas('success', 'Absensi berhasil diubah menjadi Pulang.');

        $absensi->refresh();
        $this->assertSame('pulang', $absensi->jenis_absensi);
        $this->assertSame(
            now()->utc()->format('Y-m-d H:i:s'),
            $absensi->waktu_absen->utc()->format('Y-m-d H:i:s'),
        );

        $adminMap = $this->get(route('admin.absensi-linmas.index', [
            'kecamatan_id' => $kecamatan->id,
            'dari' => '2026-11-24',
            'sampai' => '2026-11-24',
        ]))->assertOk();
        $this->assertSame(0, $adminMap->viewData('attendanceMap')['total']);

        $publicMap = $this->get(route('public.linmas-transparency.index', [
            'bulan' => '2026-11',
        ]))->assertOk();
        $this->assertSame(0, $publicMap->viewData('attendanceMap')['total']);
    }

    public function test_admin_cannot_change_closed_or_non_masuk_attendance_to_pulang(): void
    {
        [$kecamatan, $wilayah] = $this->seedArea();
        $this->freezeTime();
        $closedMasuk = $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Petugas Sudah Pulang',
            'jenis_absensi' => 'masuk',
            'waktu_absen' => now()->subHour(),
        ]);
        $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Petugas Sudah Pulang',
            'jenis_absensi' => 'pulang',
            'waktu_absen' => now()->subMinutes(30),
        ]);
        $absensi = $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $kecamatan->id,
            'nama_personel' => 'Petugas Patroli',
            'jenis_absensi' => 'patroli',
            'waktu_absen' => now(),
        ]);

        $admin = User::factory()->create();
        $response = $this->actingAs($admin)
            ->get(route('admin.absensi-linmas.index'))
            ->assertOk();
        $this->assertNotContains($closedMasuk->id, $response->viewData('openMasukIds'));

        $this->from(route('admin.absensi-linmas.index'))
            ->post(route('admin.absensi-linmas.mark-pulang', $closedMasuk))
            ->assertSessionHasErrors([
                'jenis_absensi' => 'Hanya catatan absensi Masuk yang dapat diubah menjadi Pulang.',
            ]);
        $this->assertSame('masuk', $closedMasuk->fresh()->jenis_absensi);

        $this->from(route('admin.absensi-linmas.index'))
            ->post(route('admin.absensi-linmas.mark-pulang', $absensi))
            ->assertSessionHasErrors([
                'jenis_absensi' => 'Hanya catatan absensi Masuk yang dapat diubah menjadi Pulang.',
            ]);

        $this->assertSame('patroli', $absensi->fresh()->jenis_absensi);
    }

    public function test_public_keamanan_page_links_to_linmas_qr_attendance(): void
    {
        $this->get(route('public.keamanan.index'))
            ->assertOk()
            ->assertSee('Absensi piket dan patroli melalui QR')
            ->assertSee('Informasi absensi QR untuk personel Linmas');
    }

    /**
     * @return array{Kecamatan, WilayahLinmas}
     */
    private function seedArea(): array
    {
        $this->seed(WilayahLinmasSeeder::class);
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatan->id)
            ->where('nama', 'Bojongloa')
            ->firstOrFail();

        return [$kecamatan, $wilayah];
    }

    private function attendanceToken(string $qrToken): string
    {
        $wilayah = WilayahLinmas::query()->where('qr_token', $qrToken)->firstOrFail();

        return app(FormSubmissionTokenManager::class)->issue(
            request(),
            'public.linmas.absensi:'.$wilayah->id,
        );
    }
}
