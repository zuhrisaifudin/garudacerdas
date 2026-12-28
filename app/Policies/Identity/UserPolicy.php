<?php

namespace App\Policies\Identity;

use App\Models\User;

/**
 * Policy per aksi objek untuk akun pengguna (Modul 01 §3.5 dokumen).
 *
 * Permission route `can:` menjawab "boleh membuka URL ini sama sekali?";
 * Policy ini menjawab "bolehkah pengguna ini bertindak atas akun itu?".
 * Keduanya berlapis. Pada putaran Modul 01 belum ada layar admin
 * penetapan peran — metode assignRole/removeRole adalah pagar server
 * untuk modul yang membutuhkannya kelak.
 */
class UserPolicy
{
    /**
     * Melihat akun lain hanya bagi diri sendiri atau pemegang
     * permission penetapan peran.
     */
    public function view(User $user, User $target): bool
    {
        return $user->is($target) || $user->can('users.assign-role');
    }

    public function assignRole(User $user, User $target): bool
    {
        return $user->can('users.assign-role');
    }

    public function removeRole(User $user, User $target): bool
    {
        return $user->can('users.assign-role');
    }
}
