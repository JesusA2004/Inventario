import type { QrStyle } from './types';

const cache = new Map<string, Promise<string>>();

function xsrf(): string | null {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : null;
}

/**
 * SVG del QR con el estilo dado, renderizado por el servidor (el mismo
 * StyledQrRenderer que se usa al imprimir). Se cachea por estilo y dato.
 */
export function fetchQrSvg(
    style: Partial<QrStyle>,
    data?: string,
): Promise<string> {
    const key = JSON.stringify([style, data ?? '']);
    const hit = cache.get(key);

    if (hit) {
        return hit;
    }

    const token = xsrf();
    const promise = fetch('/etiquetas/plantillas/vista-previa-qr', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'image/svg+xml',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-XSRF-TOKEN': token } : {}),
        },
        body: JSON.stringify({ qr: style, data }),
    }).then(async (response) => {
        if (!response.ok) {
            cache.delete(key);

            throw new Error(`QR ${response.status}`);
        }

        return response.text();
    });

    cache.set(key, promise);

    if (cache.size > 300) {
        const first = cache.keys().next().value;

        if (first !== undefined) {
            cache.delete(first);
        }
    }

    return promise;
}

export function svgDataUri(svg: string): string {
    return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
}
