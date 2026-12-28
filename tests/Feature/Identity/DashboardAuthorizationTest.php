<?php

use App\Models\User;
use Database\Seeders\Identity\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

/*
 * Kriteria selesai Modul 01 (gaya Pest mengikuti starter kit):
 * tamu -> login; tanpa izin -> 403 pada akses langsung URL;
 * berizin -> dasbor dengan props auth.can.
 * RefreshDatabase sudah dipasang tests/Pest.php untuk tests/Feature.
 */

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('redirects guests from /dasbor to login', function () {
    $this->get('/dasbor')->assertRedirect('/login');
});

it('forbids direct-url access for a logged-in user without dashboard.view', function () {
    // Akun login tanpa role/permission apa pun (mis. hasil register Fortify).
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dasbor')
        ->assertForbidden();
});

it('shows the dashboard with can props to a permitted student', function () {
    $student = User::factory()->siswa()->create();

    $this->actingAs($student)
        ->get('/dasbor')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('identity/dashboard')
            ->where('auth.user.email', $student->email)
            ->where('auth.user.roles', ['siswa'])
            ->where('auth.can.dashboard.view', true)
            ->where('auth.can.users.assign-role', false)
        );
});

it('checks the permission, not the role name', function () {
    // Guru yang permission dashboard.view-nya dicabut dari role-nya
    // harus tetap 403 — yang diperiksa permission, bukan nama role.
    $teacher = User::factory()->guru()->create();

    Role::findByName('guru')->revokePermissionTo('dashboard.view');

    $this->actingAs($teacher)
        ->get('/dasbor')
        ->assertForbidden();
});

it('also opens the dashboard for a wali', function () {
    $guardian = User::factory()->wali()->create();

    $this->actingAs($guardian)
        ->get('/dasbor')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('identity/dashboard')
            ->where('auth.user.roles', ['wali'])
            ->where('auth.can.dashboard.view', true)
        );
});
