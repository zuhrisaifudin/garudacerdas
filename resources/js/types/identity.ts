/**
 * Tipe cermin DTO App\Application\Identity\DTOs\AuthenticatedUserData
 * dan peta permission bersama `auth.can`.
 * (Dokumen Modul 01 §3.2/§3.7; tipe Auth starter ada di ./auth.)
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
