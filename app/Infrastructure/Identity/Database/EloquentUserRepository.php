<?php

declare(strict_types=1);

namespace App\Infrastructure\Identity\Database;

use App\Domain\Identity\User as DomainUser;
use App\Domain\Identity\UserRepository;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Implementasi UserRepository memakai model pengguna starter
 * (App\Models\User — keputusan D1 dokumen development phase:
 * HasRoles dipasang pada model starter itu langsung).
 *
 * Pemetaan model <-> entity domain; dan hanya di lapisan infrastruktur
 * ini penyimpanan role ke Spatie terjadi (syncRoles menuangkan daftar
 * role domain apa adanya — aturan "aditif" Modul 01 §5.2 berlaku untuk
 * seeder permission, bukan untuk pemetaan repositori ini).
 */
final class EloquentUserRepository implements UserRepository
{
    public function findById(int $id): ?DomainUser
    {
        $model = User::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByEmail(string $email): ?DomainUser
    {
        $model = User::query()->where('email', $email)->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function save(DomainUser $user): void
    {
        $model = User::query()->find($user->id());

        if ($model === null) {
            throw (new ModelNotFoundException())->setModel(User::class, $user->id());
        }

        $model->syncRoles($user->roles());
    }

    private function toDomain(User $model): DomainUser
    {
        return new DomainUser(
            id: (int) $model->getKey(),
            name: (string) $model->name,
            email: (string) $model->email,
            roles: $model->getRoleNames()->values()->all(),
        );
    }
}
