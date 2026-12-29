<?php

use App\Http\Controllers\Identity\SessionController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:dashboard.view'])->group(function (): void {
    Route::get('/dasbor', SessionController::class)->name('dashboard');
    Route::get('/dashboard', fn (): RedirectResponse => to_route('dashboard'));
});
