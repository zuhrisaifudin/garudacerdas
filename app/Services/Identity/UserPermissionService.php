<?php

namespace App\Services\Identity;

use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class UserPermissionService
{
    public function __construct(private readonly PermissionRegistrar $permissions) {}

    /**
     * @return array{
     *     user: array{id: int, name: string, email: string, email_verified_at: string|null, roles: list<string>}|null,
     *     can: object
     * }
     */
    public function forUser(?User $user): array
    {
        if ($user === null) {
            return ['user' => null, 'can' => (object) []];
        }

        $permissions = [];
        foreach ($this->permissions->getPermissions(['guard_name' => 'web']) as $permission) {
            $name = $permission->getAttribute('name');
            $permissions[$name] = $user->can($name);
        }

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
                'roles' => array_values($user->getRoleNames()->sort()->all()),
            ],
            'can' => (object) $permissions,
        ];
    }
}
