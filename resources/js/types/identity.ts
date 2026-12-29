export type AuthenticatedUser = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    roles: string[];
};

export type PermissionMap = Record<string, boolean>;
