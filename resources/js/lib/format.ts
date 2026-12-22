const currencyFormatter = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'BRL',
});

export function formatMoney(cents: number): string {
    return currencyFormatter.format(cents / 100);
}

export function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleString('en-US', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

/**
 * Convert a user-typed amount in reais (e.g. "150.25") into integer cents.
 */
export function reaisToCents(value: string): number {
    const normalized = value.replace(',', '.').trim();
    const parsed = Number(normalized);

    if (!Number.isFinite(parsed)) {
        return 0;
    }

    return Math.round(parsed * 100);
}
