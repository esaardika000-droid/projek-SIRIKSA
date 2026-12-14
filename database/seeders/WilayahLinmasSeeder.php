<?php

namespace Database\Seeders;

use App\Models\Kecamatan;
use App\Models\WilayahLinmas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class WilayahLinmasSeeder extends Seeder
{
    public function run(): void
    {
        $daftarWilayah = [
            'Buahdua' => [
                'desa' => ['Bojongloa', 'Buahdua', 'Ciawitali', 'Cibitung', 'Cikurubuk', 'Cilangkap', 'Citaleus', 'Gendereh', 'Hariang', 'Karangbungur', 'Mekarmukti', 'Nagrak', 'Panyindangan', 'Sekarwangi'],
                'kelurahan' => [],
            ],
            'Cibugel' => [
                'desa' => ['Buana Mekar', 'Cibugel', 'Cipasang', 'Jaya Mandiri', 'Jaya Mekar', 'Sukaraja', 'Tamansari'],
                'kelurahan' => [],
            ],
            'Cimalaka' => [
                'desa' => ['Cibeureum Kulon', 'Cibeureum Wetan', 'Cikole', 'Cimalaka', 'Cimuja', 'Citimun', 'Galudra', 'Licin', 'Mandalaherang', 'Naluk', 'Nyalindung', 'Padasari', 'Serang', 'Trunamanggala'],
                'kelurahan' => [],
            ],
            'Cimanggung' => [
                'desa' => ['Cihanjuang', 'Cikahuripan', 'Cimanggung', 'Mangunarga', 'Pasirnanjung', 'Sawahdadap', 'Sindanggalih', 'Sindangpakuon', 'Sindulang', 'Sukadana', 'Tegalmanggung'],
                'kelurahan' => [],
            ],
            'Cisarua' => [
                'desa' => ['Bantarmara', 'Cimara', 'Cipandanwangi', 'Cisalak', 'Cisarua', 'Ciuyah', 'Kebonkalapa'],
                'kelurahan' => [],
            ],
            'Cisitu' => [
                'desa' => ['Cigintung', 'Cilopang', 'Cimarga', 'Cinangsi', 'Cisitu', 'Linggajaya', 'Pajagan', 'Ranjeng', 'Situmekar', 'Sundamekar'],
                'kelurahan' => [],
            ],
            'Conggeang' => [
                'desa' => ['Babakan Asem', 'Cacaban', 'Cibeureuyeuh', 'Cibubuan', 'Cipamekar', 'Conggeang Kulon', 'Conggeang Wetan', 'Jambu', 'Karanglayung', 'Narimbang', 'Padaasih', 'Ungkal'],
                'kelurahan' => [],
            ],
            'Darmaraja' => [
                'desa' => ['Cieunteung', 'Cikeusi', 'Cipeuteuy', 'Darmajaya', 'Darmaraja', 'Karang Pakuan', 'Neglasari', 'Paku Alam', 'Ranggon', 'Sukamenak', 'Sukaratu', 'Tarunajaya'],
                'kelurahan' => [],
            ],
            'Ganeas' => [
                'desa' => ['Cikondang', 'Cikoneng', 'Cikonengkulon', 'Dayeuh Luhur', 'Ganeas', 'Sukaluyu', 'Sukawening', 'Tanjunghurip'],
                'kelurahan' => [],
            ],
            'Jatigede' => [
                'desa' => ['Cijeungjing', 'Cintajaya', 'Cipicung', 'Ciranggem', 'Cisampih', 'Jemah', 'Kadu', 'Kadujaya', 'Karedok', 'Lebaksiuh', 'Mekarasih'],
                'kelurahan' => [],
            ],
            'Jatinangor' => [
                'desa' => ['Cibeusi', 'Cikeruh', 'Cilayung', 'Cileles', 'Cinta Mulya', 'Cipacing', 'Cisempur', 'Hegarmanah', 'Jatimukti', 'Jatiroke', 'Mekargalih', 'Sayang'],
                'kelurahan' => [],
            ],
            'Jatinunggal' => [
                'desa' => ['Banjarsari', 'Cimanintin', 'Cipeundeuy', 'Kirisik', 'Pawenang', 'Sarimekar', 'Sirnasari', 'Sukamanah', 'Tarikolot'],
                'kelurahan' => [],
            ],
            'Pamulihan' => [
                'desa' => ['Cigendel', 'Cijeruk', 'Cilembu', 'Cimarias', 'Cinanggerang', 'Ciptasari', 'Citali', 'Haurgombong', 'Mekarbakti', 'Pamulihan', 'Sukawangi'],
                'kelurahan' => [],
            ],
            'Paseh' => [
                'desa' => ['Bongkok', 'Cijambe', 'Citepok', 'Haurkuning', 'Legok Kaler', 'Legok Kidul', 'Padanaan', 'Pasireungit', 'Paseh Kaler', 'Paseh Kidul'],
                'kelurahan' => [],
            ],
            'Rancakalong' => [
                'desa' => ['Cibunar', 'Cibungur', 'Nagarawangi', 'Pamekaran', 'Pangadegan', 'Pasirbiru', 'Rancakalong', 'Sukahayu', 'Sukamaju', 'Sukasirnarasa'],
                'kelurahan' => [],
            ],
            'Situraja' => [
                'desa' => ['Ambit', 'Bangbayang', 'Cicarimanah', 'Cijati', 'Cijeler', 'Cikadu', 'Jatimekar', 'Kaduwulung', 'Karangheuleut', 'Malaka', 'Mekarmulya', 'Pamulihan', 'Situraja', 'Situraja Utara', 'Sukatali'],
                'kelurahan' => [],
            ],
            'Sukasari' => [
                'desa' => ['Banyuresmi', 'Genteng', 'Mekarsari', 'Nanggerang', 'Sindangsari', 'Sukarapih', 'Sukasari'],
                'kelurahan' => [],
            ],
            'Sumedang Selatan' => [
                'desa' => ['Baginda', 'Ciherang', 'Cipancar', 'Citengah', 'Gunasari', 'Margalaksana', 'Margamekar', 'Mekar Rahayu', 'Sukagalih', 'Sukajaya'],
                'kelurahan' => ['Cipameungpeuk', 'Kotakulon', 'Pasanggrahan', 'Regol Wetan'],
            ],
            'Sumedang Utara' => [
                'desa' => ['Girimukti', 'Jatihurip', 'Jatimulya', 'Kebonjati', 'Margamukti', 'Mekarjaya', 'Mulyasari', 'Padasuka', 'Rancamulya', 'Sirnamulya'],
                'kelurahan' => ['Kotakaler', 'Situ', 'Talun'],
            ],
            'Surian' => [
                'desa' => ['Nanjungwangi', 'Pamekarsari', 'Ranggasari', 'Suriamedal', 'Suriamukti', 'Surian', 'Tanjung', 'Wanajaya', 'Wanasari'],
                'kelurahan' => [],
            ],
            'Tanjungkerta' => [
                'desa' => ['Awilega', 'Banyuasih', 'Boros', 'Cigentur', 'Cipanas', 'Gunturmekar', 'Kertaharja', 'Kertamekar', 'Mulyamekar', 'Sukamantri', 'Tanjungmekar', 'Tanjungmulya'],
                'kelurahan' => [],
            ],
            'Tanjungmedar' => [
                'desa' => ['Cikaramas', 'Jingkang', 'Kamal', 'Kertamukti', 'Sukamukti', 'Sukatani', 'Tanjungwangi', 'Wargaluyu', 'Tanjungmedar'],
                'kelurahan' => [],
            ],
            'Tanjungsari' => [
                'desa' => ['Cijambu', 'Cinanjung', 'Gudang', 'Gunungmanik', 'Jatisari', 'Kadakajaya', 'Kutamandiri', 'Marga Jaya', 'Margaluyu', 'Pasigaran', 'Raharja', 'Tanjungsari'],
                'kelurahan' => [],
            ],
            'Tomo' => [
                'desa' => ['Bugel', 'Cicarimanah', 'Cipeles', 'Darmawangi', 'Jembarwangi', 'Karyamukti', 'Marongge', 'Tolengas', 'Tomo'],
                'kelurahan' => [],
            ],
            'Ujungjaya' => [
                'desa' => ['Cibuluh', 'Cipelang', 'Kebon Cau', 'Kudangwangi', 'Palabuan', 'Palasari', 'Sakurjaya', 'Sukamulya', 'Ujungjaya'],
                'kelurahan' => [],
            ],
            'Wado' => [
                'desa' => ['Cikareo Selatan', 'Cikareo Utara', 'Cilengkrang', 'Cimungkal', 'Cisurat', 'Ganjaresik', 'Mulyajaya', 'Sukajadi', 'Sukapura', 'Wado'],
                'kelurahan' => [],
            ],
        ];

        foreach ($daftarWilayah as $namaKecamatan => $wilayah) {
            $kecamatan = Kecamatan::query()->firstOrCreate(['nama' => $namaKecamatan]);

            foreach (['desa', 'kelurahan'] as $jenis) {
                foreach ($wilayah[$jenis] as $index => $namaWilayah) {
                    $kodeJenis = $jenis === 'desa' ? 'D' : 'K';
                    $kode = Str::upper(Str::slug($namaKecamatan)).'-'.$kodeJenis.'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);

                    WilayahLinmas::query()->firstOrCreate(
                        ['kode' => $kode],
                        [
                            'kecamatan_id' => $kecamatan->id,
                            'nama' => $namaWilayah,
                            'jenis' => $jenis,
                        ],
                    );
                }
            }
        }
    }
}
