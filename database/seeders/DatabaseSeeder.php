<?php

namespace Database\Seeders;

use App\Models\Laporan;
use App\Models\Layanan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(WilayahLinmasSeeder::class);

        $admin = User::query()->firstOrNew(['email' => 'admin@siriksa.test']);
        if (! $admin->exists) {
            $admin->password = Hash::make('password');
            $admin->role = User::ROLE_ADMIN;
        }
        $admin->name = 'Administrator SIRIKSA';
        $admin->save();

        $layananData = [
            [
                'nama_layanan' => 'Pengaduan Gangguan Trantibum (Ketertiban Umum & Ketenteraman Masyarakat)',
                'deskripsi' => 'Laporkan gangguan ketertiban umum dan ketenteraman masyarakat, termasuk PKL yang melanggar aturan, kebisingan atau keributan, reklame tanpa izin, dan penyakit masyarakat.',
                'persyaratan' => "Nama dan kontak pelapor yang dapat dihubungi\nJenis gangguan, waktu kejadian, dan alamat/lokasi yang jelas\nKronologi singkat serta pihak atau objek yang terkait bila diketahui\nFoto/video pendukung jika tersedia dan aman untuk diperoleh",
                'waktu_proses' => 'Verifikasi awal maksimal 1 hari kerja; tindak lanjut menyesuaikan urgensi dan kewenangan.',
                'biaya_layanan' => 'GRATIS (Rp 0)',
                'dasar_hukum' => 'UU No. 23 Tahun 2014 tentang Pemerintahan Daerah; PP No. 16 Tahun 2018 tentang Satuan Polisi Pamong Praja; Perda/Perkada Kabupaten Sumedang terkait.',
                'prosedur' => "Pelapor mengisi lokasi, waktu, jenis gangguan, kronologi, dan kontak yang dapat dihubungi.\nPetugas memeriksa kelengkapan serta kewenangan dan melakukan verifikasi awal maksimal 1 hari kerja.\nPetugas menentukan tingkat urgensi, lalu mengoordinasikan pemeriksaan atau penanganan lapangan dengan unit terkait.\nStatus dan tindak lanjut disampaikan melalui nomor tiket; penyelesaian mengikuti kondisi lapangan dan ketentuan yang berlaku.",
                'is_active' => true,
            ],
            [
                'nama_layanan' => 'Laporan Pelanggaran Perda & Perkada',
                'deskripsi' => 'Laporkan dugaan pelanggaran Peraturan Daerah atau Peraturan Kepala Daerah, seperti bangunan yang diduga melanggar ketentuan atau pelanggaran ketertiban kegiatan usaha.',
                'persyaratan' => "Nama dan kontak pelapor (identitas dapat dirahasiakan sesuai ketentuan yang berlaku)\nLokasi atau alamat objek yang dilaporkan\nWaktu dan uraian dugaan pelanggaran secara faktual\nDokumen/foto pendukung atau rujukan Perda/Perkada jika diketahui",
                'waktu_proses' => 'Verifikasi awal maksimal 2 hari kerja setelah informasi dinyatakan cukup; tindak lanjut sesuai proses pemeriksaan.',
                'biaya_layanan' => 'GRATIS (Rp 0)',
                'dasar_hukum' => 'UU No. 23 Tahun 2014; PP No. 16 Tahun 2018 tentang Satpol PP; Perda/Perkada Kabupaten Sumedang yang menjadi objek laporan.',
                'prosedur' => "Pelapor menyampaikan lokasi, waktu, uraian faktual, dan bukti pendukung bila tersedia.\nPetugas memeriksa kelengkapan serta memastikan dugaan pelanggaran termasuk kewenangan Satpol PP; verifikasi awal dilakukan maksimal 2 hari kerja setelah informasi cukup.\nPetugas mengoordinasikan klarifikasi atau pemeriksaan lapangan dengan perangkat daerah terkait.\nTindak lanjut dilakukan berdasarkan hasil pemeriksaan dan ketentuan Perda/Perkada; perkembangan dicatat pada nomor tiket.",
                'is_active' => true,
            ],
            [
                'nama_layanan' => 'Laporan Keamanan Lingkungan & Ronda (Satlinmas)',
                'deskripsi' => 'Sampaikan laporan kecolongan/kehilangan, gangguan keamanan lingkungan, kerawanan wilayah desa/kelurahan, atau kebutuhan koordinasi dengan Satlinmas setempat.',
                'persyaratan' => "Nama dan kontak pelapor yang dapat dihubungi\nDesa/kelurahan, lokasi rinci, serta waktu kejadian atau kerawanan\nJenis kejadian dan kronologi singkat\nBukti pendukung jika tersedia; jangan mengambil risiko untuk mendapatkannya",
                'waktu_proses' => 'Verifikasi dan koordinasi awal maksimal 1 hari kerja; penanganan menyesuaikan tingkat urgensi.',
                'biaya_layanan' => 'GRATIS (Rp 0)',
                'dasar_hukum' => 'PP No. 16 Tahun 2018 tentang Satpol PP; Permendagri No. 26 Tahun 2020 tentang Penyelenggaraan Ketertiban Umum dan Ketenteraman Masyarakat serta Pelindungan Masyarakat; ketentuan Linmas desa/kelurahan setempat.',
                'prosedur' => "Pelapor menyampaikan desa/kelurahan, lokasi, waktu, jenis kejadian, dan kontak yang dapat dihubungi.\nPetugas memverifikasi laporan dan meneruskannya kepada Satlinmas atau pemerintah desa/kelurahan terkait maksimal 1 hari kerja.\nSatlinmas bersama unsur setempat melakukan koordinasi, pemantauan, atau langkah penanganan sesuai tingkat urgensi dan kewenangan.\nStatus koordinasi dicatat pada tiket. Untuk keadaan darurat yang memerlukan pertolongan segera, hubungi aparat/layanan darurat setempat.",
                'is_active' => true,
            ],
            [
                'nama_layanan' => 'Permohonan Pengamanan Kegiatan Masyarakat',
                'deskripsi' => 'Ajukan permohonan koordinasi atau bantuan personel Satpol PP/Satlinmas untuk kegiatan masyarakat, kegiatan desa, dan keramaian sesuai kewenangan serta ketersediaan personel.',
                'persyaratan' => "Nama penyelenggara dan kontak penanggung jawab\nNama, tujuan, tanggal, jam, serta lokasi kegiatan\nPerkiraan jumlah peserta, susunan acara, dan rute bila ada\nRencana pengendalian keramaian atau kebutuhan pengamanan\nPermohonan disampaikan sekurang-kurangnya 7 hari kalender sebelum kegiatan",
                'waktu_proses' => 'Konfirmasi kelengkapan maksimal 3 hari kerja; permohonan diajukan minimal 7 hari kalender sebelum kegiatan.',
                'biaya_layanan' => 'GRATIS (Rp 0)',
                'dasar_hukum' => 'UU No. 23 Tahun 2014; PP No. 16 Tahun 2018 tentang Satpol PP; Permendagri No. 26 Tahun 2020; Perda/Perkada Kabupaten Sumedang terkait.',
                'prosedur' => "Penyelenggara mengajukan permohonan dengan rincian kegiatan dan penanggung jawab sekurang-kurangnya 7 hari kalender sebelum acara.\nPetugas memeriksa kelengkapan, lokasi, perkiraan peserta, risiko, serta waktu kegiatan maksimal 3 hari kerja.\nPetugas melakukan penilaian dan koordinasi dengan Satlinmas, pemerintah setempat, atau perangkat daerah terkait.\nPenyelenggara menerima konfirmasi, persyaratan koordinasi, atau alasan penolakan; penugasan personel menyesuaikan hasil penilaian dan ketersediaan.",
                'is_active' => true,
            ],
            [
                'nama_layanan' => 'Permohonan Informasi & Konsultasi Regulasi Daerah (PPID)',
                'deskripsi' => 'Ajukan permintaan informasi publik terkait tugas Satpol PP/Satlinmas atau konsultasi awal mengenai Perda/Perkada dan pembinaan Linmas. Permohonan informasi diproses melalui PPID sesuai ketentuan keterbukaan informasi.',
                'persyaratan' => "Nama dan kontak pemohon yang dapat dihubungi\nRincian informasi yang diminta atau pertanyaan konsultasi yang jelas\nFormat informasi yang diinginkan jika relevan\nIdentitas/dokumen pendukung sesuai jenis pemohon dan ketentuan PPID",
                'waktu_proses' => 'Informasi publik dijawab maksimal 10 hari kerja dan dapat diperpanjang paling lama 7 hari kerja dengan pemberitahuan tertulis; konsultasi awal maksimal 5 hari kerja.',
                'biaya_layanan' => 'GRATIS (Rp 0)',
                'dasar_hukum' => 'UU No. 14 Tahun 2008 tentang Keterbukaan Informasi Publik; PP No. 61 Tahun 2010; Perki No. 1 Tahun 2021 tentang Standar Layanan Informasi Publik; Perda/Perkada Kabupaten Sumedang terkait.',
                'prosedur' => "Pemohon menjelaskan informasi atau regulasi yang dicari, tujuan konsultasi, dan kontak yang dapat dihubungi.\nPetugas mencatat permohonan dan meneruskannya kepada PPID atau unit yang berwenang.\nPPID memeriksa klasifikasi informasi dan menyiapkan jawaban maksimal 10 hari kerja; bila diperlukan, perpanjangan paling lama 7 hari kerja diberitahukan secara tertulis.\nInformasi atau hasil konsultasi disampaikan kepada pemohon; penolakan informasi disertai alasan sesuai ketentuan.",
                'is_active' => true,
            ],
        ];

        foreach ($layananData as $data) {
            Layanan::updateOrCreate(['nama_layanan' => $data['nama_layanan']], $data);
        }

        Layanan::query()
            ->whereIn('nama_layanan', [
                'Pengaduan Pelayanan Publik',
                'Permohonan Informasi Publik',
                'Permohonan Konsultasi Administrasi',
            ])
            ->update(['is_active' => false]);

        $layanans = Layanan::whereIn('nama_layanan', [
            'Pengaduan Gangguan Trantibum (Ketertiban Umum & Ketenteraman Masyarakat)',
            'Permohonan Informasi & Konsultasi Regulasi Daerah (PPID)',
        ])->get()->keyBy('nama_layanan');

        $tickets = [
            [
                'nomor_tiket' => 'WPP-20261123-0001',
                'layanan_id' => $layanans['Pengaduan Gangguan Trantibum (Ketertiban Umum & Ketenteraman Masyarakat)']->id,
                'nama_pelapor' => 'Budi Santoso',
                'kontak_pelapor' => 'budi@example.test',
                'uraian_laporan' => 'Contoh laporan pengaduan untuk pengujian pelacakan status.',
                'status' => 'menunggu',
                'catatan_petugas' => null,
            ],
            [
                'nomor_tiket' => 'WPP-20261123-0002',
                'layanan_id' => $layanans['Permohonan Informasi & Konsultasi Regulasi Daerah (PPID)']->id,
                'nama_pelapor' => 'Siti Aminah',
                'kontak_pelapor' => 'siti@example.test',
                'uraian_laporan' => 'Contoh permohonan informasi untuk pengujian proses tindak lanjut.',
                'status' => 'diproses',
                'catatan_petugas' => 'Permohonan sedang ditelaah oleh unit pengelola informasi.',
            ],
        ];

        foreach ($tickets as $ticket) {
            Laporan::firstOrCreate(['nomor_tiket' => $ticket['nomor_tiket']], $ticket);
        }
    }
}
