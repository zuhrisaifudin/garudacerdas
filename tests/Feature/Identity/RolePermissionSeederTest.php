<?php

use App\Models\User;
use Database\Seeders\Identity\DemoUserSeeder;
use Database\Seeders\Identity\RolePermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/*
 * Bukti pola seeder Modul 01 §5.2 (gaya Pest): idempotent, aditif,
 * super-admin lewat Gate::before, DemoUserSeeder menolak production.
 * RefreshDatabase sudah dipasang tests/Pest.php untuk tests/Feature.
 */

it('seeds idempotently: twice gives the same 12 roles and 2 core permissions', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    expect(Role::count())->toBe(12)
        ->and(
            Permission::query()->orderBy('name')->pluck('name')->all()
        )->toBe(['dashboard.view', 'users.assign-role']);
});

it('gives dashboard.view to every portal role and users.assign-role only to admin roles', function () {
    $this->seed(RolePermissionSeeder::class);

    foreach (Role::all() as $role) {
        expect($role->hasPermissionTo('dashboard.view'))
            ->toBeTrue("Role {$role->name} harus memiliki dashboard.view.");
    }

    expect(Role::findByName('admin')->hasPermissionTo('users.assign-role'))->toBeTrue()
        ->and(Role::findByName('koordinator')->hasPermissionTo('users.assign-role'))->toBeTrue()
        ->and(Role::findByName('guru')->hasPermissionTo('users.assign-role'))->toBeFalse()
        ->and(Role::findByName('siswa')->hasPermissionTo('users.assign-role'))->toBeFalse();
});

it('does not strip other-context permissions when the core seeder reruns', function () {
    $this->seed(RolePermissionSeeder::class);

    // Simulasi permission konteks lain (mis. Modul 04 QuestionBank)
    // yang sudah menempel pada role yang sama:
    $permission = Permission::firstOrCreate(['name' => 'questions.create', 'guard_name' => 'web']);
    Role::findByName('guru')->givePermissionTo($permission);

    // Menjalankan ulang seeder inti tidak boleh menghapusnya (aditif):
    $this->seed(RolePermissionSeeder::class);

    expect(Role::findByName('guru')->hasPermissionTo('questions.create'))->toBeTrue();
});

it('lets super-admin bypass every permission via Gate without direct grants', function () {
    $this->seed(RolePermissionSeeder::class);

    $superAdmin = User::factory()->superAdmin()->create();

    // Lewat Gate: lolos untuk permission apa pun, termasuk yang
    // belum terdaftar sama sekali.
    expect($superAdmin->can('users.assign-role'))->toBeTrue()
        ->and($superAdmin->can('permission.yang.belum.ada'))->toBeTrue();

    // Role super-admin sendiri hanya memegang dashboard.view
    // (pemberian umum seeder) — bukan users.assign-role; hak penuhnya
    // murni dari Gate::before, bukan dari stempel permission.
    $rolePermissions = Role::findByName('super-admin')->permissions->pluck('name')->all();
    expect($rolePermissions)->toBe(['dashboard.view']);
});

it('creates exactly one demo user per role', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoUserSeeder::class);

    expect(User::count())->toBe(12);

    foreach ([
        'super-admin@garudacerdas.test' => 'super-admin',
        'guru@garudacerdas.test' => 'guru',
        'siswa@garudacerdas.test' => 'siswa',
        'bendahara@garudacerdas.test' => 'bendahara',
    ] as $email => $role) {
        $user = User::where('email', $email)->firstOrFail();

        expect($user->hasRole($role))->toBeTrue("{$email} harus berperan {$role}.");
    }
});

it('refuses to create demo users in production', function () {
    $this->seed(RolePermissionSeeder::class);

    $this->app->detectEnvironment(static fn (): string => 'production');

    (new DemoUserSeeder)->run();

    expect(User::count())->toBe(0);
});
