import { Head, InfiniteScroll, router, usePage } from '@inertiajs/react';
import { Compass, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import Heading from '@/components/heading';
import { CourseCard } from '@/components/lms/course-card';
import { EmptyState } from '@/components/lms/empty-state';
import { EnrollByCodeDialog } from '@/components/lms/enroll-by-code-dialog';
import { OptionSelect } from '@/components/lms/option-select';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import { Skeleton } from '@/components/ui/skeleton';
import { index } from '@/routes/catalog';
import type {
    CatalogCourse,
    Category,
    CourseLevel,
    Option,
    Paginated,
    User,
} from '@/types';

type Filters = {
    search: string | null;
    category: string | null;
    level: CourseLevel | null;
};

type Props = {
    courses: Paginated<CatalogCourse>;
    filters: Filters;
    categories: Category[];
    levels: Option<CourseLevel>[];
};

export default function CatalogIndex({
    courses,
    filters,
    categories,
    levels,
}: Props) {
    const user = usePage().props.auth.user as User | null;
    const [search, setSearch] = useState(filters.search ?? '');
    const isFirstRender = useRef(true);

    function applyFilters(next: Partial<Filters>): void {
        const query = { ...filters, ...next };

        router.get(
            index.url(),
            {
                search: query.search || undefined,
                category: query.category ?? undefined,
                level: query.level ?? undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                reset: ['courses'],
            },
        );
    }

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;

            return;
        }

        const timeout = setTimeout(() => applyFilters({ search }), 300);

        return () => clearTimeout(timeout);
        // Only the search text is debounced; other filters apply immediately.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const categoryOptions = categories.map((category) => ({
        value: category.slug,
        label: category.name,
    }));

    return (
        <>
            <Head title="Jelajahi Kursus" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Jelajahi Kursus"
                        description="Temukan kursus yang sesuai dengan minat dan tingkat keahlian Anda."
                    />
                    {user?.role === 'student' && <EnrollByCodeDialog />}
                </div>

                <div className="flex flex-col gap-2 md:flex-row">
                    <InputGroup className="md:max-w-sm">
                        <InputGroupAddon>
                            <Search />
                        </InputGroupAddon>
                        <InputGroupInput
                            type="search"
                            value={search}
                            placeholder="Cari kursus..."
                            aria-label="Cari kursus"
                            onChange={(event) => setSearch(event.target.value)}
                        />
                    </InputGroup>
                    <OptionSelect
                        options={categoryOptions}
                        value={filters.category}
                        onValueChange={(category) => applyFilters({ category })}
                        emptyLabel="Semua kategori"
                        placeholder="Semua kategori"
                        className="md:w-48"
                    />
                    <OptionSelect
                        options={levels}
                        value={filters.level}
                        onValueChange={(level) =>
                            applyFilters({ level: level as CourseLevel | null })
                        }
                        emptyLabel="Semua tingkat"
                        placeholder="Semua tingkat"
                        className="md:w-40"
                    />
                </div>

                {courses.data.length === 0 ? (
                    <EmptyState
                        icon={Compass}
                        title="Kursus tidak ditemukan"
                        description="Coba ubah kata kunci pencarian atau filter Anda."
                        className="border"
                    />
                ) : (
                    <InfiniteScroll
                        data="courses"
                        className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                        loading={() =>
                            Array.from({ length: 4 }, (_, i) => (
                                <Skeleton key={i} className="aspect-[4/5]" />
                            ))
                        }
                    >
                        {courses.data.map((course) => (
                            <CourseCard key={course.id} course={course} />
                        ))}
                    </InfiniteScroll>
                )}
            </div>
        </>
    );
}

CatalogIndex.layout = {
    breadcrumbs: [{ title: 'Jelajahi Kursus', href: index() }],
};
