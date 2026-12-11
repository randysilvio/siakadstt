<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\FakultasController;
use App\Http\Controllers\ProgramStudiController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\KrsController;
use App\Http\Controllers\NilaiController;
use App\Http\Controllers\KhsController;
use App\Http\Controllers\TranskripController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\CetakController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PerwalianController;
use App\Http\Controllers\TahunAkademikController;
use App\Http\Controllers\ValidasiKrsController;
use App\Http\Controllers\KaprodiDashboardController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\VerumController;
use App\Http\Controllers\VerumMateriController;
use App\Http\Controllers\VerumTugasController;
use App\Http\Controllers\VerumPresensiController;
use App\Http\Controllers\PerpustakaanController;
use App\Http\Controllers\KoleksiController;
use App\Http\Controllers\TendikController;
use App\Http\Controllers\Admin\SlideshowController;
use App\Http\Controllers\Admin\DokumenPublikController;
use App\Http\Controllers\Admin\EvaluasiSesiController;
use App\Http\Controllers\Admin\EvaluasiPertanyaanController;
use App\Http\Controllers\Admin\EvaluasiHasilController;
use App\Http\Controllers\Admin\KurikulumController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AbsensiController;
use App\Http\Controllers\Admin\PengaturanAbsensiController;
use App\Http\Controllers\Admin\PmbAdminController; 
use App\Http\Controllers\Admin\PmbPeriodController;
use App\Http\Controllers\Admin\FeederExportController;
use App\Http\Controllers\Auth\PmbRegisterController;
use App\Http\Controllers\PmbController;
use App\Http\Controllers\Public\DosenProfileController;
use App\Http\Middleware\CekStatusPembayaranMiddleware;
use App\Http\Middleware\CekPeriodeKrsMiddleware;
use App\Http\Middleware\KaprodiMiddleware;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\PenjaminanMutuController;
use App\Http\Controllers\MutuReportController; 
use App\Http\Controllers\RektoratController;
use App\Http\Controllers\EvaluasiController;
use App\Http\Controllers\DosenDashboardController;
use App\Http\Controllers\DosenTridharmaController;
use App\Http\Controllers\TracerStudyController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\BimbinganAkademikController;
use App\Http\Controllers\PengajuanSuratController;
use App\Http\Controllers\VerifikasiDokumenController;
use App\Http\Controllers\Auth\AuthenticatedSessionController; 
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\EchoPublikController;
use App\Http\Controllers\Admin\EchoController;

// =========================================================================
// RUTE PORTAL PUBLIK & ADMISI PMB
// =========================================================================
Route::get('/', [PublicController::class, 'index'])->name('welcome');
Route::get('/profil-kampus', [PublicController::class, 'profilKampus'])->name('publik.profil');
Route::get('/program-studi/{programStudi}', [PublicController::class, 'showProdi'])->name('publik.prodi.show');
Route::get('/riset-dan-pengabdian', [PublicController::class, 'risetPublikasi'])->name('publik.riset');
Route::get('/katalog-perpustakaan', [PublicController::class, 'katalogPerpustakaan'])->name('publik.perpustakaan');
Route::get('/dokumen-publik', [PublicController::class, 'dokumenPublik'])->name('dokumen.publik');
Route::get('/berita', [PublicController::class, 'semuaBerita'])->name('berita.index');
Route::get('/direktori-dosen', [DosenProfileController::class, 'index'])->name('dosen.public.index');

// Echo: bingkai foto (twibbon) publik. Hasil disimpan 24 jam untuk tautan berbagi lalu dihapus otomatis.
Route::prefix('echo')->name('echo.')->group(function () {
    Route::get('/', [EchoPublikController::class, 'index'])->name('index');
    Route::get('/hasil/{kode}', [EchoPublikController::class, 'hasil'])->where('kode', '[A-Za-z0-9]{12}')->name('hasil');
    Route::get('/hasil/{kode}/unduh', [EchoPublikController::class, 'unduh'])->where('kode', '[A-Za-z0-9]{12}')->name('unduh');
    Route::delete('/hasil/{kode}', [EchoPublikController::class, 'hapus'])->where('kode', '[A-Za-z0-9]{12}')->name('hapus');
    Route::get('/{slug}', [EchoPublikController::class, 'show'])->name('show');
    Route::post('/{slug}', [EchoPublikController::class, 'store'])->middleware('throttle:echo')->name('store');
});

