const cantidadFormatter = new Intl.NumberFormat('es-MX', {
    maximumFractionDigits: 3,
});

export function formatCantidad(value: number | null | undefined): string {
    return value === null || value === undefined
        ? '—'
        : cantidadFormatter.format(value);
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
        maximumFractionDigits: 2,
    }).format(value);
}

export function formatDateTime(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-MX', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}

/** Clave única por intento de envío, para que un doble clic no duplique el movimiento. */
export function nuevaClaveIdempotencia(): string {
    if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) {
        return crypto.randomUUID();
    }

    return `${Date.now()}-${Math.random().toString(36).slice(2)}`;
}
