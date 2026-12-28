<?php

namespace App\Providers;

use App\Application\Identity\Contracts\PermissionProvider;
use App\Domain\Identity\UserRepository;
use App\Infrastructure\Identity\Auth\SpatiePermissionProvider;
use App\Infrastructure\Identity\Database\EloquentUserRepository;
use App\Models\User;
use App\Policies\Identity\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Binding kontrak Identity ke implementasinya dan pendaftaran
 * UserPolicy. Policy berada di sub-namespace App\Policies\Identity,
 * yang tidak ditemukan penemuan-otomatis Policy Laravel untuk
 * App\Models\User — karena itu didaftarkan eksplisit ke Gate.
 *
 * Terdaftar di bootstrap/providers.php di samping provider starter
 * (AppServiceProvider, FortifyServiceProvider).
 */
class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepository::class, EloquentUserRepository::class);
        $this->app->bind(PermissionProvider::class, SpatiePermissionProvider::class);
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
    }
}
