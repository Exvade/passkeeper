<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SocialAuthController; // Pakai controller yang benar
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\AuthController; // Jika logout masih pakai ini

// 1. HALAMAN DEPAN (LOGIN)
Route::get('/', function () {
    return view('login'); // Pastikan file 'login.blade.php' ada
})->name('login');

Route::view('/privacy', 'privacy')->name('privacy');

// 2. AUTH GOOGLE (Login & Register)
Route::get('/auth/google/redirect', [SocialAuthController::class, 'redirectToProvider'])->name('auth.google');
Route::get('/auth/google/callback', [SocialAuthController::class, 'handleProviderCallback']);

// 3. LOGOUT
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');


// --- AREA YANG BUTUH LOGIN ---
Route::middleware('auth')->group(function () {

    // A. ROUTE PIN (TIDAK BOLEH KENA MIDDLEWARE PIN)
    // Supaya tidak looping (redirect berulang-ulang)
    
    // Verifikasi PIN (Lock Screen)
    Route::get('/locked', [PinController::class, 'showVerifyForm'])->name('pin.verify');
    Route::post('/locked', [PinController::class, 'verify'])->name('pin.check');

    Route::post('/lock', [PinController::class, 'lock'])->name('pin.lock');

    // Buat PIN Baru (Setup)
    Route::get('/setup-pin', [PinController::class, 'showSetupForm'])->name('pin.setup'); // Konsisten pakai .setup
    Route::post('/setup-pin', [PinController::class, 'setup'])->name('pin.store');

    // Lupa PIN: login Google ulang, lalu buat PIN baru
    Route::post('/forgot-pin', [SocialAuthController::class, 'redirectForPinReset'])->name('pin.forgot');
    Route::get('/reset-pin', [PinController::class, 'showResetForm'])->name('pin.reset');
    Route::post('/reset-pin', [PinController::class, 'reset'])->name('pin.reset.store');


    // B. ROUTE DASHBOARD (DILINDUNGI PIN)
    // Hanya bisa diakses kalau sudah login DAN sudah masukkan PIN
    Route::middleware('pin.verified')->group(function () {

        Route::get('/dashboard', [PasswordController::class, 'index'])->name('dashboard');

        // CRUD Password
        Route::patch('/passwords/move', [PasswordController::class, 'move'])->name('passwords.move');
        Route::post('/passwords', [PasswordController::class, 'store'])->name('passwords.store');
        Route::put('/passwords/{id}', [PasswordController::class, 'update'])->name('passwords.update');
        Route::delete('/passwords/{id}', [PasswordController::class, 'destroy'])->name('passwords.destroy');
        Route::get('/passwords/{id}/decrypt', [PasswordController::class, 'decrypt'])->name('passwords.decrypt');
        Route::patch('/passwords/{id}/favorite', [PasswordController::class, 'toggleFavorite'])->name('passwords.favorite');
        Route::post('/export', [PasswordController::class, 'export'])->name('passwords.export');

        Route::post('/keep-alive', [PinController::class, 'keepAlive'])->name('pin.keep-alive');

        // Hapus akun PassKeeper beserta semua datanya
        Route::get('/delete-account', [AccountController::class, 'showDeleteForm'])->name('account.delete');
        Route::delete('/delete-account', [AccountController::class, 'destroy'])->name('account.destroy');

        // Orang lain yang password-nya disimpan di akun ini
        Route::post('/people', [PersonController::class, 'store'])->name('people.store');
        Route::put('/people/{id}', [PersonController::class, 'update'])->name('people.update');
        Route::delete('/people/{id}', [PersonController::class, 'destroy'])->name('people.destroy');

        // Ganti PIN
        Route::get('/change-pin', [PinController::class, 'showChangeForm'])->name('pin.change');
        Route::put('/change-pin', [PinController::class, 'change'])->name('pin.update');

        // Hapus Akun Google (Unlink)
        Route::delete('/social-accounts/{id}', [SocialAccountController::class, 'destroy'])->name('social-accounts.destroy');
    });

});