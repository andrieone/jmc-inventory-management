const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

/**
 * Format a number with Indonesian thousand separators, e.g. 1500000 -> "1.500.000".
 */
export function formatRupiah(
    value: number | string | null | undefined,
): string {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const numericValue = typeof value === 'number' ? value : Number(value);

    return Number.isFinite(numericValue)
        ? rupiahFormatter.format(numericValue)
        : '';
}

/**
 * Strip every non-digit character and return the numeric value, or null when empty.
 */
export function parseRupiah(value: string): number | null {
    const digits = value.replace(/\D/g, '');

    return digits === '' ? null : Number(digits);
}
