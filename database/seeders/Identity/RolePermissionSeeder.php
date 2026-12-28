<?php

namespace Database\Seeders\Identity;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role & permission inti Identity (guard web) — pemilik daftar role kanonis.
 *
 * Pola (dokumen Modul 01 §3.8.1 & §5.2): idempotent (firstOrCreate pada
 * (name, guard_name)), cache Spatie dikosongkan sebelum dan sesudah,
 * pemberian permission aditif dengan givePermissionTo — tidak pernah
 * syncPermissions pada role bersama. Permission konteks lain ditambahkan
 * seeder konteksnya masing-masing di modul 03–16, mengikuti pola yang sama.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * 12 role inti portal — matriks kanonisnya dokumen Modul 01 §5.3.
     *
     * @var list<string>
     */
    private const ROLE_NAMES = [
        'super-admin', 'admin', 'koordinator', 'guru', 'ahli-mapel', 'psikolog',
        'siswa', 'wali', 'operator-sekolah', 'tutor', 'proktor', 'bendahara',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Permission inti Identity (guard web — satu-satunya guard portal).
        $dashboard = Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'users.assign-role', 'guard_name' => 'web']);

        $roles = [];
        foreach (self::ROLE_NAMES as $name) {
            $roles[$name] = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Setiap pengguna portal berhak membuka dasbornya sendiri.
        // super-admin tidak memerlukan pemberian apa pun (Gate::before),
        // tetapi dibuatkan role-nya di sini agar akunnya dapat ditetapkan.
        foreach ($roles as $role) {
            $role->givePermissionTo($dashboard);
        }

        $roles['admin']->givePermissionTo('users.assign-role');
        $roles['koordinator']->givePermissionTo('users.assign-role');

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
