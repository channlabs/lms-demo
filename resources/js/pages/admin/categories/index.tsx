import { Form, Head, router } from '@inertiajs/react';
import { Pencil, Plus, Tags, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
    destroy,
    index,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/CategoryController';
import Heading from '@/components/heading';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import type { ColumnDef } from '@/components/lms/data-table';
import { DataTable } from '@/components/lms/data-table';
import { EmptyState } from '@/components/lms/empty-state';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { Category, Paginated } from '@/types';

type Props = {
    categories: Paginated<Category>;
};

export default function CategoriesIndex({ categories }: Props) {
    const [editing, setEditing] = useState<Category | null>(null);
    const [formOpen, setFormOpen] = useState(false);

    function openForm(category: Category | null): void {
        setEditing(category);
        setFormOpen(true);
    }

    const columns: ColumnDef<Category>[] = [
        {
            accessorKey: 'name',
            header: 'Nama',
            cell: ({ row }) => (
                <div className="grid gap-0.5">
                    <span className="font-medium">{row.original.name}</span>
                    {row.original.description && (
                        <span className="line-clamp-1 text-xs text-muted-foreground">
                            {row.original.description}
                        </span>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'slug',
            header: 'Slug',
            meta: { className: 'hidden md:table-cell' },
            cell: ({ row }) => (
                <code className="text-xs">{row.original.slug}</code>
            ),
        },
        {
            id: 'courses',
            header: 'Kursus',
            meta: { className: 'w-24 text-right' },
            cell: ({ row }) => row.original.courses_count ?? 0,
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { className: 'w-28 text-right' },
            cell: ({ row }) => {
                const category = row.original;

                return (
                    <div className="flex justify-end gap-1">
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Edit ${category.name}`}
                            onClick={() => openForm(category)}
                        >
                            <Pencil />
                        </Button>
                        <ConfirmDialog
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={`Hapus ${category.name}`}
                                />
                            }
                            triggerLabel={<Trash2 />}
                            title="Hapus kategori?"
                            description={`Kategori "${category.name}" akan dihapus secara permanen. Kategori yang masih digunakan oleh kursus tidak dapat dihapus.`}
                            confirmLabel="Hapus"
                            onConfirm={(finish) =>
                                router.visit(destroy(category), {
                                    preserveScroll: true,
                                    onFinish: finish,
                                })
                            }
                        />
                    </div>
                );
            },
        },
    ];

    return (
        <>
            <Head title="Kategori" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Kategori"
                        description="Kelompokkan kursus agar mudah ditemukan di katalog."
                    />
                    <Button onClick={() => openForm(null)}>
                        <Plus />
                        Tambah kategori
                    </Button>
                </div>

                <DataTable
                    columns={columns}
                    data={categories}
                    getRowId={(category) => String(category.id)}
                    searchable
                    searchPlaceholder="Cari kategori..."
                    emptyState={
                        <EmptyState
                            icon={Tags}
                            title="Belum ada kategori"
                            description="Tambahkan kategori pertama Anda untuk mengelompokkan kursus."
                        />
                    }
                />
            </div>

            <CategoryFormDialog
                key={editing?.id ?? 'new'}
                open={formOpen}
                onOpenChange={setFormOpen}
                category={editing}
            />
        </>
    );
}

function CategoryFormDialog({
    open,
    onOpenChange,
    category,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    category: Category | null;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {category ? 'Edit kategori' : 'Tambah kategori'}
                    </DialogTitle>
                    <DialogDescription>
                        Slug dibuat otomatis dari nama kategori.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...(category ? update.form(category) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ errors, processing }) => (
                        <FieldGroup>
                            <Field
                                data-invalid={Boolean(errors.name) || undefined}
                            >
                                <FieldLabel htmlFor="category-name">
                                    Nama
                                </FieldLabel>
                                <Input
                                    id="category-name"
                                    name="name"
                                    defaultValue={category?.name}
                                    placeholder="cth. Pengembangan Web"
                                    required
                                    autoFocus
                                    aria-invalid={
                                        Boolean(errors.name) || undefined
                                    }
                                />
                                <FieldError>{errors.name}</FieldError>
                            </Field>

                            <Field
                                data-invalid={
                                    Boolean(errors.description) || undefined
                                }
                            >
                                <FieldLabel htmlFor="category-description">
                                    Deskripsi
                                </FieldLabel>
                                <Textarea
                                    id="category-description"
                                    name="description"
                                    defaultValue={category?.description ?? ''}
                                    rows={3}
                                    placeholder="Tulis deskripsi singkat..."
                                    aria-invalid={
                                        Boolean(errors.description) || undefined
                                    }
                                />
                                <FieldError>{errors.description}</FieldError>
                            </Field>

                            <DialogFooter>
                                <DialogClose
                                    render={<Button variant="outline" />}
                                >
                                    Batal
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    Simpan
                                </Button>
                            </DialogFooter>
                        </FieldGroup>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

CategoriesIndex.layout = {
    breadcrumbs: [{ title: 'Kategori', href: index() }],
};
