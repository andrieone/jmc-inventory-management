import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

/**
 * Render "previous / page numbers / next" links for a Laravel length-aware paginator.
 */
export function Pagination<T>({ paginator }: { paginator: Paginated<T> }) {
    if (paginator.total === 0) {
        return null;
    }

    return (
        <div className="flex flex-col items-center justify-between gap-3 border-t px-4 py-3 text-sm sm:flex-row">
            <span className="text-muted-foreground">
                Menampilkan {paginator.from}–{paginator.to} dari{' '}
                {paginator.total} data
            </span>
            {paginator.last_page > 1 && (
                <nav className="flex flex-wrap items-center gap-1">
                    {paginator.links.map((link, index) => {
                        const label = link.label
                            .replace('&laquo;', '‹')
                            .replace('&raquo;', '›')
                            .replace('Previous', 'prev')
                            .replace('Next', 'next');

                        if (!link.url) {
                            return (
                                <span
                                    key={index}
                                    className="px-2 py-1 text-muted-foreground/50"
                                >
                                    {label}
                                </span>
                            );
                        }

                        return (
                            <Link
                                key={index}
                                href={link.url}
                                preserveScroll
                                preserveState
                                className={cn(
                                    'rounded px-2.5 py-1 hover:bg-accent',
                                    link.active &&
                                        'bg-primary text-primary-foreground hover:bg-primary',
                                )}
                            >
                                {label}
                            </Link>
                        );
                    })}
                </nav>
            )}
        </div>
    );
}
