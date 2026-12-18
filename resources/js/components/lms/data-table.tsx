import { router, usePage } from '@inertiajs/react';
import type { ColumnDef, RowData } from '@tanstack/react-table';
import {
    flexRender,
    getCoreRowModel,
    useReactTable,
} from '@tanstack/react-table';
import { ChevronLeft, ChevronRight, Search } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Paginated } from '@/types';

declare module '@tanstack/react-table' {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    interface ColumnMeta<TData extends RowData, TValue> {
        /** Classes applied to both the header and the cells of the column. */
        className?: string;
    }
}

export type { ColumnDef };

type DataTableProps<TData> = {
    columns: ColumnDef<TData>[];
    data: Paginated<TData> | TData[];
    getRowId: (row: TData) => string;
    searchable?: boolean;
    searchPlaceholder?: string;
    /** Extra controls (filters, buttons) rendered next to the search box. */
    toolbar?: ReactNode;
    emptyState?: ReactNode;
};

/**
 * shadcn/ui data table over a Laravel paginator: search updates the `search`
 * query string and pagination follows the paginator's links (server side).
 */
export function DataTable<TData>({
    columns,
    data,
    getRowId,
    searchable = false,
    searchPlaceholder = 'Search...',
    toolbar,
    emptyState,
}: DataTableProps<TData>) {
    const paginator = Array.isArray(data) ? null : data;

    const table = useReactTable({
        data: Array.isArray(data) ? data : data.data,
        columns,
        getRowId,
        getCoreRowModel: getCoreRowModel(),
        manualPagination: true,
    });

    return (
        <div className="flex flex-col gap-4">
            {(searchable || toolbar) && (
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    {searchable ? (
                        <DataTableSearch placeholder={searchPlaceholder} />
                    ) : (
                        <div />
                    )}
                    {toolbar && (
                        <div className="flex flex-wrap items-center gap-2">
                            {toolbar}
                        </div>
                    )}
                </div>
            )}

            <div className="overflow-hidden border">
                <Table>
                    <TableHeader className="bg-muted/60">
                        {table.getHeaderGroups().map((headerGroup) => (
                            <TableRow key={headerGroup.id}>
                                {headerGroup.headers.map((header) => (
                                    <TableHead
                                        key={header.id}
                                        className={
                                            header.column.columnDef.meta
                                                ?.className
                                        }
                                    >
                                        {header.isPlaceholder
                                            ? null
                                            : flexRender(
                                                  header.column.columnDef
                                                      .header,
                                                  header.getContext(),
                                              )}
                                    </TableHead>
                                ))}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody>
                        {table.getRowModel().rows.length ? (
                            table.getRowModel().rows.map((row) => (
                                <TableRow key={row.id}>
                                    {row.getVisibleCells().map((cell) => (
                                        <TableCell
                                            key={cell.id}
                                            className={
                                                cell.column.columnDef.meta
                                                    ?.className
                                            }
                                        >
                                            {flexRender(
                                                cell.column.columnDef.cell,
                                                cell.getContext(),
                                            )}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        ) : (
                            <TableRow>
                                <TableCell
                                    colSpan={columns.length}
                                    className="h-24 text-center text-muted-foreground"
                                >
                                    {emptyState ?? 'No results.'}
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>

            {paginator && paginator.last_page > 1 && (
                <DataTablePagination paginator={paginator} />
            )}
        </div>
    );
}

function DataTableSearch({ placeholder }: { placeholder: string }) {
    const { url } = usePage();
    const initialSearch =
        new URL(url, 'http://localhost').searchParams.get('search') ?? '';
    const [search, setSearch] = useState(initialSearch);
    const isFirstRender = useRef(true);

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;

            return;
        }

        const timeout = setTimeout(() => {
            const query = Object.fromEntries(
                new URL(window.location.href).searchParams,
            );
            delete query.page;

            router.get(
                window.location.pathname,
                { ...query, search: search || undefined },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timeout);
    }, [search]);

    return (
        <InputGroup className="sm:max-w-xs">
            <InputGroupAddon>
                <Search />
            </InputGroupAddon>
            <InputGroupInput
                type="search"
                value={search}
                placeholder={placeholder}
                aria-label={placeholder}
                onChange={(event) => setSearch(event.target.value)}
            />
        </InputGroup>
    );
}

/**
 * Previous / next controls in the style of the shadcn data table, driven by Laravel's paginator.
 */
export function DataTablePagination<TData>({
    paginator,
}: {
    paginator: Paginated<TData>;
}) {
    function visit(url: string | null): void {
        if (url) {
            router.visit(url, { preserveScroll: true, preserveState: true });
        }
    }

    return (
        <div className="flex items-center justify-between gap-2 text-sm text-muted-foreground">
            <p>
                Showing {paginator.from ?? 0}–{paginator.to ?? 0} of{' '}
                {paginator.total} results
            </p>
            <div className="flex items-center gap-2">
                <span className="hidden sm:inline">
                    Page {paginator.current_page} of {paginator.last_page}
                </span>
                <Button
                    variant="outline"
                    size="sm"
                    disabled={!paginator.prev_page_url}
                    onClick={() => visit(paginator.prev_page_url)}
                >
                    <ChevronLeft />
                    Previous
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    disabled={!paginator.next_page_url}
                    onClick={() => visit(paginator.next_page_url)}
                >
                    Next
                    <ChevronRight />
                </Button>
            </div>
        </div>
    );
}
