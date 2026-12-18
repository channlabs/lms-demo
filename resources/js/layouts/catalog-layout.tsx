import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { home, login, register } from '@/routes';
import { index as catalogIndex } from '@/routes/catalog';
import type { BreadcrumbItem, User } from '@/types';

/**
 * Signed-in users browse the catalog inside the app shell; guests get a minimal public header.
 */
export default function CatalogLayout({
    breadcrumbs = [],
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: ReactNode;
}) {
    const user = usePage().props.auth.user as User | null;

    if (user) {
        return <AppLayout breadcrumbs={breadcrumbs}>{children}</AppLayout>;
    }

    return (
        <div className="flex min-h-svh flex-col bg-background">
            <header className="border-b">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4">
                    <Link href={home()} className="flex items-center">
                        <AppLogo />
                    </Link>
                    <nav className="flex items-center gap-2">
                        <Button
                            variant="ghost"
                            size="sm"
                            nativeButton={false}
                            render={<Link href={catalogIndex()} />}
                        >
                            Browse courses
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            nativeButton={false}
                            render={<Link href={login()} />}
                        >
                            Log in
                        </Button>
                        <Button
                            size="sm"
                            nativeButton={false}
                            render={<Link href={register()} />}
                        >
                            Sign up
                        </Button>
                    </nav>
                </div>
            </header>
            <main className="mx-auto w-full max-w-7xl flex-1">{children}</main>
        </div>
    );
}
