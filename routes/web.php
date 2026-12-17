<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\JadualPkaController;
use App\Http\Controllers\JadualCetakController;

use App\Http\Controllers\LaporanUserController;

use App\Http\Controllers\LaporanPkaController;
use App\Http\Controllers\Admin\BahagianController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\LantikanController;
use App\Http\Controllers\SuratLantikanController;
use App\Http\Controllers\Admin\TemplatSuratController;
use App\Http\Controllers\Admin\LogAuditController;
use App\Http\Controllers\JadualUserController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\ppkj\PengesahanController as PpkjPengesahanController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Notifications\Messages\MailMessage;
use Inertia\Inertia;

// ==========================================
// LALUAN UMUM & AUTH
// ==========================================
Route::get('/', function () {
    return redirect()->route('login');
});

Route::post('/dashboard/susunan', [\App\Http\Controllers\DashboardController::class, 'simpanSusunan'])
    ->middleware('auth')->name('dashboard.susunan');

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Pengurusan jadual hanya untuk PKA: lihat kumpulan /pka di bawah
    Route::post('/notifications/mark-as-read', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return redirect()->back();
    })->name('notifications.read');
});


// ==========================================
// 1. PEGAWAI BERTUGAS (USER)
// ==========================================
Route::middleware(['auth', 'role:pegawai_bertugas'])
    ->prefix('user') // URL akan jadi /user/laporan
    ->name('user.')  // Awalan nama automatik: 'user.'
    ->group(function () {

        Route::get('/laporan/laporanb', [LaporanUserController::class, 'laporanb'])->name('laporan.laporanb');
        Route::get('/laporan/mobile', [LaporanUserController::class, 'mobile'])->name('laporan.mobile');
        Route::get('/jadual', [JadualUserController::class, 'index'])->name('jadual.index');
        Route::patch('/jadual/{id}/pengganti', [JadualUserController::class, 'pilihPengganti'])->name('jadual.pengganti');

        // Peti masuk e-mel
        Route::get('/email', [EmailController::class, 'indexUser'])->name('email.index');
        Route::get('/email/{id}/papar', [EmailController::class, 'papar'])->name('email.papar');

        Route::patch('/laporan/{id}/hantar-pka', [LaporanUserController::class, 'hantarKePka'])->name('laporan.hantar_pka');

        // MESTI LETAK RESOURCE DI BAWAH SEKALI
        Route::resource('/laporan', LaporanUserController::class);
});


// ==========================================
// 2. PEGAWAI KESELAMATAN ARAS (PKA)
// ==========================================
// Senarai jadual & laporan (baca sahaja untuk Admin/Superadmin: lihat semua aras).
// Skop data ditentukan oleh scopeSkopPka (PKA = aras sendiri; Admin/Superadmin = semua).
Route::middleware(['auth', 'role:pegawai_keselamatan_aras,admin,superadmin'])
    ->prefix('pka')->name('pka.')
    ->group(function () {
        Route::get('/jadual', [JadualPkaController::class, 'index'])->name('jadual.index');
        Route::get('/jadual/cetak', [JadualCetakController::class, 'index'])->name('jadual.cetak');
        Route::get('/jadual/cetak/pratonton', [JadualCetakController::class, 'pratonton'])->name('jadual.cetak.pratonton');
        Route::get('/jadual/cetak/pdf', [JadualCetakController::class, 'pdf'])->name('jadual.cetak.pdf');
        Route::get('/laporan', [LaporanPkaController::class, 'index'])->name('laporan.index');
    });

// Eksport Excel senarai laporan: Admin/Superadmin sahaja
Route::middleware(['auth', 'role:superadmin,admin'])
    ->get('/pka/laporan/eksport', [LaporanPkaController::class, 'eksport'])
    ->name('pka.laporan.eksport');

