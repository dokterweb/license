<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LicenseApiController;

/*
|--------------------------------------------------------------------------
| Public License Activation
|--------------------------------------------------------------------------
| Menggunakan Google ID Token dan License Key.
| Tidak menggunakan HMAC karena dipanggil dari halaman browser.
*/
Route::post('/license/activate', [
    LicenseApiController::class,
    'activate'
])->middleware('throttle:5,1');

Route::post('/license/activation-status', [
    LicenseApiController::class,
    'checkActivationStatus'
])->middleware('throttle:30,1');
/*
|--------------------------------------------------------------------------
| Internal Apps Script API
|--------------------------------------------------------------------------
| Semua endpoint di sini wajib menggunakan HMAC signature.
*/
Route::middleware('hpp.signature')
    ->prefix('license')
    ->group(function () {

        Route::post('/ping', [
            LicenseApiController::class,
            'ping'
        ]);

        Route::post('/validate', [
            LicenseApiController::class,
            'validateLicense'
        ]);

        Route::post('/session', [
            LicenseApiController::class,
            'createSession'
        ]);

        Route::post('/redeem-ticket', [
            LicenseApiController::class,
            'redeemActivationTicket'
        ]);
        
        // Menyelesaikan aktivasi dan menyimpan Spreadsheet ID
        Route::post('/complete-activation', [LicenseApiController::class, 'completeActivation']);
        
        
    });