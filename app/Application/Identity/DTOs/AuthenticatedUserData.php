<?php

declare(strict_types=1);

namespace App\Application\Identity\DTOs;

/**
 * DTO baca-only pengguna terotentikasi, menyeberangi batas lapisan
 * sampai ke props Inertia (`auth`). Cerminannya di frontend:
 * resources/js/types/identity.ts.
 */
final class AuthenticatedUserData
{
    /**
     * @param  list<string>  $roles
     * @param  array<string, bool>  $can  peta nama permission => dimiliki (true)
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly array $roles,
        public readonly array $can,
    ) {
    }

    /**
     * @return array{id: int, name: string, email: string, roles: list<string>, can: array<string, bool>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'roles' => $this->roles,
            'can' => $this->can,
        ];
    }
}
