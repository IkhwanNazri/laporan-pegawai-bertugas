<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
// use App\Http\Controllers\JadualController;
use App\Http\Controllers\JadualPkaController;
use App\Http\Controllers\JadualCetakController;
// use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanUserController;
// use App\Http\Controllers\PkaLaporanController;
use App\Http\Controllers\LaporanPkaController;
use App\Http\Controllers\Admin\BahagianController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\LantikanController;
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

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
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

        // Peti masuk e-mel
        Route::get('/email', [EmailController::class, 'indexUser'])->name('email.index');
        Route::get('/email/{id}/papar', [EmailController::class, 'papar'])->name('email.papar');

        Route::patch('/laporan/{id}/hantar-pka', [LaporanUserController::class, 'hantarKePka'])->name('laporan.hantar_pka');

        // DIBETULKAN: Tukar kepada 'laporan.update_ulasan' supaya menjadi 'user.laporan.update_ulasan'
        Route::patch('/laporan/{id}/update-ulasan', [LaporanUserController::class, 'updateUlasan'])->name('laporan.update_ulasan');

        // MESTI LETAK RESOURCE DI BAWAH SEKALI
        Route::resource('/laporan', LaporanUserController::class);
});


// ==========================================
// 2. PEGAWAI KESELAMATAN ARAS (PKA)
// ==========================================
Route::middleware(['auth', 'role:pegawai_keselamatan_aras'])
    ->prefix('pka') // URL akan jadi /pka/jadual
    ->name('pka.')  // Route akan jadi pka.jadual.index
    ->group(function () {

        // Pengurusan Jadual
        // Route::get('/jadual-pka', [JadualPkaController::class, 'jadualPka'])->name('jadual.pka.index');
        Route::get('/jadual', [JadualPkaController::class, 'index'])->name('jadual.index');
        Route::get('/jadual/harian', [JadualPkaController::class, 'harian'])->name('jadual.harian');
        Route::get('/jadual/mingguan', [JadualPkaController::class, 'mingguan'])->name('jadual.mingguan');
         Route::get('/jadual/pilihan', [JadualPkaController::class, 'pilihan'])->name('jadual.pilihan');

        // Lihat & eksport PDF (format Lampiran A/B garis panduan)
        Route::get('/jadual/cetak', [JadualCetakController::class, 'index'])->name('jadual.cetak');
        Route::get('/jadual/cetak/pratonton', [JadualCetakController::class, 'pratonton'])->name('jadual.cetak.pratonton');
        Route::get('/jadual/cetak/pdf', [JadualCetakController::class, 'pdf'])->name('jadual.cetak.pdf');

        // Tindakan pukal & peringatan e-mel
        Route::post('/jadual/{id}/reminder', [JadualPkaController::class, 'reminder'])->name('jadual.reminder');
        Route::post('/jadual/bulk-delete', [JadualPkaController::class, 'bulkDelete'])->name('jadual.bulk-delete');
        Route::post('/jadual/bulk-email', [JadualPkaController::class, 'bulkEmail'])->name('jadual.bulk-email');

        Route::resource('jadual', JadualPkaController::class)->except(['index']);

    //     Route::resource('jadual', JadualPkaController::class)->except(['index']);
    //     Route::post('/notifications/mark-as-read', function () {
    //     auth()->user()->unreadNotifications->markAsRead();
    //     return redirect()->back();
    // })->name('notifications.read');

        // view laporan
        Route::get('/laporan', [LaporanPkaController::class, 'index'])->name('laporan.index');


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

});





// ==========================================
// 4. SUPERADMIN
// ==========================================
Route::middleware(['auth', 'role:superadmin'])
    ->prefix('admin') // URL akan jadi /admin/pengguna
    ->name('admin.')  // Route akan jadi admin.pengguna.index
    ->group(function () {

        Route::post('/pengguna/{pengguna}/reset-kata-laluan', [UserController::class, 'resetKataLaluan'])->name('pengguna.reset-kata-laluan');
        Route::resource('pengguna', UserController::class);
        Route::resource('bahagian', BahagianController::class);

        // Jejak audit (baca sahaja)
        Route::get('/log-audit', [LogAuditController::class, 'index'])->name('log-audit.index');


});

// ==========================================
// 5. LANTIKAN: Superadmin (PPKJ & PKA), Admin (PKA sahaja: disemak dalam LantikanController)
// ==========================================
Route::middleware(['auth', 'role:superadmin,admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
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
});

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
