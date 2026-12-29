import { Head, usePage } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { hasPermission } from '@/lib/permissions';
import { dashboard } from '@/routes';

export default function Dashboard() {
    const { auth } = usePage().props;
    const { user } = auth;

    if (!user) {
        return null;
    }

    return (
        <>
            <Head title="Dasbor" />
            <section className="mx-auto w-full max-w-5xl space-y-6 px-4 py-8 sm:px-8">
                <h1 className="text-3xl font-semibold tracking-tight">
                    Selamat datang, {user.name}
                </h1>

                <div className="grid gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Peran akun</CardTitle>
                            <CardDescription>{user.email}</CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2">
                            {user.roles.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada peran yang ditetapkan.
                                </p>
                            ) : (
                                user.roles.map((role) => (
                                    <Badge key={role} variant="secondary">
                                        {role}
                                    </Badge>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    {hasPermission(auth.can, 'users.assign-role') && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Otorisasi akun</CardTitle>
                                <CardDescription>
                                    Akun Anda memiliki izin menetapkan peran.
                                </CardDescription>
                            </CardHeader>
                        </Card>
                    )}
                </div>
            </section>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dasbor', href: dashboard() }],
};