// Rute Verifikasi Keaslian Dokumen Resmi (QR-Code Publik)
Route::get('/verifikasi-dokumen/{token}', [VerifikasiDokumenController::class, 'verify'])->name('verifikasi.dokumen');

Route::get('/pmb-register', [PmbRegisterController::class, 'showRegistrationForm'])->name('pmb.register');
Route::post('/pmb-register', [PmbRegisterController::class, 'register'])->name('pmb.register.store');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});
Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {

    Route::get('/global-search', [GlobalSearchController::class, 'search'])->name('global.search');

    Route::post('/impersonate/stop', [UserController::class, 'stopImpersonate'])->name('impersonate.stop');
    Route::get('/surat-keputusan/{surat_keputusan}/download-pdf', [\App\Http\Controllers\SuratKeputusanController::class, 'download'])->name('surat-keputusan.download');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.update.photo');
    Route::post('/chatbot-handle', [ChatbotController::class, 'handle'])->middleware('throttle:chatbot')->name('chatbot.handle');

    Route::post('/simpan-fcm-token', [ProfileController::class, 'simpanFcmToken'])->name('fcmToken.simpan');

    Route::get('/pengumuman-internal/{pengumuman}', [PengumumanController::class, 'bacaInternal'])->name('pengumuman.internal.show');

    // Berkas sensitif (bukti bayar, dokumen PMB, draf skripsi, jawaban tugas, foto absensi) dengan cek hak akses
    Route::get('/berkas/{jenis}/{id}/{sisi?}', [\App\Http\Controllers\BerkasController::class, 'unduh'])
        ->whereNumber('id')
        ->whereIn('sisi', ['masuk', 'pulang'])
        ->name('berkas.unduh');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{id}/baca', [NotificationController::class, 'tandaiDibaca'])->name('notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'tandaiSemuaDibaca'])->name('notifikasi.baca-semua');

    Route::get('/pmb/kartu-ujian/cetak', [PmbController::class, 'cetakKartuUjian'])->name('pmb.kartu-ujian.cetak');

    Route::middleware('role:camaba')->prefix('pmb')->name('pmb.')->group(function () {
        Route::get('/pembayaran', [PmbController::class, 'showPaymentForm'])->name('pembayaran.show');
        Route::post('/pembayaran', [PmbController::class, 'storePaymentProof'])->name('pembayaran.store');
        Route::get('/biodata', [PmbController::class, 'showBiodataForm'])->name('biodata.show');
        Route::put('/biodata', [PmbController::class, 'updateBiodata'])->name('biodata.update');
    });

    Route::get('/kalender-akademik', [KalenderController::class, 'halamanKalender'])->name('kalender.halaman');
    Route::get('/kalender-akademik/events', [KalenderController::class, 'getEvents'])->name('kalender.events');

    // =========================================================================
    // BLOK RUTE BIMBINGAN SKRIPSI / TUGAS AKHIR & PPL / VIKARIAT
    // =========================================================================
    Route::prefix('bimbingan-akademik')->name('bimbingan.')->group(function () {
        Route::get('/', [BimbinganAkademikController::class, 'index'])->name('index');
        Route::post('/', [BimbinganAkademikController::class, 'store'])->name('store');
        Route::get('/{bimbingan}', [BimbinganAkademikController::class, 'show'])->name('show');
        Route::patch('/{bimbingan}/status', [BimbinganAkademikController::class, 'updateStatus'])->name('updateStatus');
        Route::post('/{bimbingan}/log', [BimbinganAkademikController::class, 'storeLog'])->name('log.store');
        Route::patch('/log/{log}/validasi', [BimbinganAkademikController::class, 'validasiLog'])->name('log.validasi');
        Route::get('/{bimbingan}/cetak-kartu', [BimbinganAkademikController::class, 'cetakKartu'])->name('cetak');
    });

    // =========================================================================
    // BLOK RUTE CETAK PDF SURAT MANDIRI (MAHASISWA & ADMIN)
    // =========================================================================
    Route::get('/layanan-surat/{pengajuanSurat}/cetak', [PengajuanSuratController::class, 'cetakPdf'])->name('surat-mandiri.cetak');

    // =========================================================================
    // BLOK RUTE MODUL VERUM (E-LEARNING) & BAP PERKULIAHAN
    // =========================================================================
    Route::prefix('verum')->name('verum.')->group(function () {
        Route::get('/', [VerumController::class, 'index'])->name('index');
        Route::get('/kelas/create', [VerumController::class, 'create'])->name('create')->middleware('role:dosen');
        Route::post('/kelas', [VerumController::class, 'store'])->name('store')->middleware('role:dosen');
        Route::get('/kelas/{verum_kela}', [VerumController::class, 'show'])->name('show');
        
        Route::delete('/kelas/{verum_kela}', [VerumController::class, 'destroy'])->name('destroy')->middleware('role:dosen');
        
        Route::patch('/kelas/{verum_kela}/start-meeting', [VerumController::class, 'startMeeting'])->name('meeting.start')->middleware('role:dosen');
        Route::patch('/kelas/{verum_kela}/stop-meeting', [VerumController::class, 'stopMeeting'])->name('meeting.stop')->middleware('role:dosen');
        
        Route::post('/kelas/{verum_kela}/forum', [VerumController::class, 'storePost'])->name('forum.store');
        Route::delete('/forum/{postingan}', [VerumController::class, 'destroyPost'])->name('forum.destroy');
        
        Route::post('/kelas/{verum_kela}/materi', [VerumMateriController::class, 'store'])->name('materi.store')->middleware('role:dosen');
        Route::delete('/materi/{verum_materi}', [VerumMateriController::class, 'destroy'])->name('materi.destroy')->middleware('role:dosen');
        
        Route::post('/kelas/{verum_kela}/tugas', [VerumTugasController::class, 'store'])->name('tugas.store')->middleware('role:dosen');
        Route::delete('/tugas/{verum_tuga}', [VerumTugasController::class, 'destroy'])->name('tugas.destroy')->middleware('role:dosen');
        Route::get('/tugas/{verum_tuga}/rekap', [VerumTugasController::class, 'rekap'])->name('tugas.rekap')->middleware('role:dosen');
        Route::post('/tugas/{verum_tuga}/nilai', [VerumTugasController::class, 'simpanNilai'])->name('tugas.nilai')->middleware('role:dosen');
        Route::post('/tugas/{verum_tuga}/kumpulkan', [VerumTugasController::class, 'storePengumpulan'])->name('tugas.kumpulkan')->middleware('role:mahasiswa');
        
        Route::post('/kelas/{verum_kela}/presensi', [VerumPresensiController::class, 'store'])->name('presensi.store')->middleware('role:dosen');
        Route::patch('/presensi/{verum_presensi}/jurnal', [VerumPresensiController::class, 'updateJurnal'])->name('presensi.updateJurnal')->middleware('role:dosen');
        Route::get('/kelas/{verum_kela}/presensi/cetak', [VerumPresensiController::class, 'cetakRekap'])->name('presensi.cetak')->middleware('role:dosen');
        Route::get('/kelas/{verum_kela}/presensi/cetak-bap', [VerumPresensiController::class, 'cetakBap'])->name('presensi.cetakBap')->middleware('role:dosen');
        Route::post('/presensi/{verum_presensi}/hadir', [VerumPresensiController::class, 'storeKehadiran'])->name('presensi.hadir')->middleware('role:mahasiswa');
    });

    // =========================================================================
    // BLOK RUTE PERPUSTAKAAN (E-LIBRARY & SIRKULASI BARCODE)
    // =========================================================================
    Route::prefix('perpustakaan')->name('perpustakaan.')->group(function () {
        // Modul Perpustakaan khusus Pustakawan (Super Admin sengaja tidak diberi akses)
        Route::middleware('role:pustakawan')->group(function () {
            Route::get('/', [PerpustakaanController::class, 'dashboard'])->name('index');
            Route::resource('koleksi', KoleksiController::class);
            Route::get('koleksi/{koleksi}/cetak-barcode', [KoleksiController::class, 'cetakBarcode'])->name('koleksi.cetak-barcode');
            
            Route::get('/peminjaman', [PerpustakaanController::class, 'indexPeminjaman'])->name('peminjaman.index');
            Route::get('/peminjaman/create', [PerpustakaanController::class, 'createPeminjaman'])->name('peminjaman.create');
            Route::post('/peminjaman', [PerpustakaanController::class, 'storePeminjaman'])->name('peminjaman.store');
            Route::get('/peminjaman/history', [PerpustakaanController::class, 'historyPeminjaman'])->name('peminjaman.history');
            Route::get('/pengembalian', [PerpustakaanController::class, 'returnForm'])->name('peminjaman.returnForm');
            Route::post('/pengembalian', [PerpustakaanController::class, 'processReturn'])->name('peminjaman.processReturn');
        });
    });

    // =========================================================================
    // BLOK RUTE MAHASISWA & ALUMNI (TRACER STUDY & PENGAJUAN SURAT MANDIRI)
    // =========================================================================
    Route::middleware('role:mahasiswa')->group(function () {
        Route::middleware([CekStatusPembayaranMiddleware::class, CekPeriodeKrsMiddleware::class])->group(function () {
            Route::get('/krs', [KrsController::class, 'index'])->name('krs.index');
            Route::post('/krs', [KrsController::class, 'store'])->name('krs.store');
            Route::delete('/krs/{krs}', [KrsController::class, 'destroy'])->name('krs.destroy');
        });
        Route::get('/khs', [KhsController::class, 'index'])->name('khs.index');
        Route::get('/transkrip', [TranskripController::class, 'index'])->name('transkrip.index');
        Route::get('/khs/cetak', [CetakController::class, 'cetakKhs'])->name('khs.cetak');
        Route::get('/transkrip/cetak', [CetakController::class, 'cetakTranskrip'])->name('transkrip.cetak');
        Route::get('/krs/cetak', [CetakController::class, 'cetakKrs'])->name('krs.cetak.final');
        Route::get('/jadwal/cetak', [CetakController::class, 'cetakJadwal'])->name('jadwal.cetak');
        Route::get('/riwayat-pembayaran', [PembayaranController::class, 'riwayat'])->name('pembayaran.riwayat');
        Route::post('/riwayat-pembayaran/{pembayaran}/upload-bukti', [PembayaranController::class, 'uploadBuktiMahasiswa'])->name('pembayaran.uploadBukti');
        Route::get('/evaluasi', [EvaluasiController::class, 'index'])->name('evaluasi.index');
        Route::get('/evaluasi/{mataKuliah}', [EvaluasiController::class, 'show'])->name('evaluasi.show');
        Route::post('/evaluasi/{mataKuliah}', [EvaluasiController::class, 'store'])->name('evaluasi.store');

        Route::get('/tracer-study', [TracerStudyController::class, 'index'])->name('tracer.index');
        Route::post('/tracer-study', [TracerStudyController::class, 'store'])->name('tracer.store');

        Route::get('/layanan-surat', [PengajuanSuratController::class, 'mahasiswaIndex'])->name('surat-mandiri.index');
        Route::post('/layanan-surat', [PengajuanSuratController::class, 'store'])->name('surat-mandiri.store');
    });

    // =========================================================================
    // BLOK RUTE DOSEN, TRIDHARMA, & TUTORSHIP
    // =========================================================================
    Route::middleware('role:dosen')->group(function () {
        Route::get('/dosen/dashboard', [DosenDashboardController::class, 'index'])->name('dosen.dashboard');
        Route::get('/cetak/jadwal-dosen', [DosenDashboardController::class, 'cetakJadwal'])->name('dosen.cetak_jadwal');
        Route::get('/dosen/mata-kuliah/{mataKuliah}/cetak-absensi', [DosenDashboardController::class, 'cetakAbsensi'])->name('dosen.cetak_absensi');
        Route::post('/dosen/mata-kuliah/{mataKuliah}/upload-rps', [DosenDashboardController::class, 'uploadRps'])->name('dosen.upload_rps');

        Route::get('/dosen/tridharma', [DosenTridharmaController::class, 'index'])->name('dosen.tridharma.index');
        Route::post('/dosen/tridharma', [DosenTridharmaController::class, 'store'])->name('dosen.tridharma.store');
        Route::delete('/dosen/tridharma/{tridharma}', [DosenTridharmaController::class, 'destroy'])->name('dosen.tridharma.destroy');
        Route::get('/dosen/tridharma/cetak-bkd', [DosenTridharmaController::class, 'cetakCvBkd'])->name('dosen.tridharma.cetak');
        
        Route::get('/perwalian', [PerwalianController::class, 'index'])->name('perwalian.index');
        Route::post('/perwalian', [PerwalianController::class, 'store'])->name('perwalian.store');
        Route::delete('/perwalian/{mahasiswa}', [PerwalianController::class, 'destroy'])->name('perwalian.destroy');
        Route::get('/perwalian/{mahasiswa}', [PerwalianController::class, 'show'])->name('perwalian.show');
        Route::patch('/perwalian/{mahasiswa}/status', [PerwalianController::class, 'updateStatus'])->name('perwalian.updateStatus');
        Route::delete('/perwalian/krs/{mahasiswa}/{mk}', [PerwalianController::class, 'destroyKrs'])->name('perwalian.krs.destroy');
    });

    // =========================================================================
    // BLOK RUTE KAPRODI
    // =========================================================================
    Route::middleware(KaprodiMiddleware::class)->group(function () {
        Route::get('/kaprodi/dashboard', [KaprodiDashboardController::class, 'index'])->name('kaprodi.dashboard');
        Route::get('/kaprodi/validasi-krs/{mahasiswa}', [ValidasiKrsController::class, 'show'])->name('kaprodi.krs.show');
        Route::patch('/kaprodi/validasi-krs/{mahasiswa}', [ValidasiKrsController::class, 'update'])->name('kaprodi.krs.update');
    });

    // =========================================================================
    // BLOK RUTE PENJAMINAN MUTU & REKTORAT
    // =========================================================================
    Route::middleware('role:admin,penjaminan_mutu')->prefix('penjaminan-mutu')->name('mutu.')->group(function () {
        Route::get('/dashboard', [PenjaminanMutuController::class, 'dashboard'])->name('dashboard');
        Route::get('/laporan', [MutuReportController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/cetak-ringkasan', [MutuReportController::class, 'cetakRingkasan'])->name('laporan.cetak-ringkasan');
        Route::get('/laporan/cetak-beban-dosen', [MutuReportController::class, 'cetakBebanDosen'])->name('laporan.cetak-beban-dosen');
        Route::get('/laporan/cetak-tridharma', [MutuReportController::class, 'cetakTridharmaDosen'])->name('laporan.cetak-tridharma');
        Route::post('/laporan/cetak-rps', [MutuReportController::class, 'cetakRps'])->name('laporan.cetak-rps');
        Route::post('/laporan/cetak-distribusi-nilai', [MutuReportController::class, 'cetakDistribusiNilai'])->name('laporan.cetak-distribusi-nilai');
        Route::post('/laporan/cetak-mahasiswa', [MutuReportController::class, 'cetakMahasiswa'])->name('laporan.cetak-mahasiswa');
    });

    Route::middleware('role:admin,rektorat')->prefix('rektorat')->name('rektorat.')->group(function () {
        Route::get('/dashboard', [RektoratController::class, 'dashboard'])->name('dashboard');
        Route::get('/cetak', [RektoratController::class, 'cetakLaporan'])->name('cetak');
    });

    // =========================================================================
    // BLOK RUTE BUKU NILAI & SINKRONISASI VERUM
    // =========================================================================
    Route::get('/nilai/{mataKuliah}', [NilaiController::class, 'show'])->name('nilai.show');
    Route::post('/nilai', [NilaiController::class, 'store'])->name('nilai.store');
    Route::post('/nilai/{mataKuliah}/sync-verum', [NilaiController::class, 'syncVerum'])->name('nilai.syncVerum');

    // =========================================================================
    // BLOK RUTE KEUANGAN (TERMASUK DISPENSASI CICILAN KRS & AKSES ADMIN)
    // =========================================================================
    // Modul Keuangan khusus Bagian Keuangan (termasuk dosen ber-otoritas keuangan); Super Admin sengaja tidak diberi akses
    Route::middleware(['role:keuangan'])->group(function () {
        Route::get('/pembayaran/generate', [PembayaranController::class, 'generate'])->name('pembayaran.generate');
        Route::post('/pembayaran/generate', [PembayaranController::class, 'storeGenerate'])->name('pembayaran.storeGenerate');
        Route::get('/pembayaran/cetak', [PembayaranController::class, 'cetakLaporan'])->name('pembayaran.cetak');
        Route::resource('pembayaran', PembayaranController::class)->except(['show']);
        Route::patch('/pembayaran/{pembayaran}/lunas', [PembayaranController::class, 'tandaiLunas'])->name('pembayaran.lunas');
        Route::patch('/pembayaran/{pembayaran}/dispensasi', [PembayaranController::class, 'tandaiDispensasi'])->name('pembayaran.dispensasi');
        Route::patch('/pembayaran/{pembayaran}/tolak-bukti', [PembayaranController::class, 'tolakBukti'])->name('pembayaran.tolakBukti');
    });

    // =========================================================================
    // BLOK RUTE ADMINISTRASI UMUM & ADMIN
    // =========================================================================
    Route::middleware('role:admin,administrasi_umum')->prefix('administrasi')->name('administrasi.')->group(function () {
        Route::resource('surat-keputusan', \App\Http\Controllers\SuratKeputusanController::class);
        Route::post('/surat-keputusan/{surat_keputusan}/duplicate', [\App\Http\Controllers\SuratKeputusanController::class, 'duplicate'])->name('surat-keputusan.duplicate');
        Route::post('/surat-keputusan/{surat_keputusan}/upload-final', [\App\Http\Controllers\SuratKeputusanController::class, 'uploadFinal'])->name('surat-keputusan.upload-final');
    });

    Route::middleware('role:admin,administrasi_umum')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('pengumuman', PengumumanController::class);
        Route::resource('slideshows', SlideshowController::class)->except(['show']);
        Route::resource('dokumen-publik', DokumenPublikController::class)->except(['edit', 'update']);

        Route::get('/layanan-surat-mahasiswa', [PengajuanSuratController::class, 'adminIndex'])->name('surat-mandiri.index');
        Route::patch('/layanan-surat-mahasiswa/{pengajuanSurat}/status', [PengajuanSuratController::class, 'updateStatus'])->name('surat-mandiri.updateStatus');
    });

    Route::middleware('role:admin,penjaminan_mutu')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('evaluasi-sesi', EvaluasiSesiController::class)->except(['show']);
        Route::resource('evaluasi-pertanyaan', EvaluasiPertanyaanController::class)->except(['show']);
        Route::get('/evaluasi-hasil', [EvaluasiHasilController::class, 'index'])->name('evaluasi-hasil.index');
        Route::get('/evaluasi-hasil/{sesi}/{dosen}', [EvaluasiHasilController::class, 'show'])->name('evaluasi-hasil.show');
        Route::get('/evaluasi-hasil/{sesi}/{dosen}/cetak', [EvaluasiHasilController::class, 'cetak'])->name('evaluasi-hasil.cetak');

        Route::get('/tracer-study', [TracerStudyController::class, 'adminIndex'])->name('tracer.index');
        Route::get('/tracer-study/cetak', [TracerStudyController::class, 'cetakPdf'])->name('tracer.cetak');
    });

    // =========================================================================
    // BLOK RUTE PMB: ADMIN & PANITIA PMB (panitia dibatasi pada tahun kepanitiaannya)
    // =========================================================================
    Route::middleware('role:admin,panitia_pmb')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/pmb', [PmbAdminController::class, 'index'])->name('pmb.index');
        Route::get('/pmb-export-excel', [PmbAdminController::class, 'exportExcel'])->name('pmb.export.excel');
        Route::get('/pmb-export-pdf', [PmbAdminController::class, 'exportPdf'])->name('pmb.export.pdf');
        Route::get('/pmb/{camaba}', [PmbAdminController::class, 'show'])->whereNumber('camaba')->name('pmb.show');
        Route::post('/pmb/payment/{id}/approve', [PmbAdminController::class, 'approvePayment'])->name('pmb.payment.approve');
        Route::put('/pmb/{camaba}/approve', [PmbAdminController::class, 'approve'])->name('pmb.approve');
        Route::put('/pmb/{camaba}/reject', [PmbAdminController::class, 'reject'])->name('pmb.reject');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::post('/user/{id}/impersonate', [UserController::class, 'impersonate'])
             ->middleware(\App\Http\Middleware\PreventNestedImpersonation::class)
             ->name('user.impersonate');

        Route::get('/dashboard/chart/mahasiswa-per-prodi', [DashboardController::class, 'mahasiswaPerProdi'])->name('dashboard.chart.mahasiswa-per-prodi');

        Route::get('/mahasiswa/cetak-aktif', [MahasiswaController::class, 'cetakAktif'])->name('mahasiswa.cetak-aktif');
        Route::get('/mahasiswa/{mahasiswa}/cetak-surat-aktif', [MahasiswaController::class, 'cetakSuratAktif'])->name('mahasiswa.cetak-surat-aktif');
        Route::get('/mahasiswa/riwayat-surat-aktif', [MahasiswaController::class, 'riwayatSuratAktif'])->name('mahasiswa.riwayat-surat-aktif');
        Route::get('/mahasiswa/{mahasiswa}/cetak-krs', [CetakController::class, 'cetakKrsAdmin'])->name('mahasiswa.cetak-krs');

        Route::get('/mahasiswa/import/template', [MahasiswaController::class, 'downloadImportTemplate'])->name('mahasiswa.import.template');
        Route::get('/mahasiswa/export', [MahasiswaController::class, 'export'])->name('mahasiswa.export');
        Route::post('/mahasiswa/import', [MahasiswaController::class, 'import'])->name('mahasiswa.import');
        Route::get('/dosen/export', [DosenController::class, 'export'])->name('dosen.export');
        Route::post('/dosen/import', [DosenController::class, 'import'])->name('dosen.import');
        Route::get('/dosen/import/template', [DosenController::class, 'downloadTemplate'])->name('dosen.import.template');
        Route::get('/mata-kuliah/export', [MataKuliahController::class, 'export'])->name('mata-kuliah.export');
        Route::post('/mata-kuliah/import', [MataKuliahController::class, 'import'])->name('mata-kuliah.import');
        Route::get('/mata-kuliah/import/template', [MataKuliahController::class, 'downloadTemplate'])->name('mata-kuliah.import.template');
        
        Route::resource('tendik', TendikController::class)->except(['show']);

        // Echo (twibbon): campaign bingkai
        Route::patch('/echo/{echo}/toggle', [EchoController::class, 'toggle'])->name('echo.toggle');
        Route::resource('echo', EchoController::class)->except(['show']);

        Route::prefix('absensi')->name('absensi.')->group(function () {
            Route::get('/laporan', [AbsensiController::class, 'laporanIndex'])->name('laporan.index');
            Route::get('/laporan/cetak', [AbsensiController::class, 'laporanCetak'])->name('laporan.cetak');
            Route::get('/lokasi', [AbsensiController::class, 'lokasiIndex'])->name('lokasi.index');
            Route::get('/lokasi/create', [AbsensiController::class, 'lokasiCreate'])->name('lokasi.create');
            Route::post('/lokasi', [AbsensiController::class, 'lokasiStore'])->name('lokasi.store');
            Route::get('/lokasi/{lokasi}/edit', [AbsensiController::class, 'lokasiEdit'])->name('lokasi.edit');
            Route::put('/lokasi/{lokasi}', [AbsensiController::class, 'lokasiUpdate'])->name('lokasi.update');
            Route::delete('/lokasi/{lokasi}', [AbsensiController::class, 'lokasiDestroy'])->name('lokasi.destroy');
            Route::get('/pengaturan', [PengaturanAbsensiController::class, 'index'])->name('pengaturan.index');
            Route::put('/pengaturan', [PengaturanAbsensiController::class, 'update'])->name('pengaturan.update');
        });

        // Penghapusan pendaftar, gelombang & biaya, serta penunjukan panitia: khusus Admin
        Route::delete('/pmb/{id}/hapus', [PmbAdminController::class, 'destroy'])->name('pmb.destroy');

        Route::get('/pmb-panitia', [\App\Http\Controllers\Admin\PmbPanitiaController::class, 'index'])->name('pmb-panitia.index');
        Route::post('/pmb-panitia', [\App\Http\Controllers\Admin\PmbPanitiaController::class, 'store'])->name('pmb-panitia.store');
        Route::patch('/pmb-panitia/{panitia}', [\App\Http\Controllers\Admin\PmbPanitiaController::class, 'update'])->name('pmb-panitia.update');
        Route::delete('/pmb-panitia/{panitia}', [\App\Http\Controllers\Admin\PmbPanitiaController::class, 'destroy'])->name('pmb-panitia.destroy');
        Route::post('/pmb-panitia/tutup', [\App\Http\Controllers\Admin\PmbPanitiaController::class, 'tutup'])->name('pmb-panitia.tutup');
        Route::post('/pmb-panitia/buka', [\App\Http\Controllers\Admin\PmbPanitiaController::class, 'buka'])->name('pmb-panitia.buka');

        Route::resource('pmb-periods', PmbPeriodController::class)->except(['show']);
        Route::patch('/pmb-periods/{pmbPeriod}/set-active', [PmbPeriodController::class, 'setActive'])->name('pmb-periods.set-active');

        Route::resource('fakultas', FakultasController::class)->except(['create', 'show', 'edit']);
        Route::resource('mahasiswa', MahasiswaController::class);
        Route::resource('program-studi', ProgramStudiController::class)->except(['show']);
        Route::resource('kurikulum', KurikulumController::class)->except(['show']);
        Route::patch('/kurikulum/{kurikulum}/set-active', [KurikulumController::class, 'setActive'])->name('kurikulum.setActive');
        Route::resource('mata-kuliah', MataKuliahController::class)->except(['show']);
        Route::resource('dosen', DosenController::class)->except(['show']);
        
        Route::resource('tahun-akademik', TahunAkademikController::class)->except(['show']);
        // Impor kalender akademik (Excel / tempel tabel / poster): pratinjau dulu, simpan, bisa dibatalkan
        Route::prefix('kalender/impor')->name('kalender.impor.')->controller(\App\Http\Controllers\Admin\KalenderImporController::class)->group(function () {
            Route::get('/', 'form')->name('form');
            Route::get('/template', 'template')->name('template');
            Route::post('/pratinjau', 'pratinjau')->middleware('throttle:20,1')->name('pratinjau');
            Route::post('/simpan', 'simpan')->name('simpan');
            Route::post('/{impor}/batalkan', 'batalkan')->name('batalkan');
        });
        Route::resource('kalender', KalenderController::class)->except(['show']);
        // Pengingat kelengkapan data (ikon "!" di atas chatbot) — periksa ulang tanpa menunggu cache 10 menit
        Route::post('/kelengkapan-data/segarkan', function () {
            app(\App\Services\KelengkapanDataService::class)->ringkasan(true);
            return back()->with('success', 'Pengingat kelengkapan data sudah diperiksa ulang.');
        })->name('kelengkapan.segarkan');
        
        Route::resource('user', UserController::class)->except(['create', 'store', 'show']);
        Route::get('/nilai', [NilaiController::class, 'index'])->name('nilai.index');
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::get('/aturan-perhitungan', fn () => view('admin.aturan.index', ['aturan' => \App\Support\InfoAturan::semua()]))->name('aturan.index');
        Route::post('/pengaturan', [PengaturanController::class, 'store'])->name('pengaturan.store');

        // =========================================================================
        // RUTE PUSAT SINKRONISASI NEO FEEDER PDDIKTI & BACKUP DATABASE SQL
        // =========================================================================
        Route::get('/feeder', [FeederExportController::class, 'index'])->name('feeder.index');
        Route::get('/feeder/export/{kategori}', [FeederExportController::class, 'exportCsv'])->name('feeder.export');
        Route::get('/feeder/backup-sql', [FeederExportController::class, 'backupDatabaseSql'])->name('feeder.backup-sql');

        Route::patch('/tahun-akademik/{tahunAkademik}/set-active', [TahunAkademikController::class, 'setActive'])->name('tahun-akademik.set-active');
    });
});

Route::get('/dosen/{dosen:nidn}', [DosenProfileController::class, 'show'])->name('dosen.public.show');

// Rute autentikasi (lupa password, verifikasi email, dsb.) WAJIB didaftarkan sebelum rute slug pengumuman
// di bawah. Rute satu-segmen '/{pengumuman}' menangkap semua URL yang belum terdaftar, termasuk /forgot-password.
require __DIR__.'/auth.php';

// Rute penangkap slug berita publik — harus selalu paling akhir.
Route::get('/{pengumuman}', [PublicController::class, 'showPengumuman'])->name('pengumuman.public.show');