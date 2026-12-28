import { usePage } from '@inertiajs/react';

import type { PermissionMap } from '@/types/identity';

/**
 * Helper baca izin dari props halaman (dokumen Modul 01 §3.7).
 *
 * PENTING: `can` hanya mengendalikan tampilan (menu/tombol yang muncul).
 * Ia bukan pengaman — setiap URL tetap diperiksa server lewat
 * middleware `can:` dan Policy. Menyembunyikan menu tanpa memeriksa
 * route akan menggagalkan kriteria selesai modul.
 */

/** Versi murni: cocok untuk komponen yang sudah menerima props. */
export function hasPermission(can: PermissionMap | undefined, permission: string): boolean {
    return can?.[permission] ?? false;
}

/** Versi hook: membaca prop bersama `auth.can` dari halaman aktif. */
export function useCan(): (permission: string) => boolean {
    const page = usePage();
    const can = page.props.auth?.can as PermissionMap | undefined;

    return (permission: string) => hasPermission(can, permission);
}

/** Komfort hook satu permission. */
export function usePermission(permission: string): boolean {
    return useCan()(permission);
}
