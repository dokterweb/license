<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LicenseController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');
});

Route::middleware('auth')->group(function () {

    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/licenses', [LicenseController::class, 'index'])->name('licenses.index');
    Route::get('/licenses/create', [LicenseController::class, 'create'])->name('licenses.create');
    Route::post('/licenses', [LicenseController::class, 'store'])->name('licenses.store');
    Route::get('/licenses/{license}/generated', [LicenseController::class,'showGeneratedKey'])->name('licenses.show-key');
    Route::get('/licenses/{license}', [LicenseController::class, 'show'])->name('licenses.show');
    Route::patch('/licenses/{license}/suspend', [LicenseController::class, 'suspend'])->name('licenses.suspend');
    Route::patch('/licenses/{license}/reactivate', [LicenseController::class, 'reactivate'])->name('licenses.reactivate');
    Route::patch('/licenses/{license}/revoke', [LicenseController::class, 'revoke'])->name('licenses.revoke');
    Route::patch('/licenses/{license}/reset-device',[LicenseController::class, 'resetDevice'])->name('licenses.reset-device');
    Route::patch('/licenses/{license}/devices/{device}/release',[LicenseController::class, 'releaseDevice'])->name('licenses.release-device');
});

Route::get('/activate', function () {
    return view('activation');
})->name('activation');

Route::prefix('buyer')->name('buyer.')->group(function () {
    Route::get('/google-login', [AuthController::class, 'showBuyerLogin'])
        ->name('google-login');

    Route::post('/google-callback', [AuthController::class, 'buyerGoogleCallback'])
        ->name('google-callback');
});