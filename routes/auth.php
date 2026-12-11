<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\PengaktifanController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

// Di luar 'guest': jika browser masih log masuk akaun lain, sesi lama ditamatkan
// dahulu (AuthenticatedSessionController@store), bukan dihalakan ke dashboard akaun lama.
Route::post('login', [AuthenticatedSessionController::class, 'store']);

// Semak status akaun semasa menaip No. KP, aktifkan akaun (kata laluan dijana ke e-mel),
// dan lupa kata laluan (pautan e-mel bertandatangan, sekali guna)
Route::post('akaun/semak', [PengaktifanController::class, 'semak'])->middleware('throttle:30,1')->name('akaun.semak');
Route::post('akaun/aktif', [PengaktifanController::class, 'minta'])->name('akaun.aktif');
Route::get('akaun/salin/{user}', [PengaktifanController::class, 'salin'])->name('akaun.salin');
Route::get('akaun/tetapkan/{user}', [PengaktifanController::class, 'borang'])->name('akaun.tetapkan');
Route::post('akaun/tetapkan/{user}', [PengaktifanController::class, 'simpan'])->name('akaun.tetapkan.simpan');

Route::middleware('guest')->group(function () {
    // Pendaftaran awam ditutup: akaun dicipta automatik daripada rekod pegawai
    // semasa pengaktifan (pautan e-mel), atau oleh Superadmin / Lantikan.

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

// Buka /logout terus (muat semula / bookmark / sesi tamat): jangan papar ralat 405.
// Log keluar tetap perlu POST (elak log keluar paksa melalui pautan).
Route::get('logout', fn () => redirect(auth()->check() ? '/dashboard' : '/login'));
