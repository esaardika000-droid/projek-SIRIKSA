<?php

use App\Http\Controllers\Admin\AbsensiLinmasController as AdminAbsensiLinmasController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BeritaKeamananController as AdminBeritaKeamananController;
use App\Http\Controllers\Admin\ContentReportController;
use App\Http\Controllers\Admin\EvaluasiLinmasController;
use App\Http\Controllers\Admin\JadwalOperasionalController;
use App\Http\Controllers\Admin\KegiatanLinmasController as AdminKegiatanLinmasController;
use App\Http\Controllers\Admin\KomentarBeritaKeamananController;
use App\Http\Controllers\Admin\LaporanKeamananController;
use App\Http\Controllers\Admin\LinmasRegistrationLinkController;
use App\Http\Controllers\Admin\LinmasRegistrationTokenController;
use App\Http\Controllers\Admin\PemantauanPetugasSatpolPpController;
use App\Http\Controllers\Admin\PemantauanSatpolPpController;
use App\Http\Controllers\Admin\PerformanceReportController;
use App\Http\Controllers\Admin\PersonelLinmasController;
use App\Http\Controllers\Admin\PersonelLinmasVerificationController;
use App\Http\Controllers\Admin\PetugasActivationCodeController;
use App\Http\Controllers\Admin\PetugasSatpolPpController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WilayahLinmasController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KeamananLinmasController;
use App\Http\Controllers\KegiatanLinmasAbsensiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\LinmasAbsensiController;
use App\Http\Controllers\LinmasRegistrationController;
use App\Http\Controllers\LinmasRegistrationUnifiedController;
use App\Http\Controllers\Petugas\PetugasActivationController;
use App\Http\Controllers\Petugas\TugasSayaController;
use App\Http\Controllers\PublicBeritaKeamananController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\PublicLinmasTransparencyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'landing'])->name('public.home');
Route::get('/beranda', [PublicController::class, 'index'])->name('public.portal');
Route::get('/layanan/{layanan}', [PublicController::class, 'showService'])->name('public.services.show');
Route::get('/ajukan', [PublicController::class, 'createSubmission'])->name('public.reports.create');
Route::post('/ajukan', [PublicController::class, 'storeSubmission'])->name('public.reports.store');
Route::get('/pengajuan/{nomorTiket}/bukti', [PublicController::class, 'receipt'])->name('public.receipt');
Route::get('/lacak', [PublicController::class, 'tracking'])->name('public.tracking');
Route::get('/lacak/{nomorTiket}/hasil', [PublicController::class, 'downloadResult'])->name('public.result.download');
Route::post('/lacak/{nomorTiket}/ulasan', [PublicController::class, 'submitSurvey'])->name('public.survey.store');
Route::get('/keamanan-linmas', [KeamananLinmasController::class, 'index'])->name('public.keamanan.index');
Route::get('/keamanan-linmas/kirim-berita', [PublicBeritaKeamananController::class, 'createSubmission'])
    ->name('public.keamanan.news.create');
Route::post('/keamanan-linmas/kirim-berita', [PublicBeritaKeamananController::class, 'storeSubmission'])
    ->middleware('throttle:5,1')
    ->name('public.keamanan.news.store');
Route::get('/keamanan-linmas/berita/{beritaKeamanan}/foto', [PublicBeritaKeamananController::class, 'photo'])
    ->name('public.keamanan.news.photo');
Route::get('/keamanan-linmas/berita/{beritaKeamanan}', [PublicBeritaKeamananController::class, 'show'])
    ->name('public.keamanan.news.show');
Route::post('/keamanan-linmas/berita/{beritaKeamanan}/komentar', [PublicBeritaKeamananController::class, 'storeComment'])
    ->middleware('throttle:5,1')
    ->name('public.keamanan.news.comments.store');
Route::post('/keamanan-linmas/berita/{beritaKeamanan}/laporkan', [PublicBeritaKeamananController::class, 'reportNews'])
    ->middleware('throttle:5,1')
    ->name('public.keamanan.news.report');
Route::post(
    '/keamanan-linmas/berita/{beritaKeamanan}/komentar/{komentarBeritaKeamanan}/laporkan',
    [PublicBeritaKeamananController::class, 'reportComment'],
)->middleware('throttle:5,1')->name('public.keamanan.news.comments.report');
Route::get('/transparansi-linmas', [PublicLinmasTransparencyController::class, 'index'])
    ->name('public.linmas-transparency.index');
