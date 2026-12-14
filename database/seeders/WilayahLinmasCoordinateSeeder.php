<?php

namespace Database\Seeders;

use App\Models\WilayahLinmas;
use Illuminate\Database\Seeder;

class WilayahLinmasCoordinateSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const VILLAGE_ALIASES = [
        'pamulihan|haurgombong' => 'pamulihan|haurngombong',
        'sumedangselatan|pasanggrahan' => 'sumedangselatan|pasanggrahanbaru',
    ];

    public function run(): void
    {
        $catalog = require __DIR__.'/sumedang-wilayah-coordinate-catalog.php';
        $filled = 0;
        $fallback = 0;
        $alreadyComplete = 0;
        $partial = [];
        $unmatched = [];

        $wilayahList = WilayahLinmas::query()
            ->with('kecamatan:id,nama')
            ->orderBy('id')
            ->get();

        foreach ($wilayahList as $wilayah) {
            if ($wilayah->latitude !== null && $wilayah->longitude !== null) {
                $alreadyComplete++;

                continue;
            }

            if ($wilayah->latitude !== null || $wilayah->longitude !== null) {
                $partial[] = $wilayah->kecamatan->nama.' - '.$wilayah->nama;

                continue;
            }

            $kecamatanKey = $this->normalize($wilayah->kecamatan->nama);
            $wilayahKey = $this->normalize($wilayah->nama);
            $coordinateKey = $kecamatanKey.'|'.$wilayahKey;
            $coordinateKey = self::VILLAGE_ALIASES[$coordinateKey] ?? $coordinateKey;
            $coordinates = $catalog['villages'][$coordinateKey] ?? null;

            if ($coordinates === null) {
                $kecamatanCenter = $catalog['kecamatan_centers'][$kecamatanKey] ?? null;

                if ($kecamatanCenter === null) {
                    $unmatched[] = $wilayah->kecamatan->nama.' - '.$wilayah->nama;

                    continue;
                }

                $coordinates = $this->offsetFromKecamatanCenter($coordinateKey, $kecamatanCenter);
                $fallback++;
            }

            $wilayah->update($coordinates);
            $filled++;
        }

        if ($this->command === null) {
            return;
        }

        $this->command->info("Koordinat wilayah terisi: {$filled}.");
        $this->command->info("Pasangan koordinat yang sudah lengkap dan dipertahankan: {$alreadyComplete}.");

        if ($fallback > 0) {
            $this->command->warn("Koordinat perkiraan berbasis pusat kecamatan digunakan: {$fallback}.");
        }

        foreach ($partial as $namaWilayah) {
            $this->command->warn("Koordinat parsial dipertahankan; lengkapi manual: {$namaWilayah}.");
        }

        foreach ($unmatched as $namaWilayah) {
            $this->command->warn("Koordinat tidak ditemukan; wilayah dilewati: {$namaWilayah}.");
        }
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($value)) ?? '';
    }

    /**
     * @param  array{latitude: float, longitude: float}  $center
     * @return array{latitude: float, longitude: float}
     */
    private function offsetFromKecamatanCenter(string $key, array $center): array
    {
        $seed = (int) hexdec(substr(hash('sha256', $key), 0, 8));
        $angle = deg2rad($seed % 360);
        $radiusMeters = 100 + (intdiv($seed, 360) % 151);
        $latitudeScale = 111_320;
        $longitudeScale = $latitudeScale * max(abs(cos(deg2rad($center['latitude']))), 0.000001);

        return [
            'latitude' => round($center['latitude'] + (cos($angle) * $radiusMeters / $latitudeScale), 7),
            'longitude' => round($center['longitude'] + (sin($angle) * $radiusMeters / $longitudeScale), 7),
        ];
    }
}
