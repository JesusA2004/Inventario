/** Formato compartido del módulo de mantenimiento (es-MX). */

export function parseLocalDate(value: string): Date {
    const [y, m, d] = value.slice(0, 10).split('-').map(Number);

    return new Date(y, (m ?? 1) - 1, d ?? 1);
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-MX', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(parseLocalDate(value));
}

export function formatMoney(
    value: number | null | undefined,
    moneda = 'MXN',
): string {
    if (value === null || value === undefined) {
        return '—';
    }

    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: moneda,
    }).format(value);
}

export function todayIso(): string {
    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}