Route::middleware(['auth', 'role:pegawai_keselamatan_aras'])
    ->prefix('pka') // URL akan jadi /pka/jadual
    ->name('pka.')  // Route akan jadi pka.jadual.index
    ->group(function () {

        // Pengurusan Jadual
        // Route::get('/jadual-pka', [JadualPkaController::class, 'jadualPka'])->name('jadual.pka.index');
        Route::get('/jadual/harian', [JadualPkaController::class, 'harian'])->name('jadual.harian');
        Route::get('/jadual/mingguan', [JadualPkaController::class, 'mingguan'])->name('jadual.mingguan');
         Route::get('/jadual/pilihan', [JadualPkaController::class, 'pilihan'])->name('jadual.pilihan');

        // Tindakan pukal & peringatan e-mel
        Route::post('/jadual/{id}/reminder', [JadualPkaController::class, 'reminder'])->name('jadual.reminder');
        Route::post('/jadual/bulk-delete', [JadualPkaController::class, 'bulkDelete'])->name('jadual.bulk-delete');
        Route::post('/jadual/bulk-email', [JadualPkaController::class, 'bulkEmail'])->name('jadual.bulk-email');

        Route::resource('jadual', JadualPkaController::class)->except(['index']);



        // view laporan
        Route::post('/laporan/bulk-delete', [LaporanPkaController::class, 'bulkDelete'])->name('laporan.bulk-delete');
        Route::patch('/laporan/{id}', [LaporanPkaController::class, 'update'])->name('laporan.update');
        Route::delete('/laporan/{id}', [LaporanPkaController::class, 'destroy'])->name('laporan.destroy');


        // Pengesahan Laporan PKA
        Route::get('/pengesahan-laporan', [LaporanPkaController::class, 'senaraiPengesahan'])->name('pengesahan.index');
        Route::put('/pengesahan-laporan/{id}', [LaporanPkaController::class, 'sahkanLaporan'])->name('pengesahan.sahkan');
        Route::patch('/pengesahan-laporan/{id}/selesai', [LaporanPkaController::class, 'selesaikanLaporan'])->name('pengesahan.selesai');

        // Tindakan Laporan PKA
        Route::patch('/laporan/{id}/hantar-ppkj', [LaporanPkaController::class, 'hantarKePPKJ'])->name('laporan.hantar');
        Route::patch('/laporan/{id}/selesai', [LaporanPkaController::class, 'selesaikanLaporan'])->name('laporan.selesai');

});


// ==========================================
// 3. PENOLONG PEGAWAI KESELAMATAN JABATAN (PPKJ)
// ==========================================
Route::middleware(['auth', 'role:penolong_pegawai_keselamatan_jabatan'])
    ->prefix('ppkj') // URL akan jadi /ppkj/pengesahan
    ->name('ppkj.')  // Route akan jadi ppkj.pengesahan.index
    ->group(function () {

        Route::get('/pengesahan', [PpkjPengesahanController::class, 'index'])->name('pengesahan.index');
        Route::post('/pengesahan/{id}', [PpkjPengesahanController::class, 'sahkan'])->name('pengesahan.sahkan');


        Route::get('/isu', [PpkjPengesahanController::class, 'isu'])->name('isu.index');

        // Demo SPB 9/12/2026 perkara 2a: PPKJ sediakan templat surat lantikan PKA bahagian sendiri
        Route::patch('/templat-surat/{templat}/aktifkan', [TemplatSuratController::class, 'aktifkan'])->name('templat-surat.aktifkan');
        Route::get('/templat-surat/{templat}/pratonton', [TemplatSuratController::class, 'pratonton'])->name('templat-surat.pratonton');
        Route::resource('templat-surat', TemplatSuratController::class)
            ->parameters(['templat-surat' => 'templat'])->except(['show']);

});





