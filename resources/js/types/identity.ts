/**
 * Tipe cermin DTO App\Application\Identity\DTOs\AuthenticatedUserData
 * dan bentuk prop bersama `auth` dari HandleInertiaRequests.
 * (Dokumen Modul 01 §3.2/§3.7.)
 */

export interface AuthenticatedUser {
    id: number;
    name: string;
    email: string;
    roles: string[];
}

/** Peta nama permission => dimiliki pengguna (true). Absen = false. */
export type PermissionMap = Record<string, boolean>;

export interface AuthenticatedUserData extends AuthenticatedUser {
    can: PermissionMap;
}

/** Bentuk prop `auth` yang dibagikan ke semua halaman Inertia. */
export interface SharedAuthProps {
    user: AuthenticatedUser | null;
    can: PermissionMap;
}
