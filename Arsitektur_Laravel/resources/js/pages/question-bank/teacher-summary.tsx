import { Head, Link } from '@inertiajs/react';

type Row = { status: string; label: string; count: number };

export default function TeacherSummary({ rows }: { rows: Row[] }) {
    return (
        <main className="mx-auto max-w-2xl space-y-6 p-6">
            <Head title="Ringkasan bank soal" />
            <h1 className="text-2xl font-semibold">Ringkasan kiriman saya</h1>
            <dl className="space-y-2">
                {rows.map(row => (
                    <div key={row.status} className="flex justify-between border-b py-2">
                        <dt>{row.label}</dt><dd>{row.count}</dd>
                    </div>
                ))}
            </dl>
            <Link href="/bank-soal">Buka bank soal</Link>
        </main>
    );
}