Route::get('/keamanan-linmas/kecamatan/{kecamatan}/wilayah', [KeamananLinmasController::class, 'areas'])->name('public.keamanan.areas');
Route::get('/linmas/absen/{token}', [LinmasAbsensiController::class, 'show'])->middleware('throttle:60,1')->name('public.linmas.absensi.show');
Route::post('/linmas/absen/{token}', [LinmasAbsensiController::class, 'store'])->middleware('throttle:10,1')->name('public.linmas.absensi.store');
Route::get('/daftar-linmas/berhasil', [LinmasRegistrationController::class, 'success'])->name('public.linmas-registration.success');
Route::get('/daftar-linmas-terpadu/{token}', [LinmasRegistrationUnifiedController::class, 'create'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:60,1')
    ->name('public.linmas-registration-unified.create');
Route::post('/daftar-linmas-terpadu/{token}', [LinmasRegistrationUnifiedController::class, 'store'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:10,1')
    ->name('public.linmas-registration-unified.store');
Route::get('/daftar-linmas/{token}', [LinmasRegistrationController::class, 'create'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:60,1')
    ->name('public.linmas-registration.create');
Route::post('/daftar-linmas/{token}', [LinmasRegistrationController::class, 'store'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:10,1')
    ->name('public.linmas-registration.store');
Route::get('/linmas/kegiatan/{token}', [KegiatanLinmasAbsensiController::class, 'show'])->middleware('throttle:60,1')->name('public.kegiatan-linmas.absensi.show');
Route::post('/linmas/kegiatan/{token}', [KegiatanLinmasAbsensiController::class, 'store'])->middleware('throttle:10,1')->name('public.kegiatan-linmas.absensi.store');
Route::get('/laporan-keamanan', [KeamananLinmasController::class, 'createSecurityReport'])->name('public.keamanan.create');
Route::post('/laporan-keamanan', [KeamananLinmasController::class, 'storeSecurityReport'])->name('public.keamanan.store');
Route::get('/laporan-keamanan/bukti/{nomorTiket}', [KeamananLinmasController::class, 'receipt'])->name('public.keamanan.receipt');

Route::redirect('/petugas/masuk', '/petugas/login')->name('admin.login.legacy');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'createPublic'])->name('public.login');
    Route::post('/login', [AuthController::class, 'storePublic'])
        ->middleware('throttle:10,1')
        ->name('public.login.submit');
    Route::get('/daftar-akun', [AuthController::class, 'createPublicAccount'])->name('public.register');
    Route::post('/daftar-akun', [AuthController::class, 'storePublicAccount'])
        ->middleware('throttle:5,1')
        ->name('public.register.store');
    Route::get('/admin/login', [AuthController::class, 'create'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'store'])->name('admin.login.submit');
    Route::get('/petugas/login', [AuthController::class, 'createPetugas'])->name('petugas.login');
    Route::post('/petugas/login', [AuthController::class, 'storePetugas'])->name('petugas.login.submit');
    Route::get('/petugas/aktivasi', [PetugasActivationController::class, 'create'])
        ->middleware('throttle:60,1')
        ->name('petugas.activation.create');
    Route::post('/petugas/aktivasi', [PetugasActivationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('petugas.activation.store');
});

Route::post('/keluar', [AuthController::class, 'destroyPublic'])
    ->middleware(['auth', 'can:access-public'])
    ->name('public.logout');

Route::prefix('petugas')
    ->name('petugas.')
    ->middleware(['auth', 'can:access-petugas'])
    ->group(function () {
        Route::get('/tugas', [TugasSayaController::class, 'index'])->name('tugas.index');
        Route::post('/tugas/{pemantauanPetugasSatpolPp}/mulai', [TugasSayaController::class, 'start'])
            ->name('tugas.start');
        Route::post('/tugas/{pemantauanPetugasSatpolPp}/selesaikan', [TugasSayaController::class, 'complete'])
            ->name('tugas.complete');
        Route::post('/tugas/{pemantauanPetugasSatpolPp}/progres', [TugasSayaController::class, 'updateProgress'])
            ->name('tugas.progress');
        Route::get('/tugas/{pemantauanPetugasSatpolPp}/bukti', [TugasSayaController::class, 'downloadEvidence'])
            ->name('tugas.evidence');
        Route::post('/tugas/{pemantauanPetugasSatpolPp}/serah-terima', [TugasSayaController::class, 'handover'])
            ->name('tugas.handover');
    });

Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:access-admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/keluar', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('can:manage-users')
        ->name('audit-logs.index');
    Route::get('/content-reports', [ContentReportController::class, 'index'])
        ->middleware('can:manage-users')
        ->name('content-reports.index');
    Route::post('/content-reports/{contentReport}/review', [ContentReportController::class, 'review'])
        ->middleware('can:manage-users')
        ->name('content-reports.review');
    Route::get('/performance-reports', [PerformanceReportController::class, 'index'])
        ->middleware('can:manage-users')
        ->name('performance-reports.index');
    Route::get('/performance-reports/print', [PerformanceReportController::class, 'print'])
        ->middleware('can:manage-users')
        ->name('performance-reports.print');
    Route::get('/performance-reports/csv', [PerformanceReportController::class, 'csv'])
        ->middleware('can:manage-users')
        ->name('performance-reports.csv');
    Route::resource('layanan', LayananController::class)->except(['show']);
    Route::resource('users', UserController::class)->except(['show'])->middleware('can:manage-users');
    Route::resource('wilayah-linmas', WilayahLinmasController::class)->only(['index', 'edit', 'update']);
    Route::resource('personel-linmas', PersonelLinmasController::class)->except(['show']);
    Route::post('/personel-linmas/{personelLinma}/terima', [PersonelLinmasVerificationController::class, 'approve'])
        ->middleware('can:manage-users')
        ->name('personel-linmas.approve');
    Route::post('/personel-linmas/{personelLinma}/tolak', [PersonelLinmasVerificationController::class, 'reject'])
        ->middleware('can:manage-users')
        ->name('personel-linmas.reject');
    Route::get('/absensi-linmas', [AdminAbsensiLinmasController::class, 'index'])->name('absensi-linmas.index');
    Route::get('/absensi-linmas/{absensiLinmas}/foto', [AdminAbsensiLinmasController::class, 'downloadEvidence'])->name('absensi-linmas.photo');
    Route::post('/absensi-linmas/{absensiLinmas}/pulang', [AdminAbsensiLinmasController::class, 'markAsPulang'])
        ->name('absensi-linmas.mark-pulang');
    Route::post('/wilayah-linmas/{wilayahLinmas}/qr-token', [AdminAbsensiLinmasController::class, 'rotateToken'])->name('wilayah-linmas.qr-token');
    Route::get('/laporan-keamanan', [LaporanKeamananController::class, 'index'])->name('laporan-keamanan.index');
    Route::get('/laporan-keamanan/{laporanKeamanan}', [LaporanKeamananController::class, 'show'])->name('laporan-keamanan.show');
    Route::get('/laporan-keamanan/{laporanKeamanan}/lampiran', [LaporanKeamananController::class, 'downloadEvidence'])->name('laporan-keamanan.lampiran');
    Route::post('/berita-keamanan/{beritaKeamanan}/setujui', [AdminBeritaKeamananController::class, 'approve'])
        ->middleware('can:manage-users')
        ->name('berita-keamanan.approve');
    Route::post('/berita-keamanan/{beritaKeamanan}/tolak', [AdminBeritaKeamananController::class, 'reject'])
        ->middleware('can:manage-users')
        ->name('berita-keamanan.reject');
    Route::resource('berita-keamanan', AdminBeritaKeamananController::class)
        ->parameters(['berita-keamanan' => 'beritaKeamanan'])
        ->middleware('can:manage-users');
    Route::get('/berita-keamanan/{beritaKeamanan}/foto', [AdminBeritaKeamananController::class, 'photo'])
        ->middleware('can:manage-users')
        ->name('berita-keamanan.photo');
    Route::post('/komentar-berita/{komentarBeritaKeamanan}/visibilitas', [KomentarBeritaKeamananController::class, 'toggleVisibility'])
        ->middleware('can:manage-users')
        ->name('komentar-berita.toggle-visibility');
    Route::delete('/komentar-berita/{komentarBeritaKeamanan}', [KomentarBeritaKeamananController::class, 'destroy'])
        ->middleware('can:manage-users')
        ->name('komentar-berita.destroy');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/cetak', [LaporanController::class, 'reports'])->name('laporan.reports');
    Route::get('/laporan/{laporan}', [LaporanController::class, 'show'])->name('laporan.show');
    Route::put('/laporan/{laporan}', [LaporanController::class, 'update'])->name('laporan.update');
    Route::get('/laporan/{laporan}/lampiran', [LaporanController::class, 'downloadAttachment'])->name('laporan.attachment');

    Route::middleware('can:manage-users')->group(function () {
        Route::get('/petugas-activation-codes', [PetugasActivationCodeController::class, 'index'])
            ->name('petugas-activation-codes.index');
        Route::post('/petugas-activation-codes', [PetugasActivationCodeController::class, 'store'])
            ->name('petugas-activation-codes.store');
        Route::post('/laporan/{laporan}/penugasan', [LaporanController::class, 'assign'])
            ->name('laporan.assign');
        Route::get('/pemantauan-satpol-pp', [PemantauanSatpolPpController::class, 'index'])
            ->name('pemantauan-satpol-pp.index');
        Route::resource('petugas-satpol-pp', PetugasSatpolPpController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->parameters(['petugas-satpol-pp' => 'petugasSatpolPp']);
        Route::post('/pemantauan-satpol-pp', [PemantauanPetugasSatpolPpController::class, 'store'])
            ->name('pemantauan-satpol-pp.store');
        Route::get(
            '/pemantauan-satpol-pp/{pemantauanPetugasSatpolPp}/edit',
            [PemantauanPetugasSatpolPpController::class, 'edit'],
        )->name('pemantauan-satpol-pp.edit');
        Route::put(
            '/pemantauan-satpol-pp/{pemantauanPetugasSatpolPp}',
            [PemantauanPetugasSatpolPpController::class, 'update'],
        )->name('pemantauan-satpol-pp.update');
        Route::post('/pemantauan-satpol-pp/assign', [PemantauanPetugasSatpolPpController::class, 'assign'])
            ->name('pemantauan-satpol-pp.assign');
        Route::post(
            '/pemantauan-satpol-pp/{pemantauanPetugasSatpolPp}/serah-terima',
            [PemantauanPetugasSatpolPpController::class, 'handover'],
        )->name('pemantauan-satpol-pp.handover');
        Route::post(
            '/pemantauan-satpol-pp/{pemantauanPetugasSatpolPp}/complete',
            [PemantauanPetugasSatpolPpController::class, 'complete'],
        )->name('pemantauan-satpol-pp.complete');
        Route::post('/linmas-registration-token', [LinmasRegistrationTokenController::class, 'store'])
            ->name('linmas-registration-token.store');
        Route::post('/linmas-registration-token/replace', [LinmasRegistrationTokenController::class, 'replace'])
            ->name('linmas-registration-token.replace');
        Route::get('/jadwal-operasional', [JadwalOperasionalController::class, 'index'])
            ->name('jadwal-operasional.index');
        Route::post('/wilayah-linmas/{wilayahLinma}/registration-link', [LinmasRegistrationLinkController::class, 'store'])
            ->name('wilayah-linmas.registration-link.store');
        Route::post('/wilayah-linmas/{wilayahLinma}/registration-link/replace', [LinmasRegistrationLinkController::class, 'replace'])
            ->name('wilayah-linmas.registration-link.replace');
        Route::post('/wilayah-linmas/registration-links/bulk', [LinmasRegistrationLinkController::class, 'bulk'])
            ->name('wilayah-linmas.registration-links.bulk');
        Route::get('/wilayah-linmas/registration-links/export', [LinmasRegistrationLinkController::class, 'export'])
            ->name('wilayah-linmas.registration-links.export');
        Route::post('/wilayah-linmas/registration-links/clear', [LinmasRegistrationLinkController::class, 'clearResults'])
            ->name('wilayah-linmas.registration-links.clear');
        Route::resource('kegiatan-linmas', AdminKegiatanLinmasController::class)
            ->except(['show'])
            ->parameters(['kegiatan-linmas' => 'kegiatanLinmas']);
        Route::get('/kegiatan-linmas/{kegiatanLinmas}/qr', [AdminKegiatanLinmasController::class, 'show'])
            ->name('kegiatan-linmas.qr');
        Route::get('/evaluasi-linmas', [EvaluasiLinmasController::class, 'index'])
            ->name('evaluasi-linmas.index');
    });
});
