import { Head, Link } from '@inertiajs/react';
import { ClipboardCheck } from 'lucide-react';
import Heading from '@/components/heading';
import type { ColumnDef } from '@/components/lms/data-table';
import { DataTable } from '@/components/lms/data-table';
import { EmptyState } from '@/components/lms/empty-state';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { index } from '@/routes/instructor/grading';
import { index as submissionsIndex } from '@/routes/instructor/submissions';

type GradingItem = {
    id: number;
    lesson_title: string;
    course: { id: number; title: string };
    due_at: string | null;
    max_score: number;
    submissions_count: number;
    ungraded_count: number;
};

export default function GradingIndex({
    assignments,
    scope,
}: {
    assignments: GradingItem[];
    scope: 'platform' | 'own';
}) {
    const columns: ColumnDef<GradingItem>[] = [
        {
            id: 'assignment',
            header: 'Tugas',
            cell: ({ row: { original: item } }) => (
                <div className="grid">
                    <span className="font-medium">{item.lesson_title}</span>
                    <span className="text-xs text-muted-foreground">
                        {item.course.title}
                    </span>
                </div>
            ),
        },
        {
            id: 'due_at',
            header: 'Batas Waktu',
            meta: { className: 'hidden md:table-cell' },
            cell: ({ row: { original: item } }) => (
                <span className="text-muted-foreground">
                    {formatDateTime(item.due_at)}
                </span>
            ),
        },
        {
            id: 'submissions',
            header: 'Pengumpulan',
            meta: { className: 'tabular-nums' },
            cell: ({ row: { original: item } }) => item.submissions_count,
        },
        {
            id: 'ungraded',
            header: 'Belum Dinilai',
            cell: ({ row: { original: item } }) =>
                item.ungraded_count > 0 ? (
                    <Badge>{item.ungraded_count}</Badge>
                ) : (
                    <span className="text-muted-foreground">0</span>
                ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { className: 'text-right' },
            cell: ({ row: { original: item } }) => (
                <Button
                    size="sm"
                    variant={item.ungraded_count > 0 ? 'default' : 'outline'}
                    nativeButton={false}
                    render={<Link href={submissionsIndex(item.id)} />}
                >
                    Buka
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Penilaian" />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title="Penilaian"
                    description={
                        scope === 'platform'
                            ? 'Tugas dari setiap kursus di platform, tugas yang menunggu penilaian ditampilkan terlebih dahulu.'
                            : 'Tugas dari semua kursus Anda, tugas yang menunggu penilaian ditampilkan terlebih dahulu.'
                    }
                />
                <DataTable
                    columns={columns}
                    data={assignments}
                    getRowId={(item) => String(item.id)}
                    emptyState={
                        <EmptyState
                            icon={ClipboardCheck}
                            title="Belum ada tugas"
                            description="Tambahkan materi Tugas ke dalam kurikulum kursus Anda."
                        />
                    }
                />
            </div>
        </>
    );
}

GradingIndex.layout = {
    breadcrumbs: [{ title: 'Penilaian', href: index() }],
};
