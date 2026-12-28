<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Database\Seeders\Identity\DemoUserSeeder;
use Database\Seeders\Identity\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Bukti pola seeder Modul 01 §5.2 di dokumen: idempotent, aditif,
 * super-admin lewat Gate::before, DemoUserSeeder menolak production.
 */
class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_permission_seeder_is_idempotent(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->assertSame(12, Role::count());
        $this->assertSame(
            ['dashboard.view', 'users.assign-role'],
            Permission::query()->orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_every_portal_role_has_dashboard_view_and_only_admins_assign_roles(): void
    {
        $this->seed(RolePermissionSeeder::class);

        foreach (Role::all() as $role) {
            $this->assertTrue(
                $role->hasPermissionTo('dashboard.view'),
                "Role {$role->name} harus memiliki dashboard.view.",
            );
        }

        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('users.assign-role'));
        $this->assertTrue(Role::findByName('koordinator')->hasPermissionTo('users.assign-role'));
        $this->assertFalse(Role::findByName('guru')->hasPermissionTo('users.assign-role'));
        $this->assertFalse(Role::findByName('siswa')->hasPermissionTo('users.assign-role'));
    }

    public function test_rerunning_core_seeder_does_not_strip_other_context_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);

        // Simulasi permission konteks lain (mis. Modul 04 QuestionBank)
        // yang sudah menempel pada role yang sama:
        $permission = Permission::firstOrCreate(['name' => 'questions.create', 'guard_name' => 'web']);
        Role::findByName('guru')->givePermissionTo($permission);

        // Menjalankan ulang seeder inti tidak boleh menghapusnya (aditif):
        $this->seed(RolePermissionSeeder::class);

        $this->assertTrue(Role::findByName('guru')->hasPermissionTo('questions.create'));
    }

    public function test_super_admin_bypasses_every_permission_via_gate_without_direct_grants(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->superAdmin()->create();

        // Lewat Gate: lolos untuk permission apa pun, termasuk yang
        // belum terdaftar sama sekali.
        $this->assertTrue($superAdmin->can('users.assign-role'));
        $this->assertTrue($superAdmin->can('permission.yang.belum.ada'));

        // Role super-admin sendiri hanya memegang dashboard.view
        // (pemberian umum seeder) — bukan users.assign-role; hak penuhnya
        // murni dari Gate::before, bukan dari stempel permission.
        $rolePermissions = Role::findByName('super-admin')->permissions->pluck('name')->all();
        $this->assertSame(['dashboard.view'], $rolePermissions);
    }

    public function test_demo_user_seeder_creates_one_user_per_role(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(DemoUserSeeder::class);

        $this->assertSame(12, User::count());

        foreach ([
            'super-admin@garudacerdas.test' => 'super-admin',
            'guru@garudacerdas.test' => 'guru',
            'siswa@garudacerdas.test' => 'siswa',
            'bendahara@garudacerdas.test' => 'bendahara',
        ] as $email => $role) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertTrue($user->hasRole($role), "{$email} harus berperan {$role}.");
        }
    }

    public function test_demo_user_seeder_refuses_to_run_in_production(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->app->detectEnvironment(fn (): string => 'production');

        (new DemoUserSeeder)->run();

        $this->assertSame(0, User::count());
    }
}
