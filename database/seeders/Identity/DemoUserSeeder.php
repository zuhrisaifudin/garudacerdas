<?php

namespace Database\Seeders\Identity;

use App\Enums\Identity\PortalRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoUserSeeder tidak boleh dijalankan di production.');

            return;
        }

        DB::transaction(function (): void {
            $this->call(RolePermissionSeeder::class);

            foreach (PortalRole::cases() as $role) {
                $email = $role->value.'@garudacerdas.test';
                $name = 'Demo '.ucfirst($role->value);
                $user = User::firstOrNew(['email' => $email]);

                if ($user->exists) {
                    if ($user->name !== $name || $user->getRoleNames()->all() !== [$role->value]) {
                        throw new RuntimeException("Alamat akun demo [{$email}] sudah dipakai.");
                    }

                    continue;
                }

                $user->fill(['name' => $name, 'password' => 'password']);
                $user->email_verified_at = now();
                $user->save();
                $user->assignRole($role->value);
            }
        });
    }
}
