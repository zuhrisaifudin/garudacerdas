<?php

declare(strict_types=1);

namespace App\Application\Identity\Queries;

use App\Application\Identity\Contracts\PermissionProvider;
use App\Application\Identity\DTOs\AuthenticatedUserData;
use App\Domain\Identity\UserRepository;

/**
 * Query baca untuk dasbor & menu: profil + roles[] + peta can.
 * Dipakai HandleInertiaRequests (props bersama) dan SessionController.
 */
final class GetCurrentUserPermissions
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PermissionProvider $permissions,
    ) {
    }

    public function handle(int $userId): ?AuthenticatedUserData
    {
        $user = $this->users->findById($userId);

        if ($user === null) {
            return null;
        }

        // Peta kanonis untuk frontend: setiap permission terdaftar
        // bernilai bool; yang absen dari daftar milik pengguna = false.
        $can = array_fill_keys($this->permissions->allPermissionNames(), false);

        foreach ($this->permissions->permissionNames($userId) as $name) {
            $can[$name] = true;
        }

        return new AuthenticatedUserData(
            id: $user->id(),
            name: $user->name(),
            email: $user->email(),
            roles: $this->permissions->rolesOf($userId),
            can: $can,
        );
    }
}