// ==========================================
// 4. SUPERADMIN
// ==========================================
Route::middleware(['auth', 'role:superadmin'])
    ->prefix('admin') // URL akan jadi /admin/pengguna
    ->name('admin.')  // Route akan jadi admin.pengguna.index
    ->group(function () {


        // Jejak audit (baca sahaja)
        Route::get('/log-audit', [LogAuditController::class, 'index'])->name('log-audit.index');

        // Papan nota tugasan (sticky note)
        Route::get('/nota-tugasan', [\App\Http\Controllers\Admin\NotaTugasanController::class, 'index'])->name('nota-tugasan.index');
        Route::post('/nota-tugasan', [\App\Http\Controllers\Admin\NotaTugasanController::class, 'store'])->name('nota-tugasan.store');
        Route::patch('/nota-tugasan/{nota}', [\App\Http\Controllers\Admin\NotaTugasanController::class, 'update'])->name('nota-tugasan.update');
        Route::delete('/nota-tugasan/{nota}', [\App\Http\Controllers\Admin\NotaTugasanController::class, 'destroy'])->name('nota-tugasan.destroy');


});

// ==========================================
// 5. PENGGUNA & LANTIKAN: Superadmin dan Admin (PPKJ & PKA)
// ==========================================
Route::middleware(['auth', 'role:superadmin,admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::post('/pengguna/{pengguna}/reset-kata-laluan', [UserController::class, 'resetKataLaluan'])->name('pengguna.reset-kata-laluan');
        Route::patch('/pengguna/{pengguna}/peranan', [UserController::class, 'tukarPeranan'])->name('pengguna.peranan');
        Route::resource('pengguna', UserController::class)->only(['index', 'create', 'store', 'destroy']);
        Route::resource('bahagian', BahagianController::class)->only(['index', 'store', 'update', 'destroy']);

        // Pengecualian manual daripada jadual & laporan (halaman Lantikan)
        Route::post('/pengecualian', [LantikanController::class, 'kecualikan'])->name('pengecualian.store');
        Route::delete('/pengecualian/{nokp}', [LantikanController::class, 'batalKecuali'])->name('pengecualian.destroy');

        // Lantikan PPKJ / PKA (pilih pegawai dari DB personel ikut jawatan)
        Route::prefix('lantikan/{jenis}')
            ->whereIn('jenis', array_keys(LantikanController::JENIS))
            ->name('lantikan.')
            ->controller(LantikanController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::delete('/{user}', 'destroy')->name('destroy');
            });

        // Surat lantikan: Admin muat naik untuk pemegang lantikan
        Route::post('/lantikan/{jenis}/{user}/surat', [SuratLantikanController::class, 'muatNaikLantikan'])
            ->whereIn('jenis', array_keys(LantikanController::JENIS))
            ->name('lantikan.surat');
        Route::post('/lantikan/{jenis}/{user}/surat/jana', [SuratLantikanController::class, 'janaDariTemplat'])
            ->whereIn('jenis', array_keys(LantikanController::JENIS))
            ->name('lantikan.surat.jana');
        Route::delete('/lantikan/{jenis}/{user}/surat', [SuratLantikanController::class, 'padamLantikan'])
            ->whereIn('jenis', array_keys(LantikanController::JENIS))
            ->name('lantikan.surat.padam');
        Route::get('/lantikan/{jenis}/{user}/surat/pratonton', [SuratLantikanController::class, 'pratontonPegawai'])
            ->whereIn('jenis', array_keys(LantikanController::JENIS))
            ->name('lantikan.surat.pratonton');

        // Templat surat lantikan (CMS)
        Route::patch('/surat-lantikan/{templat}/aktifkan', [TemplatSuratController::class, 'aktifkan'])->name('surat-lantikan.aktifkan');
        Route::patch('/surat-lantikan/{templat}/no-rujukan', [TemplatSuratController::class, 'noRujukan'])->name('surat-lantikan.no-rujukan');
        Route::get('/surat-lantikan/{templat}/pratonton', [TemplatSuratController::class, 'pratonton'])->name('surat-lantikan.pratonton');
        Route::resource('surat-lantikan', TemplatSuratController::class)
            ->parameters(['surat-lantikan' => 'templat'])->except(['show']);
});

