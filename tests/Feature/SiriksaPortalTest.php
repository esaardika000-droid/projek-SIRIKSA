<?php

namespace Tests\Feature;

use App\Models\FormSubmissionToken;
use App\Models\Kecamatan;
use App\Models\Laporan;
use App\Models\Layanan;
use App\Models\User;
use App\Models\WilayahLinmas;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WilayahLinmasSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiriksaPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_admin_and_login_views_display_the_satpol_pp_logo_and_favicon(): void
    {
        $user = User::factory()->create();

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('images/logo.png')
            ->assertSee('rel="icon" type="image/png"', false)
            ->assertSee('data-page-progress-fill', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('localStorage.setItem(storageKey, nextTheme)', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('images/logo.png')
            ->assertSee('SIRIKSA')
            ->assertSee('Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat');

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('images/logo.png')
            ->assertSee('rel="icon" type="image/png"', false)
            ->assertSee('data-page-progress-fill', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('Aktifkan tema gelap', false);
    }

    public function test_siriksa_pwa_metadata_and_install_prompt_are_available(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('<title>Portal Publik | SIRIKSA</title>', false)
            ->assertSee('manifest.json')
            ->assertSee('beforeinstallprompt')
            ->assertSee('Pasang SIRIKSA');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('manifest.json')
            ->assertSee('Pasang SIRIKSA');

        $manifest = json_decode(
            file_get_contents(public_path('manifest.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $this->assertSame(
            'SIRIKSA — Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat',
            $manifest['name'],
        );
        $this->assertSame('SIRIKSA', $manifest['short_name']);
        $this->assertCount(2, $manifest['icons']);

        foreach ($manifest['icons'] as $icon) {
            $iconPath = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($iconPath);
            $dimensions = getimagesize($iconPath);
            $this->assertIsArray($dimensions);
            $this->assertSame($icon['sizes'], $dimensions[0].'x'.$dimensions[1]);
        }

        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
    }

    public function test_admin_email_migration_preserves_password_and_role(): void
    {
        $passwordHash = Hash::make('custom-admin-password');
        User::factory()->create([
            'email' => 'admin@watas-pp.test',
            'name' => 'Administrator WATAS-PP',
            'password' => $passwordHash,
            'role' => User::ROLE_ADMIN,
        ]);

        $this->demoAdminEmailMigration()->up();

        $renamedAdmin = User::query()->where('email', 'admin@siriksa.test')->firstOrFail();
        $this->assertSame($passwordHash, $renamedAdmin->password);
        $this->assertSame(User::ROLE_ADMIN, $renamedAdmin->role);
        $this->assertSame('Administrator SIRIKSA', $renamedAdmin->name);
        $this->assertDatabaseMissing('users', ['email' => 'admin@watas-pp.test']);
    }

    public function test_admin_email_migration_rejects_duplicate_demo_accounts(): void
    {
        User::factory()->create([
            'email' => 'admin@watas-pp.test',
            'role' => User::ROLE_ADMIN,
        ]);
        User::factory()->create([
            'email' => 'admin@siriksa.test',
            'role' => User::ROLE_ADMIN,
        ]);

        try {
            $this->demoAdminEmailMigration()->up();
            $this->fail('The migration should reject duplicate demo-admin accounts.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'Both demo-admin email addresses exist; resolve the duplicate before migrating.',
                $exception->getMessage(),
            );
        }

        $this->assertDatabaseHas('users', ['email' => 'admin@watas-pp.test']);
        $this->assertDatabaseHas('users', ['email' => 'admin@siriksa.test']);
    }

    public function test_reseeding_updates_siriksa_admin_name_without_resetting_password(): void
    {
        $passwordHash = Hash::make('existing-admin-password');
        $admin = User::factory()->create([
            'email' => 'admin@siriksa.test',
            'name' => 'Admin Sebelumnya',
            'password' => $passwordHash,
            'role' => User::ROLE_ADMIN,
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($passwordHash, $admin->fresh()->password);
        $this->assertSame('Administrator SIRIKSA', $admin->fresh()->name);
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
    }

    public function test_public_catalog_and_service_standards_are_visible(): void
    {
        $layanan = $this->createLayanan();

        $this->get(route('public.portal'))
            ->assertOk()
            ->assertSee($layanan->nama_layanan)
            ->assertSee('Total Layanan')
            ->assertSee('data-interaction-entry', false);

        $this->get(route('public.services.show', $layanan))
            ->assertOk()
            ->assertSee('Persyaratan')
            ->assertSee('Prosedur pelayanan')
            ->assertSee($layanan->dasar_hukum);

        $this->get(route('public.reports.create', ['layanan' => $layanan->id]))
            ->assertOk()
            ->assertSee('Formulir layanan dan laporan');
    }

    public function test_public_portal_catalog_uses_service_specific_icons_and_accent_colors(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customService = $this->createLayanan();
        $customService->update(['nama_layanan' => 'Layanan Kustom']);

        $response = $this->get(route('public.portal'))->assertOk();
        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);
        try {
            $documentLoaded = $document->loadHTML($response->getContent(), LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }
        $this->assertTrue($documentLoaded);
        $xpath = new \DOMXPath($document);
        $cards = $xpath->query('//article[@data-interaction-entry]');
        $expectedStyles = [
            'Pengaduan Gangguan Trantibum (Ketertiban Umum & Ketenteraman Masyarakat)' => [
                'trantibum',
                'bg-rose-50',
                'text-rose-700',
                'border-t-rose-500',
                'hover:border-rose-300',
                'text-rose-700 hover:text-rose-800',
            ],
            'Laporan Pelanggaran Perda & Perkada' => [
                'perda',
                'bg-sky-50',
                'text-sky-700',
                'border-t-sky-500',
                'hover:border-sky-300',
                'text-sky-700 hover:text-sky-800',
            ],
            'Laporan Keamanan Lingkungan & Ronda (Satlinmas)' => [
                'satlinmas',
                'bg-emerald-50',
                'text-emerald-700',
                'border-t-emerald-500',
                'hover:border-emerald-300',
                'text-emerald-700 hover:text-emerald-800',
            ],
            'Permohonan Pengamanan Kegiatan Masyarakat' => [
                'pengamanan',
                'bg-amber-50',
                'text-amber-700',
                'border-t-amber-500',
                'hover:border-amber-300',
                'text-amber-700 hover:text-amber-800',
            ],
            'Permohonan Informasi & Konsultasi Regulasi Daerah (PPID)' => [
                'ppid',
                'bg-indigo-50',
                'text-indigo-700',
                'border-t-indigo-500',
                'hover:border-indigo-300',
                'text-indigo-700 hover:text-indigo-800',
            ],
            'Layanan Kustom' => [
                'default',
                'bg-slate-100',
                'text-slate-700',
                'border-t-slate-400',
                'hover:border-slate-300',
                'text-blue-900 hover:text-blue-800',
            ],
        ];

        $this->assertSame(count($expectedStyles), $cards->length);

        $serviceIconNames = [];
        $serviceIconShapes = [];

        foreach ($cards as $card) {
            $heading = $xpath->query('./h3', $card)->item(0);
            $this->assertNotNull($heading);
            $serviceName = trim($heading->textContent);
            $this->assertArrayHasKey($serviceName, $expectedStyles);

            [$iconName, $iconBackground, $iconColor, $accentBorder, $hoverBorder, $linkColor] = $expectedStyles[$serviceName];
            $icon = $xpath->query('.//svg[@data-service-icon]', $card)->item(0);
            $this->assertNotNull($icon);
            $this->assertSame($iconName, $icon->getAttribute('data-service-icon'));
            $iconPath = $icon->getElementsByTagName('path')->item(0);
            $this->assertNotNull($iconPath);
            $this->assertNotSame('', $iconPath->getAttribute('d'));
            $serviceIconNames[$serviceName] = $icon->getAttribute('data-service-icon');
            $serviceIconShapes[$serviceName] = $iconPath->getAttribute('d');
            $this->assertStringContainsString($iconBackground, $icon->parentNode->getAttribute('class'));
            $this->assertStringContainsString($iconColor, $icon->parentNode->getAttribute('class'));
            $this->assertStringContainsString($accentBorder, $card->getAttribute('class'));
            $this->assertStringContainsString($hoverBorder, $card->getAttribute('class'));

            $link = $xpath->query('.//a', $card)->item(0);
            $this->assertNotNull($link);
            $this->assertStringContainsString('Lihat standar pelayanan', $link->textContent);
            $this->assertStringContainsString($linkColor, $link->getAttribute('class'));
        }

        $fiveServiceIcons = array_intersect_key(
            $serviceIconNames,
            array_flip(array_slice(array_keys($expectedStyles), 0, 5)),
        );
        $this->assertCount(5, array_unique($fiveServiceIcons));
        $fiveServiceShapes = array_intersect_key(
            $serviceIconShapes,
            array_flip(array_slice(array_keys($expectedStyles), 0, 5)),
        );
        $this->assertCount(5, array_unique($fiveServiceShapes));

        $response
            ->assertSee('GRATIS (Rp 0)')
            ->assertSee('Maksimal')
            ->assertSee('md:grid-cols-2 lg:grid-cols-3', false);
    }

    public function test_submission_form_renders_location_selects_and_each_service_specific_field_group(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('public.reports.create'))
            ->assertOk()
            ->assertSee('Kecamatan')
            ->assertSee('Desa/Kelurahan')
            ->assertSee('Alamat lengkap / Dusun / RT-RW / Patokan lokasi')
            ->assertSee('Judul laporan')
            ->assertSee('data-service-fields="trantibum"', false)
            ->assertSee('data-service-fields="perda"', false)
            ->assertSee('data-service-fields="satlinmas"', false)
            ->assertSee('data-service-fields="pengamanan"', false)
            ->assertSee('data-service-fields="ppid"', false)
            ->assertSee('Permintaan Patroli/Pemantauan Linmas')
            ->assertSee('Tanggal &amp; jam acara', false)
            ->assertSee('Topik permohonan')
            ->assertSee('data-form-type="ppid"', false);
    }

    public function test_public_forms_render_accessible_narrative_counters_and_reduced_motion_support(): void
    {
        $this->get(route('public.reports.create'))
            ->assertOk()
            ->assertSee('prefers-reduced-motion: reduce', false)
            ->assertSee('data-character-counter="uraian-laporan-character-count"', false)
            ->assertSee('aria-describedby="uraian-laporan-counter"', false);

        $this->get(route('public.keamanan.create'))
            ->assertOk()
            ->assertSee('data-character-counter="uraian-kejadian-character-count"', false)
            ->assertSee('aria-describedby="uraian-kejadian-counter"', false);
    }

    public function test_public_submission_persists_valid_details_for_all_five_service_types(): void
    {
        $this->seed(DatabaseSeeder::class);

        $submissionCases = [
            [
                'service' => 'Pengaduan Gangguan Trantibum (Ketertiban Umum & Ketenteraman Masyarakat)',
                'details' => [
                    'kategori_gangguan' => 'PKL/Trotoar',
                    'waktu_kejadian' => '2026-11-23T16:30',
                ],
            ],
            [
                'service' => 'Laporan Pelanggaran Perda & Perkada',
                'details' => [
                    'jenis_pelanggaran' => 'Bangunan Liar',
                    'nama_objek' => 'Bangunan di tepi jalan',
                    'waktu_kejadian' => '2026-11-23T16:30',
                ],
            ],
            [
                'service' => 'Laporan Keamanan Lingkungan & Ronda (Satlinmas)',
                'details' => [
                    'kategori_keamanan' => 'Kecolongan/Kehilangan',
                    'waktu_kejadian' => '2026-11-23T16:30',
                ],
            ],
            [
                'service' => 'Permohonan Pengamanan Kegiatan Masyarakat',
                'details' => [
                    'jenis_kegiatan' => 'Hajatan/Pernikahan',
                    'tanggal_jam_acara' => '2026-11-23T16:30',
                    'tanggal_jam_selesai' => '2026-11-23T19:00',
                    'perkiraan_peserta' => '125',
                ],
            ],
            [
                'service' => 'Permohonan Informasi & Konsultasi Regulasi Daerah (PPID)',
                'details' => [
                    'topik_permohonan' => 'Konsultasi Perda/Perkada',
                ],
            ],
        ];
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatan->id)
            ->where('nama', 'Bojongloa')
            ->firstOrFail();

        foreach ($submissionCases as $index => $case) {
            $layanan = Layanan::query()->where('nama_layanan', $case['service'])->firstOrFail();
            $namaPelapor = 'Pelapor Layanan '.$index;
            $token = $this->get(route('public.reports.create'))->viewData('formToken');

            $response = $this->post(route('public.reports.store'), [
                'form_token' => $token,
                'layanan_id' => $layanan->id,
                'nama_pelapor' => $namaPelapor,
                'kontak_pelapor' => 'pelapor'.$index.'@example.test',
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayah->id,
                'alamat_lokasi' => 'Dusun Tengah, RT 02/RW 03, dekat balai desa.',
                'judul_laporan' => 'Permohonan layanan '.$index,
                'uraian_laporan' => 'Uraian permohonan layanan yang cukup panjang untuk proses verifikasi.',
                'detail_tambahan' => $case['details'],
            ]);

            $laporan = Laporan::query()->where('nama_pelapor', $namaPelapor)->firstOrFail();
            $response->assertRedirect(route('public.receipt', $laporan->nomor_tiket));
            $this->assertSame($case['details'], $laporan->detail_tambahan);
            $this->assertSame($wilayah->id, $laporan->wilayah_linmas_id);
            $this->assertSame('Permohonan layanan '.$index, $laporan->judul_laporan);
        }
    }

    public function test_submission_rejects_a_mismatched_district_and_invalid_service_category(): void
    {
        $this->seed(DatabaseSeeder::class);

        $buahdua = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $cibugel = Kecamatan::query()->where('nama', 'Cibugel')->firstOrFail();
        $wilayahCibugel = WilayahLinmas::query()
            ->where('kecamatan_id', $cibugel->id)
            ->firstOrFail();
        $layanan = Layanan::query()
            ->where('nama_layanan', 'Pengaduan Gangguan Trantibum (Ketertiban Umum & Ketenteraman Masyarakat)')
            ->firstOrFail();
        $payload = [
            'form_token' => $this->get(route('public.reports.create'))->viewData('formToken'),
            'layanan_id' => $layanan->id,
            'nama_pelapor' => 'Pelapor Uji Validasi',
            'kontak_pelapor' => 'pelapor-validasi@example.test',
            'kecamatan_id' => $buahdua->id,
            'wilayah_linmas_id' => $wilayahCibugel->id,
            'alamat_lokasi' => 'Dusun Tengah, RT 02/RW 03.',
            'judul_laporan' => 'Gangguan ketertiban',
            'uraian_laporan' => 'Laporan gangguan ketertiban untuk pengujian validasi formulir.',
            'detail_tambahan' => [
                'kategori_gangguan' => 'PKL/Trotoar',
                'waktu_kejadian' => '2026-11-23T16:30',
            ],
        ];

        $this->from(route('public.reports.create'))
            ->post(route('public.reports.store'), $payload)
            ->assertSessionHasErrors('wilayah_linmas_id');

        $payload['wilayah_linmas_id'] = WilayahLinmas::query()
            ->where('kecamatan_id', $buahdua->id)
            ->firstOrFail()
            ->id;
        $payload['detail_tambahan']['kategori_gangguan'] = 'Kategori yang tidak tersedia';

        $this->from(route('public.reports.create'))
            ->post(route('public.reports.store'), $payload)
            ->assertSessionHasErrors('detail_tambahan.kategori_gangguan');

        $this->assertDatabaseCount('laporans', 2);
    }

    public function test_security_request_requires_an_end_time_after_the_event_start(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()->where('kecamatan_id', $kecamatan->id)->firstOrFail();
        $layanan = Layanan::query()
            ->where('nama_layanan', 'Permohonan Pengamanan Kegiatan Masyarakat')
            ->firstOrFail();
        $payload = [
            'layanan_id' => $layanan->id,
            'nama_pelapor' => 'Pelapor Acara',
            'kontak_pelapor' => 'pelapor-acara@example.test',
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'alamat_lokasi' => 'Lapangan desa dan jalan di sekitarnya.',
            'judul_laporan' => 'Permohonan pengamanan acara',
            'uraian_laporan' => 'Permohonan pengamanan kegiatan masyarakat untuk pengujian.',
            'detail_tambahan' => [
                'jenis_kegiatan' => 'Kegiatan Keagamaan',
                'tanggal_jam_acara' => '2026-11-23T16:30',
                'tanggal_jam_selesai' => '2026-11-23T16:00',
                'perkiraan_peserta' => 100,
            ],
        ];

        $this->from(route('public.reports.create'))
            ->post(route('public.reports.store'), $payload)
            ->assertSessionHasErrors('detail_tambahan.tanggal_jam_selesai');

        $payload['detail_tambahan']['tanggal_jam_selesai'] = '2026-11-23T18:30';
        $payload['form_token'] = $this->get(route('public.reports.create'))->viewData('formToken');

        $this->post(route('public.reports.store'), $payload)->assertRedirect();
        $this->assertDatabaseCount('laporans', 3);
    }

    public function test_seeded_satpol_services_are_the_only_public_choices_and_keep_legacy_history(): void
    {
        $legacyNames = [
            'Pengaduan Pelayanan Publik',
            'Permohonan Informasi Publik',
            'Permohonan Konsultasi Administrasi',
        ];
        $legacyServices = collect($legacyNames)->map(fn (string $name): Layanan => Layanan::query()->create([
            'nama_layanan' => $name,
            'deskripsi' => 'Layanan lama untuk pengujian arsip.',
            'persyaratan' => 'Identitas dan informasi pendukung.',
            'waktu_proses' => 'Sesuai ketentuan.',
            'biaya_layanan' => 'GRATIS (Rp 0)',
            'dasar_hukum' => 'Peraturan yang berlaku.',
            'prosedur' => "Verifikasi laporan.\nTindak lanjut.",
            'is_active' => true,
        ]));

        $historicalReport = Laporan::query()->create([
            'nomor_tiket' => 'WPP-20261120-LEG1',
            'layanan_id' => $legacyServices->first()->id,
            'nama_pelapor' => 'Pelapor Lama',
            'kontak_pelapor' => 'pelapor@example.test',
            'uraian_laporan' => 'Riwayat laporan pada layanan generik yang lama.',
            'status' => 'menunggu',
        ]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $serviceNames = [
            'Pengaduan Gangguan Trantibum (Ketertiban Umum & Ketenteraman Masyarakat)',
            'Laporan Pelanggaran Perda & Perkada',
            'Laporan Keamanan Lingkungan & Ronda (Satlinmas)',
            'Permohonan Pengamanan Kegiatan Masyarakat',
            'Permohonan Informasi & Konsultasi Regulasi Daerah (PPID)',
        ];
        $activeServices = Layanan::query()->where('is_active', true)->get();

        $this->assertCount(5, $activeServices);
        $this->assertEqualsCanonicalizing($serviceNames, $activeServices->pluck('nama_layanan')->all());

        foreach ($activeServices as $service) {
            $this->assertSame('GRATIS (Rp 0)', $service->biaya_layanan);
            $this->assertNotEmpty($service->deskripsi);
            $this->assertNotEmpty($service->persyaratan);
            $this->assertNotEmpty($service->waktu_proses);
            $this->assertNotEmpty($service->dasar_hukum);
            $this->assertLessThanOrEqual(255, mb_strlen($service->dasar_hukum));
            $this->assertNotEmpty($service->prosedur);
        }

        foreach ($legacyNames as $legacyName) {
            $this->assertFalse(Layanan::query()->where('nama_layanan', $legacyName)->firstOrFail()->is_active);
        }

        $this->assertSame($legacyServices->first()->id, $historicalReport->fresh()->layanan_id);

        $trantibumTicket = Laporan::query()
            ->with('layanan')
            ->where('nomor_tiket', 'WPP-20261123-0001')
            ->firstOrFail();
        $ppidTicket = Laporan::query()
            ->with('layanan')
            ->where('nomor_tiket', 'WPP-20261123-0002')
            ->firstOrFail();
        $this->assertSame($serviceNames[0], $trantibumTicket->layanan->nama_layanan);
        $this->assertSame($serviceNames[4], $ppidTicket->layanan->nama_layanan);

        $homeResponse = $this->get(route('public.portal'))->assertOk();
        $submissionResponse = $this->get(route('public.reports.create'))->assertOk();
        $homeResponse->assertSee('GRATIS (Rp 0)');
        $submissionResponse->assertSee('GRATIS (Rp 0)');

        foreach ($serviceNames as $serviceName) {
            $homeResponse->assertSee($serviceName);
            $submissionResponse->assertSee($serviceName);
        }

        foreach ($legacyNames as $legacyName) {
            $homeResponse->assertDontSee($legacyName);
            $submissionResponse->assertDontSee($legacyName);
        }
    }

    public function test_public_portal_shows_guest_status_and_keeps_public_services_open(): void
    {
        $layanan = $this->createLayanan();

        $this->get(route('public.portal'))
            ->assertOk()
            ->assertSee('Layanan publik terbuka untuk semua')
            ->assertSee('Masuk Warga')
            ->assertSee(route('public.login'))
            ->assertSee($layanan->nama_layanan);

        $this->get(route('public.keamanan.index'))->assertOk();
        $this->get(route('public.reports.create'))->assertOk();
        $this->get(route('public.tracking'))->assertOk();
    }

    public function test_authenticated_public_portal_displays_account_details_without_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Petugas Uji',
            'email' => 'petugas@example.test',
            'password' => 'private-test-password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($user)
            ->get(route('public.portal'))
            ->assertOk()
            ->assertSee('Informasi Akun')
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee('Admin')
            ->assertSee('Keluar')
            ->assertSee('aria-label="Dashboard Admin"', false)
            ->assertSee(route('admin.dashboard'))
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('private-test-password')
            ->assertDontSee($user->password);
    }

    public function test_public_landing_page_groups_features_and_keeps_admin_login_separate(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Layanan Masyarakat')
            ->assertSee('Pendaftaran & Kegiatan Linmas')
            ->assertSee('Transparansi Publik')
            ->assertSee(route('public.portal'))
            ->assertSee(route('public.reports.create'))
            ->assertSee(route('public.tracking'))
            ->assertSee(route('public.keamanan.create'))
            ->assertSee(route('public.keamanan.index'))
            ->assertSee(route('public.keamanan.index').'#absensi-qr-linmas')
            ->assertSee(route('public.linmas-transparency.index').'#jadwal-publik-heading')
            ->assertSee(route('public.linmas-transparency.index').'#absensi-qr-heading')
            ->assertSee(route('public.linmas-transparency.index').'#evaluasi-publik-heading')
            ->assertSee('Login Petugas')
            ->assertSee('Login Admin')
            ->assertSee(route('petugas.login'))
            ->assertDontSee('Login Admin/Petugas')
            ->assertDontSee(route('admin.wilayah-linmas.index'))
            ->assertDontSee('Buat Token Terpadu');

        $this->get(route('public.portal'))
            ->assertOk()
            ->assertSee('Pilih layanan yang Anda butuhkan');
    }

    public function test_public_can_submit_and_track_a_report(): void
    {
        Storage::fake('local');
        $this->seed(WilayahLinmasSeeder::class);
        $layanan = $this->createLayanan();
        $layanan->update(['standar_waktu_menit' => 60]);
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatan->id)
            ->where('nama', 'Bojongloa')
            ->firstOrFail();

        $token = $this->get(route('public.reports.create'))->viewData('formToken');
        $response = $this->post(route('public.reports.store'), [
            'form_token' => $token,
            'layanan_id' => $layanan->id,
            'nama_pelapor' => 'Dewi Anggraini',
            'kontak_pelapor' => 'dewi@example.test',
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'alamat_lokasi' => 'Dusun Tengah, RT 02/RW 03, dekat balai desa.',
            'judul_laporan' => 'Permohonan informasi jadwal pelayanan',
            'uraian_laporan' => 'Permohonan informasi mengenai jadwal pelayanan terbaru.',
            'detail_tambahan' => [
                'topik_permohonan' => 'Permintaan Informasi Publik',
            ],
            'file_persyaratan' => UploadedFile::fake()->create('persyaratan.pdf', 100, 'application/pdf'),
        ]);

        $laporan = Laporan::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^WPP-\d{8}-[A-Z0-9]{4}$/', $laporan->nomor_tiket);
        $this->assertEquals(
            $laporan->created_at->copy()->addMinutes(60),
            $laporan->deadline_at,
        );
        $response->assertRedirect(route('public.receipt', $laporan->nomor_tiket));
        Storage::disk('local')->assertExists($laporan->file_persyaratan);

        $this->get(route('public.tracking', ['nomor_tiket' => strtolower($laporan->nomor_tiket)]))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee($laporan->nomor_tiket)
            ->assertSee('Bojongloa')
            ->assertSee('Buahdua')
            ->assertSee('Dusun Tengah, RT 02/RW 03, dekat balai desa.')
            ->assertSee('Permintaan Informasi Publik');

        $this->get(route('public.receipt', $laporan->nomor_tiket))
            ->assertOk()
            ->assertSee('Bojongloa')
            ->assertSee('Permintaan Informasi Publik');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Dusun Tengah, RT 02/RW 03, dekat balai desa.')
            ->assertSee('Permintaan Informasi Publik');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Wilayah')
            ->assertSee('Bojongloa');
    }

    public function test_only_completed_reports_can_receive_a_survey_and_download_result(): void
    {
        Storage::fake('local');
        $laporan = $this->createLaporan('selesai');
        $laporan->update(['nomor_tiket' => strtoupper($laporan->nomor_tiket)]);
        $laporan->file_hasil = UploadedFile::fake()->create('hasil.pdf', 100, 'application/pdf')->store('laporan/hasil', 'local');
        $laporan->save();

        $trackingResponse = $this->get(route('public.tracking', ['nomor_tiket' => $laporan->nomor_tiket]));
        $trackingResponse->assertOk();
        $this->assertSame('selesai', $trackingResponse->viewData('laporan')->status);
        $this->assertNull($trackingResponse->viewData('laporan')->ulasan);
        $surveyToken = $trackingResponse->viewData('formToken');
        $this->assertIsString($surveyToken);
        $storedSurveyToken = FormSubmissionToken::query()
            ->whereKey(hash('sha256', $surveyToken))
            ->firstOrFail();
        $this->assertSame('public.survey.submit:'.$laporan->id, $storedSurveyToken->purpose);
        $this->assertNull($storedSurveyToken->user_id);
        $this->assertFalse($storedSurveyToken->expires_at->isPast());
        $this->post(route('public.survey.store', $laporan->nomor_tiket), [
            'form_token' => $surveyToken,
            'rating' => 5,
            'komentar' => 'Pelayanan sangat baik.',
        ])->assertRedirect(route('public.tracking', ['nomor_tiket' => $laporan->nomor_tiket]))
            ->assertSessionHasNoErrors();

        $this->assertSame(5, $laporan->fresh()->ulasan->rating);
        $this->post(route('public.survey.store', $laporan->nomor_tiket), [
            'form_token' => $surveyToken,
            'rating' => 4,
        ])->assertSessionHasErrors('form_token');
        $this->get(route('public.result.download', $laporan->nomor_tiket))->assertOk();

        $menunggu = $this->createLaporan('menunggu');
        $this->post(route('public.survey.store', $menunggu->nomor_tiket), ['rating' => 4])
            ->assertForbidden();
    }

    public function test_staff_can_sign_in_and_review_reports(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $laporan = Laporan::query()->firstOrFail();
        $this->assertDatabaseHas('users', [
            'email' => 'admin@siriksa.test',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@siriksa.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.laporan.show', $laporan))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket);

        $this->put(route('admin.laporan.update', $laporan), [
            'status' => 'diproses',
            'catatan_petugas' => 'Sedang ditindaklanjuti.',
        ])->assertRedirect(route('admin.laporan.show', $laporan));

        $this->assertSame('diproses', $laporan->fresh()->status);

        $this->put(route('admin.laporan.update', $laporan), [
            'status' => 'selesai',
            'catatan_petugas' => 'Laporan selesai ditindaklanjuti.',
            'file_hasil' => UploadedFile::fake()->create('hasil.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.laporan.show', $laporan));

        $this->assertSame('selesai', $laporan->fresh()->status);
        $this->get(route('public.result.download', $laporan->nomor_tiket))->assertOk();
    }

    public function test_invalid_staff_credentials_return_a_login_error(): void
    {
        $this->followingRedirects()
            ->from(route('login'))
            ->post(route('admin.login.submit'), [
                'email' => 'admin@siriksa.test',
                'password' => 'incorrect-password',
            ])
            ->assertOk()
            ->assertSee('Email atau kata sandi tidak sesuai.');

        $this->assertGuest();
    }

    public function test_authenticated_staff_can_logout_with_post(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($user)
            ->post(route('admin.logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_staff_management_and_print_pages_render(): void
    {
        $user = User::factory()->create();
        $laporan = $this->createLaporan();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Selamat bertugas');

        $this->get(route('admin.layanan.index'))->assertOk()->assertSee('Standar pelayanan');
        $this->get(route('admin.layanan.create'))->assertOk()->assertSee('Tambah standar layanan');
        $this->get(route('admin.layanan.edit', $laporan->layanan))->assertOk()->assertSee('Ubah standar layanan');
        $this->get(route('admin.laporan.index'))->assertOk()->assertSee($laporan->nomor_tiket);
        $this->get(route('admin.laporan.reports'))->assertOk()->assertSee('Rekapitulasi Laporan Pelayanan');
        $this->get(route('admin.laporan.reports', ['dari' => '2026-01-01', 'sampai' => '2026-12-31']))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket);
    }

    private function demoAdminEmailMigration(): Migration
    {
        $migrationPaths = glob(database_path('migrations/*_rename_demo_admin_email_for_siriksa.php'));
        $this->assertIsArray($migrationPaths);
        $this->assertCount(1, $migrationPaths);

        return require $migrationPaths[0];
    }

    private function createLayanan(): Layanan
    {
        return Layanan::query()->create([
            'nama_layanan' => 'Permohonan Informasi & Konsultasi Regulasi Daerah (PPID)',
            'deskripsi' => 'Permohonan informasi publik.',
            'persyaratan' => "Nama pemohon\nKontak aktif",
            'waktu_proses' => 'Maksimal 3 Hari Kerja',
            'biaya_layanan' => 'GRATIS (Rp 0)',
            'dasar_hukum' => 'Undang-Undang Nomor 14 Tahun 2008',
            'prosedur' => "Kirim permohonan\nTunggu verifikasi",
            'is_active' => true,
        ]);
    }

    private function createLaporan(string $status = 'menunggu'): Laporan
    {
        $layanan = $this->createLayanan();

        return Laporan::query()->create([
            'nomor_tiket' => 'WPP-20261123-'.fake()->unique()->bothify('????'),
            'layanan_id' => $layanan->id,
            'nama_pelapor' => 'Budi Santoso',
            'kontak_pelapor' => 'budi@example.test',
            'uraian_laporan' => 'Mohon tindak lanjut informasi pelayanan.',
            'status' => $status,
        ]);
    }
}
