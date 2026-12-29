<?php

use App\Models\User;
use Database\Seeders\Identity\RolePermissionSeeder;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('redirects dashboard guests to login', function () {
    $this->get('/dasbor')->assertRedirect(route('login'));
});

it('rejects direct dashboard access without permission', function (string $path) {
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
})->with(['/dasbor', '/dashboard']);

it('shares the dashboard permissions through Gate', function (string $state, string $role, bool $mayAssignRoles) {
    $this->seed(RolePermissionSeeder::class);
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->get('/dasbor')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('identity/dashboard')
            ->where('auth.user.id', $user->id)
            ->where('auth.user.roles', [$role])
            ->missing('auth.user.password')
            ->missing('auth.user.two_factor_secret')
            ->where('auth.can', ['dashboard.view' => true, 'users.assign-role' => $mayAssignRoles]));
})->with([
    ['siswa', 'siswa', false],
    ['admin', 'admin', true],
    ['superAdmin', 'super-admin', true],
]);

it('preserves email verification before opening the dashboard', function () {
    $this->seed(RolePermissionSeeder::class);
    $user = User::factory()->siswa()->unverified()->create();

    $this->actingAs($user)->get('/dasbor')->assertRedirect(route('verification.notice'));
});

it('redirects authorized users from the starter dashboard URL', function () {
    $this->seed(RolePermissionSeeder::class);

    $this->actingAs(User::factory()->siswa()->create())
        ->get('/dashboard')->assertRedirect('/dasbor');
});

it('blocks a student opening a teacher-only URL directly', function () {
    $this->seed(RolePermissionSeeder::class);
    $permission = Permission::create(['name' => 'questions.create', 'guard_name' => 'web']);
    Role::findByName('guru', 'web')->givePermissionTo($permission);

    Route::get('/bank-soal/ringkasan', fn () => response()->noContent())
        ->middleware(['web', 'auth', 'can:questions.create']);

    $this->actingAs(User::factory()->siswa()->create())
        ->get('/bank-soal/ringkasan')->assertForbidden();

    $this->actingAs(User::factory()->guru()->create())
        ->get('/bank-soal/ringkasan')->assertNoContent();
});
