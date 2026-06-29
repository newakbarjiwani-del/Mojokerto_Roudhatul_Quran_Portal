<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Halaman login portal.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Area portal: hanya untuk pengguna yang sudah login.
Route::middleware('auth')->group(function () {
    Route::get('/', [PortalController::class, 'index'])->name('portal.dashboard');

    // Jembatan SSO menuju aplikasi Absensi.
    Route::get('/sso/absensi', [PortalController::class, 'absensiSso'])->name('portal.sso.absensi');
});
