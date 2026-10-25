import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { CatalogPagination as CatalogPaginationData } from '@/types';

const itemClassName =
    'inline-flex h-9 min-w-9 items-center justify-center gap-1 rounded-md border px-3 text-sm font-medium focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';

export function CatalogPagination({
    pagination,
}: {
    pagination: CatalogPaginationData;
}) {
    if (pagination.lastPage <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman"
            className="mt-10 flex flex-wrap items-center justify-center gap-2"
        >
            {pagination.previousUrl ? (
                <Link
                    href={pagination.previousUrl}
                    className={cn(itemClassName, 'hover:bg-accent')}
                    rel="prev"
                >
                    <ChevronLeft className="size-4" aria-hidden="true" />
                    Sebelumnya
                </Link>
            ) : (
                <span
                    className={cn(
                        itemClassName,
                        'cursor-not-allowed opacity-50',
                    )}
                    aria-disabled="true"
                >
                    <ChevronLeft className="size-4" aria-hidden="true" />
                    Sebelumnya
                </span>
            )}

            <ul className="flex flex-wrap items-center gap-2">
                {pagination.pages.map((item, index) =>
                    item === null ? (
                        <li
                            key={`gap-${index}`}
                            aria-hidden="true"
                            className="px-1 text-muted-foreground"
                        >
                            …
                        </li>
                    ) : (
                        <li key={item.page}>
                            <Link
                                href={item.url}
                                aria-label={`Halaman ${item.page}`}
                                aria-current={
                                    item.page === pagination.currentPage
                                        ? 'page'
                                        : undefined
                                }
                                className={cn(
                                    itemClassName,
                                    item.page === pagination.currentPage
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'hover:bg-accent',
                                )}
                            >
                                {item.page}
                            </Link>
                        </li>
                    ),
                )}
            </ul>

            {pagination.nextUrl ? (
                <Link
                    href={pagination.nextUrl}
                    className={cn(itemClassName, 'hover:bg-accent')}
                    rel="next"
                >
                    Berikutnya
                    <ChevronRight className="size-4" aria-hidden="true" />
                </Link>
            ) : (
                <span
                    className={cn(
                        itemClassName,
                        'cursor-not-allowed opacity-50',
                    )}
                    aria-disabled="true"
                >
                    Berikutnya
                    <ChevronRight className="size-4" aria-hidden="true" />
                </span>
            )}
        </nav>
    );
}
