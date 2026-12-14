<?php

namespace Tests\Feature\Admin;

use App\Models\Kecamatan;
use App\Models\User;
use App\Models\WilayahLinmas;
use Database\Seeders\WilayahLinmasCoordinateSeeder;
use Database\Seeders\WilayahLinmasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WilayahLinmasCoordinateSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinate_seeder_fills_master_wilayah_and_uses_a_repeatable_fallback(): void
    {
        $this->seed(WilayahLinmasSeeder::class);

        $this->seed(WilayahLinmasCoordinateSeeder::class);

        $this->assertSame(
            277,
            WilayahLinmas::query()
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->count(),
        );

        $knownVillage = $this->findWilayah('Buahdua', 'Bojongloa');
        $this->assertSame(-6.7295676, $knownVillage->latitude);
        $this->assertSame(107.9473399, $knownVillage->longitude);

        $fallbackVillage = $this->findWilayah('Tomo', 'Cicarimanah');
        $firstFallbackCoordinates = [$fallbackVillage->latitude, $fallbackVillage->longitude];
        $fallbackVillage->update(['latitude' => null, 'longitude' => null]);

        $this->seed(WilayahLinmasCoordinateSeeder::class);

        $refilledFallbackVillage = $fallbackVillage->fresh();
        $this->assertSame(
            $firstFallbackCoordinates,
            [
                $refilledFallbackVillage->latitude,
                $refilledFallbackVillage->longitude,
            ],
        );
    }

    public function test_coordinate_seeder_preserves_existing_and_partial_coordinates_and_related_records(): void
    {
        $this->seed(WilayahLinmasSeeder::class);
        $wilayah = $this->findWilayah('Buahdua', 'Bojongloa');
        $wilayah->update(['latitude' => -6.8123456, 'longitude' => 107.9123456]);
        $partialWilayah = $this->findWilayah('Buahdua', 'Buahdua');
        $partialWilayah->update(['latitude' => -6.7999999]);
        $personel = $wilayah->personelLinmas()->create([
            'nama' => 'Petugas Ronda',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $absensi = $wilayah->absensiLinmas()->create([
            'kecamatan_id' => $wilayah->kecamatan_id,
            'personel_linmas_id' => $personel->id,
            'nama_personel' => $personel->nama,
            'jenis_absensi' => 'masuk',
            'waktu_absen' => now(),
        ]);

        $this->seed(WilayahLinmasCoordinateSeeder::class);
        $this->seed(WilayahLinmasCoordinateSeeder::class);

        $this->assertSame(-6.8123456, $wilayah->fresh()->latitude);
        $this->assertSame(107.9123456, $wilayah->fresh()->longitude);
        $this->assertSame(-6.7999999, $partialWilayah->fresh()->latitude);
        $this->assertNull($partialWilayah->fresh()->longitude);
        $this->assertModelExists($personel);
        $this->assertModelExists($absensi);
    }

    public function test_admin_wilayah_edit_renders_a_clickable_leaflet_coordinate_picker(): void
    {
        $this->seed(WilayahLinmasSeeder::class);
        $wilayah = $this->findWilayah('Buahdua', 'Bojongloa');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.wilayah-linmas.edit', $wilayah))
            ->assertOk()
            ->assertSee('leaflet@1.9.4/dist/leaflet.css')
            ->assertSee('wilayah-coordinate-map')
            ->assertSee('sumedangCenter = [-6.8380, 107.9265]', false)
            ->assertSee("map.on('click'", false)
            ->assertSee('latitudeInput.value = latitude.toFixed(7)', false)
            ->assertSee('longitudeInput.value = longitude.toFixed(7)', false)
            ->assertSee('Koordinat tetap dapat diisi secara manual.');
    }

    private function findWilayah(string $namaKecamatan, string $namaWilayah): WilayahLinmas
    {
        $kecamatan = Kecamatan::query()->where('nama', $namaKecamatan)->firstOrFail();

        return WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatan->id)
            ->where('nama', $namaWilayah)
            ->firstOrFail();
    }
}
