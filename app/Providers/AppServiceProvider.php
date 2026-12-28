<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Super-admin (anjuran Spatie v8): satu aturan Gate::before membuat
     * role `super-admin` lolos pada setiap pemeriksaan yang melewati Gate
     * (middleware `can:`, $user->can(), Policy) tanpa permission langsung.
     * Wajib mengembalikan null (bukan false) untuk pengguna lain agar
     * Policy normal tetap berjalan.
     *
     * CATATAN PENGGABUNGAN: bila AppServiceProvider hasil starter kit
     * sudah berisi logika boot() lain, gabungkan metode ini ke dalamnya —
     * jangan menimpa isi starter begitu saja.
     */
    public function boot(): void
    {
        Gate::before(static function ($user, string $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });
    }
}
