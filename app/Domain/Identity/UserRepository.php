<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/**
 * Kebutuhan penyimpanan akun menurut domain — cara SQL-nya milik infrastruktur.
 */
interface UserRepository
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    /**
     * Menyimpan perubahan akun yang sudah ada (termasuk daftar role-nya).
     * Pembuatan akun awal tetap lewat registrasi Fortify starter kit.
     */
    public function save(User $user): void;
}
