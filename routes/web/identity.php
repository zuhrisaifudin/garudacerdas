<?php

use App\Http\Controllers\Identity\SessionController;
use Illuminate\Support\Facades\Route;

/*
 * Route web konteks Identity (Modul 01) — didaftarkan dari routes/web.php
 * dengan `require __DIR__.'/web/identity.php';` di akhir berkas itu.
 *
 * Nama route sengaja `identity.dashboard`: starter kit sudah memiliki
 * route bernama `dashboard` (GET /dashboard, grup auth+verified) dan
 * helper Wayfinder-nya — Modul 01 tidak menabraknya (keputusan D3
 * dokumen development phase).
 */
Route::middleware('auth')->group(function () {
    Route::get('/dasbor', SessionController::class)
        ->middleware('can:dashboard.view')
        ->name('identity.dashboard');
});
