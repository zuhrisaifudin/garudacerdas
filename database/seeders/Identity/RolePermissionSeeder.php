<?php

namespace Database\Seeders\Identity;

use App\Enums\Identity\PortalRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $dashboard = Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']);
        $assignRole = Permission::firstOrCreate(['name' => 'users.assign-role', 'guard_name' => 'web']);

        $roles = [];
        foreach (PortalRole::cases() as $portalRole) {
            $roles[$portalRole->value] = Role::firstOrCreate(['name' => $portalRole->value, 'guard_name' => 'web']);
        }

        $registrar->forgetCachedPermissions();

        foreach ($roles as $name => $role) {
            if ($name !== PortalRole::SuperAdmin->value) {
                $role->givePermissionTo($dashboard);
            }
        }

        $roles[PortalRole::Admin->value]->givePermissionTo($assignRole);
        $roles[PortalRole::Koordinator->value]->givePermissionTo($assignRole);

        $registrar->forgetCachedPermissions();
    }
}
