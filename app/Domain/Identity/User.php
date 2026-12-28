<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use InvalidArgumentException;

/**
 * Entity akun (domain murni — tanpa Illuminate/Eloquent).
 *
 * Invariant: nama role tidak pernah kosong dan tidak pernah ganda,
 * dari jalur mana pun pengguna diubah (web, CLI, seeder).
 */
final class User
{
    /** @var list<string> */
    private array $roles;

    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly string $email,
        array $roles = [],
    ) {
        $this->roles = self::normalizeRoles($roles);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): string
    {
        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function roles(): array
    {
        return $this->roles;
    }

    public function assignRole(string $role): void
    {
        $role = trim($role);

        if ($role === '') {
            throw new InvalidArgumentException('Nama role tidak boleh kosong.');
        }

        if (! in_array($role, $this->roles, true)) {
            $this->roles[] = $role;
        }
    }

    public function removeRole(string $role): void
    {
        $this->roles = array_values(array_filter(
            $this->roles,
            static fn (string $existing): bool => $existing !== trim($role),
        ));
    }

    public function hasRole(string $role): bool
    {
        return in_array(trim($role), $this->roles, true);
    }

    /**
     * @param  array<int, string>  $roles
     * @return list<string>
     */
    private static function normalizeRoles(array $roles): array
    {
        $normalized = [];

        foreach ($roles as $role) {
            $role = trim($role);

            if ($role !== '' && ! in_array($role, $normalized, true)) {
                $normalized[] = $role;
            }
        }

        return $normalized;
    }
}
