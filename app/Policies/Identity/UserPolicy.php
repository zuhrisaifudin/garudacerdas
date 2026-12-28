<?php

namespace App\Policies\Identity;

use App\Infrastructure\Identity\Database\UserModel;

/**
 * Policy per aksi objek untuk akun pengguna (Modul 01 §3.5 dokumen).
 *
 * Permission route `can:` menjawab "boleh membuka URL ini sama sekali?";
 * Policy ini menjawab "bolehkah pengguna ini bertindak atas akun itu?".
 * Keduanya berlapis. Pada putaran Modul 01 belum ada layar admin
 * penetapan peran — metode assignRole/removeRole disiapkan sebagai
 * pagar server untuk modul yang membutuhkannya kelak, dan sudah diuji
 * lewat Gate pada RolePermissionSeederTest.
 *
 * Parameter target bertipe UserModel: App\Models\User adalah subclass-nya,
 * jadi instance yang diteruskan Laravel (selalu App\Models\User) cocok.
 */
class UserPolicy
{
    /**
     * Melihat akun lain hanya bagi diri sendiri atau pemegang
     * permission penetapan peran.
     */
    public function view(UserModel $user, UserModel $target): bool
    {
        return $user->is($target) || $user->can('users.assign-role');
    }

    public function assignRole(UserModel $user, UserModel $target): bool
    {
        return $user->can('users.assign-role');
    }

    public function removeRole(UserModel $user, UserModel $target): bool
    {
        return $user->can('users.assign-role');
    }
}
