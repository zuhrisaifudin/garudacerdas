<?php

use App\Http\Controllers\Identity\SessionController;
use Illuminate\Support\Facades\Route;

/*
 * Route web konteks Identity — didaftarkan dari routes/web.php dengan:
 *
 *     require __DIR__.'/web/identity.php';
 *
 * di akhir berkas itu (di dalam group web bawaan starter kit,
 * sehingga sesi, CSRF, dan error form ditangani group tersebut).
 * Berkas routes/web.php sendiri tidak disediakan di sini karena
 * isinya milik scaffold starter kit dan harus digabung manual.
 */
Route::middleware('auth')->group(function () {
    Route::get('/dasbor', SessionController::class)
        ->middleware('can:dashboard.view')
        ->name('dashboard');
});
