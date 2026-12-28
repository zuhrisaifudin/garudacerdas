export type User = {
    id: number;
    name: string;
    email: string;
    /** Nama role Spatie pengguna aktif (Modul 01). */
    roles?: string[];
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    /**
     * Peta permission pengguna aktif: nama permission => dimiliki.
     * Backend selalu mengirimkannya (Modul 01); opsional di tipe agar
     * objek Auth buatan test/fixtures tetap sah. Hanya pengendali
     * tampilan — bukan pengaman (server memeriksa lewat middleware/Policy).
     */
    can?: Record<string, boolean>;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
