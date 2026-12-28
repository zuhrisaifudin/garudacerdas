import { Head, usePage } from '@inertiajs/react';

import { hasPermission } from '@/lib/permissions';
import type { AuthenticatedUserData } from '@/types/identity';

/**
 * Halaman /dasbor (Modul 01) — target render "identity/dashboard".
 *
 * Mengikuti pola halaman starter kit: layout aplikasi dipilih resolver
 * di app.tsx (default AppLayout), breadcrumbs lewat properti .layout.
 *
 * Menu/pintasan dibangun dari props.auth.can: item yang izinnya
 * false tidak dirender sama sekali. Daftar entri di bawah hanya
 * berisi route yang sudah ada pada putaran Modul 01; modul-modul
 * berikutnya menambah barisnya sesuai permission mereka.
 */

interface MenuEntry {
    permission: string;
    label: string;
    href: string;
}

const MENU_ENTRIES: MenuEntry[] = [
    { permission: 'dashboard.view', label: 'Dasbor', href: '/dasbor' },
];

export default function Dashboard() {
    const page = usePage();
    const auth = page.props.auth;
    const currentUser = page.props.currentUser as AuthenticatedUserData | undefined;

    const user = currentUser ?? auth?.user;
    const roles: string[] = currentUser?.roles ?? auth?.user?.roles ?? [];
    const can = auth?.can;

    const visibleMenu = MENU_ENTRIES.filter((entry) => hasPermission(can, entry.permission));
    const ownedPermissions = Object.entries(can ?? {})
        .filter(([, owned]) => owned)
        .map(([name]) => name)
        .sort();

    return (
        <>
            <Head title="Dasbor" />
            <div className="mx-auto w-full max-w-3xl px-4 py-10">
                <h1 className="text-2xl font-semibold">
                    Selamat datang{user?.name ? `, ${user.name}` : ''}
                </h1>
                <p className="mt-1 text-sm text-neutral-500">
                    {user?.email}
                    {roles.length ? ` · ${roles.join(', ')}` : ''}
                </p>

                <nav className="mt-8">
                    <h2 className="text-sm font-medium tracking-wide text-neutral-500 uppercase">
                        Menu
                    </h2>
                    {visibleMenu.length === 0 ? (
                        <p className="mt-2 text-sm text-neutral-500">
                            Tidak ada menu yang tersedia untuk akun ini.
                        </p>
                    ) : (
                        <ul className="mt-2 space-y-1">
                            {visibleMenu.map((entry) => (
                                <li key={entry.permission}>
                                    <a
                                        href={entry.href}
                                        className="block rounded-md border border-neutral-200 px-3 py-2 text-sm hover:bg-neutral-50 dark:border-neutral-700 dark:hover:bg-neutral-800"
                                    >
                                        {entry.label}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}
                </nav>

                <section className="mt-10">
                    <h2 className="text-sm font-medium tracking-wide text-neutral-500 uppercase">
                        Permission Anda
                    </h2>
                    {ownedPermissions.length === 0 ? (
                        <p className="mt-2 text-sm text-neutral-500">
                            Akun ini tidak memiliki permission apa pun.
                        </p>
                    ) : (
                        <ul className="mt-2 flex flex-wrap gap-1.5">
                            {ownedPermissions.map((name) => (
                                <li
                                    key={name}
                                    className="rounded-full bg-neutral-100 px-2.5 py-1 text-xs font-medium dark:bg-neutral-800"
                                >
                                    {name}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dasbor',
            href: '/dasbor',
        },
    ],
};
