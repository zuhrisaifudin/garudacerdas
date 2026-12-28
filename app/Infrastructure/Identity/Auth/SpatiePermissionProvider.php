<?php

declare(strict_types=1);

namespace App\Infrastructure\Identity\Auth;

use App\Application\Identity\Contracts\PermissionProvider;
use App\Infrastructure\Identity\Database\UserModel;
use Spatie\Permission\Models\Permission;

/**
 * Implementasi PermissionProvider via Spatie.
 *
 * can() sengaja mendelegasikan ke Gate Laravel ($model->can(...)):
 * hanya lewat Gate aturan Gate::before untuk super-admin berlaku.
 * Memanggil hasPermissionTo() di sini akan melewati Gate dan
 * membuat super-admin kehilangan hak penuhnya pada jalur programatik.
 */
final class SpatiePermissionProvider implements PermissionProvider
{
    public function rolesOf(int $userId): array
    {
        $user = $this->find($userId);

        return $user === null ? [] : $user->getRoleNames()->values()->all();
    }

    public function can(int $userId, string $permission): bool
    {
        $user = $this->find($userId);

        return $user !== null && $user->can($permission);
    }

    public function permissionNames(int $userId): array
    {
        $user = $this->find($userId);

        if ($user === null) {
            return [];
        }

        // Untuk super-admin, Gate::before memberikan seluruh permission;
        // cerminkan itu pada peta `can` agar menu frontend benar.
        if ($user->hasRole('super-admin')) {
            return $this->allPermissionNames();
        }

        return $user->getPermissionNames()->values()->all();
    }

    public function allPermissionNames(): array
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();
    }

    private function find(int $userId): ?UserModel
    {
        /** @var UserModel|null $user */
        $user = UserModel::query()->find($userId);

        return $user;
    }
}
