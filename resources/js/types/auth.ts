import type { AuthenticatedUser, PermissionMap } from '@/types/identity';

export type User = AuthenticatedUser;

export type Auth = {
    user: User | null;
    can: PermissionMap;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
