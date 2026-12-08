/**
 * Fotos tomadas en el formulario de alta que se suben en cuanto el activo
 * existe. El formulario las deja aquí antes de enviar; la ficha del activo
 * recién creado (justCreated) las recoge al montarse y las sube con la
 * bandeja de avance. Vive en memoria: sobrevive a la visita de Inertia,
 * no a una recarga completa del navegador.
 */

const MAX_AGE_MS = 10 * 60 * 1000;

let stash: { files: File[]; at: number } | null = null;

export function stashPendingPhotos(files: File[]): void {
    stash = files.length ? { files: [...files], at: Date.now() } : null;
}

export function takePendingPhotos(): File[] {
    const current = stash;
    stash = null;

    if (!current || Date.now() - current.at > MAX_AGE_MS) {
        return [];
    }

    return current.files;
}

export function discardPendingPhotos(): void {
    stash = null;
}
