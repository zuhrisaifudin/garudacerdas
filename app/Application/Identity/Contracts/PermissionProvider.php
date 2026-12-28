<?php

declare(strict_types=1);

namespace App\Application\Identity\Contracts;

/**
 * Kontrak baca "siapa punya izin apa". Application tidak tahu Spatie;
 * satu-satunya implementasi berada di Infrastructure/Identity.
 *
 * Keputusan penting (dokumen Modul 01 §3.3): can() wajib didelegasikan
 * ke Gate Laravel — bukan hasPermissionTo() Spatie — agar aturan
 * Gate::before untuk super-admin ikut berlaku pada pemeriksaan programatik.
 */
interface PermissionProvider
{
    /**
     * @return list<string>
     */
    public function rolesOf(int $userId): array;

    public function can(int $userId, string $permission): bool;

    /**
     * Nama permission yang dimiliki pengguna (untuk membangun peta `can`
     * pada props frontend). Untuk super-admin dikembalikan seluruh
     * permission terdaftar, karena Gate::before memberinya semua akses.
     *
     * @return list<string>
     */
    public function permissionNames(int $userId): array;

    /**
     * Seluruh nama permission terdaftar pada guard web.
     *
     * @return list<string>
     */
    public function allPermissionNames(): array;
}
