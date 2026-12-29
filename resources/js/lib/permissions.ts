import type { PermissionMap } from '@/types/identity';

export function hasPermission(
    permissions: PermissionMap,
    permission: string,
): boolean {
    return permissions[permission] === true;
}
