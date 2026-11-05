import { router } from '@inertiajs/react';

type FilterValue = string | number | null | undefined;

/**
 * Apply list filters through the query string, keeping the current filters and resetting the page.
 */
export function useTableFilters<T extends Record<string, FilterValue>>(
    url: string,
    filters: T,
) {
    const apply = (changes: Partial<Record<keyof T, FilterValue>>) => {
        const query = Object.fromEntries(
            Object.entries({ ...filters, ...changes }).filter(
                ([, value]) =>
                    value !== null && value !== undefined && value !== '',
            ),
        );

        router.get(url, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return { apply };
}