// Muat turun laporan (Demo SPB 9/12/2026 perkara 9): pematuhan jadual & laporan harian, ikut skop peranan
// Admin/Superadmin: pilih jenis laporan dahulu (Laporan Penuh / Pematuhan Jadual)
Route::middleware(['auth', 'role:superadmin,admin'])
    ->get('/laporan-admin', [\App\Http\Controllers\LaporanMuatTurunController::class, 'jenis'])
    ->name('laporan-admin.index');

Route::middleware(['auth', 'role:superadmin,admin,pegawai_keselamatan_aras,penolong_pegawai_keselamatan_jabatan'])
    ->prefix('muat-turun-laporan')->name('muat-turun.')
    ->controller(\App\Http\Controllers\LaporanMuatTurunController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/pematuhan', 'pematuhan')->name('pematuhan');
        Route::get('/harian', 'harian')->name('harian');
    });

// Tetapan (PKA & Admin): profil, kad tersuai papan pemuka, peringatan automatik
Route::middleware(['auth', 'role:pegawai_keselamatan_aras,admin'])
    ->prefix('tetapan')->name('tetapan.')
    ->controller(\App\Http\Controllers\TetapanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/kad', 'store')->name('kad.store');
        Route::patch('/kad/{kad}', 'update')->name('kad.update');
        Route::delete('/kad/{kad}', 'destroy')->name('kad.destroy');
        Route::patch('/kad/{kad}/pulih', 'pulih')->withTrashed()->name('kad.pulih');
        Route::delete('/kad/{kad}/kekal', 'padamKekal')->withTrashed()->name('kad.kekal');
        Route::patch('/peringatan', 'simpanPeringatan')->name('peringatan');
    });
// Pengurusan (Superadmin & Admin): bahagian, pengguna, lantikan PPKJ & PKA, surat lantikan.
// Seksyen dipilih melalui ?seksyen=bahagian|pengguna|lantikan|surat (&jenis=ppkj|pka untuk lantikan).
// Tindakan tambah/edit/padam dibuat melalui route /admin/... sedia ada (lihat seksyen 5).
Route::middleware(['auth', 'role:superadmin,admin'])
    ->prefix('pengurusan')->name('pengurusan.')
    ->controller(\App\Http\Controllers\PengurusanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
    });

// Surat lantikan: PKA / PPKJ lihat & muat naik pengesahan; muat turun (Admin atau pemilik)
Route::middleware(['auth', 'role:pegawai_keselamatan_aras,penolong_pegawai_keselamatan_jabatan'])
    ->controller(SuratLantikanController::class)->group(function () {
        Route::get('/surat-lantikan', 'index')->name('surat-lantikan.index');
        Route::post('/surat-lantikan/{surat}/pengesahan', 'muatNaikPengesahan')->name('surat-lantikan.pengesahan');
        Route::post('/surat-lantikan/{surat}/hantar', 'hantarKeAdmin')->name('surat-lantikan.hantar');
        Route::post('/surat-lantikan/{surat}/tandatangan', 'tandatanganAuto')->name('surat-lantikan.tandatangan');
    });
Route::middleware('auth')->get('/surat-lantikan/{surat}/muat-turun/{fail}', [SuratLantikanController::class, 'muatTurun'])
    ->name('surat-lantikan.muat-turun');
Route::middleware('auth')->get('/surat-lantikan/{surat}/lihat/{fail}', [SuratLantikanController::class, 'lihat'])
    ->name('surat-lantikan.lihat');

// Peti masuk e-mel (PKA & peranan lain). Pegawai Bertugas guna /user/email.
Route::middleware('auth')->controller(EmailController::class)->group(function () {
    Route::get('/pka/email-preview', 'index')->name('emails.preview');
    Route::get('/pka/email-raw/{id?}', 'papar')->name('emails.raw');
    Route::post('/email/tanda-dibaca', 'tandaSemuaDibaca')->name('emails.tanda_dibaca');
    Route::get('/notifikasi/terkini', 'terkini')->name('notifikasi.terkini');
    Route::post('/email/padam', 'padamBanyak')->name('emails.padam_banyak');
    Route::delete('/email/{id}', 'padam')->name('emails.padam');
});
require __DIR__.'/auth.php';
