<?php

declare(strict_types=1);

namespace App\Infrastructure\Identity\Database;

use App\Domain\Identity\User;
use App\Domain\Identity\UserRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Implementasi UserRepository. Pemetaan UserModel <-> User domain,
 * dan — hanya di lapisan infrastruktur ini — penyimpanan role
 * ke Spatie (syncRoles adalah cara repository menuangkan daftar role
 * domain miliknya persis apa adanya; aturan "aditif" pada dokumen
 * Modul 01 §5.2 berlaku untuk seeder permission, bukan untuk
 * pemetaan repositori ini).
 */
final class EloquentUserRepository implements UserRepository
{
    public function findById(int $id): ?User
    {
        $model = UserModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByEmail(string $email): ?User
    {
        $model = UserModel::query()->where('email', $email)->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function save(User $user): void
    {
        $model = UserModel::query()->find($user->id());

        if ($model === null) {
            throw (new ModelNotFoundException())->setModel(UserModel::class, $user->id());
        }

        $model->syncRoles($user->roles());
    }

    private function toDomain(UserModel $model): User
    {
        return new User(
            id: (int) $model->getKey(),
            name: (string) $model->name,
            email: (string) $model->email,
            roles: $model->getRoleNames()->values()->all(),
        );
    }
}
