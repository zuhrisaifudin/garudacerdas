<?php

use App\Models\User;
use Database\Seeders\Identity\DemoUserSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('seeds identity grants additively without duplicates', function () {
    $this->seed();
    $roles = Role::query()->where('guard_name', 'web')->orderBy('name')->get();

    expect($roles->pluck('name')->all())->toBe([
        'admin', 'ahli-mapel', 'bendahara', 'guru', 'koordinator', 'operator-sekolah',
        'proktor', 'psikolog', 'siswa', 'super-admin', 'tutor', 'wali',
    ]);
    expect(Permission::query()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all())
        ->toBe(['dashboard.view', 'users.assign-role']);
    $this->assertDatabaseCount('users', 0);

    Role::findByName('guru', 'web')->givePermissionTo(
        Permission::create(['name' => 'questions.create', 'guard_name' => 'web']),
    );

    $this->seed();

    $this->assertDatabaseCount('roles', 12);
    $this->assertDatabaseCount('permissions', 3);
    foreach ($roles as $role) {
        $expected = match ($role->name) {
            'super-admin' => [],
            'admin', 'koordinator' => ['dashboard.view', 'users.assign-role'],
            'guru' => ['dashboard.view', 'questions.create'],
            default => ['dashboard.view'],
        };

        expect($role->permissions()->orderBy('name')->pluck('name')->all())->toBe($expected);
    }
});

it('seeds one verified demo account per role when explicitly requested', function () {
    $this->seed(DemoUserSeeder::class);
    $this->seed(DemoUserSeeder::class);

    $this->assertDatabaseCount('users', 12);
    foreach (Role::all() as $role) {
        $user = User::query()->where('email', $role->name.'@garudacerdas.test')->sole();

        expect($user->getRoleNames()->all())->toBe([$role->name]);
        expect($user->hasVerifiedEmail())->toBeTrue();
        expect(Hash::check('password', $user->password))->toBeTrue();
    }
});

it('does not create demo accounts in production', function () {
    $this->app->instance('env', 'production');

    $this->artisan('db:seed', ['--class' => DemoUserSeeder::class, '--force' => true])
        ->assertSuccessful();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('roles', 0);
});

it('does not repurpose an existing account at a demo address', function () {
    $user = User::factory()->create([
        'email' => 'super-admin@garudacerdas.test',
        'name' => 'Existing account',
        'password' => 'existing-password',
    ]);

    expect(fn () => $this->seed(DemoUserSeeder::class))->toThrow(RuntimeException::class);

    $user->refresh();
    expect($user->name)->toBe('Existing account');
    expect(Hash::check('existing-password', $user->password))->toBeTrue();
    expect($user->getRoleNames()->all())->toBe([]);
    $this->assertDatabaseCount('users', 1);
});
