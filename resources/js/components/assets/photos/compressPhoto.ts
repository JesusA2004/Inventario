/**
 * Reduce una foto tomada con el teléfono antes de subirla: la endereza según
 * su EXIF, la limita a 2000 px en el lado largo y la vuelve a codificar como
 * JPEG. Una foto de 4–8 MB suele quedar en 300–700 KB, así sube rápido aun
 * con datos móviles. Si el navegador no puede decodificarla, se manda tal
 * cual y el servidor decide.
 */

export const PHOTO_MAX_SIDE = 2000;
export const PHOTO_QUALITY = 0.82;

async function decode(file: Blob): Promise<ImageBitmap> {
    try {
        return await createImageBitmap(file, {
            imageOrientation: 'from-image',
        });
    } catch {
        // Navegadores sin soporte para las opciones: la mayoría ya aplica el
        // EXIF por omisión al decodificar.
        return createImageBitmap(file);
    }
}

function toBlob(canvas: HTMLCanvasElement): Promise<Blob | null> {
    return new Promise((resolve) =>
        canvas.toBlob(resolve, 'image/jpeg', PHOTO_QUALITY),
    );
}

function jpegName(name: string): string {
    const base = name.replace(/\.[^.]+$/, '') || 'foto';

    return `${base}.jpg`;
}

export async function compressPhoto(file: File): Promise<File> {
    if (
        !file.type.startsWith('image/') ||
        typeof createImageBitmap !== 'function'
    ) {
        return file;
    }

    let bitmap: ImageBitmap | null = null;

    try {
        bitmap = await decode(file);

        const scale = Math.min(
            1,
            PHOTO_MAX_SIDE / Math.max(bitmap.width, bitmap.height),
        );
        const width = Math.round(bitmap.width * scale);
        const height = Math.round(bitmap.height * scale);

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const context = canvas.getContext('2d');

        if (!context) {
            return file;
        }

        // Fondo blanco para PNG con transparencia (JPEG no tiene alfa).
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, width, height);
        context.imageSmoothingQuality = 'high';
        context.drawImage(bitmap, 0, 0, width, height);

        const blob = await toBlob(canvas);

        if (!blob) {
            return file;
        }

        // Si ya venía chica y en JPEG, no tiene caso perder calidad.
        if (
            scale === 1 &&
            file.type === 'image/jpeg' &&
            blob.size >= file.size
        ) {
            return file;
        }

        return new File([blob], jpegName(file.name), {
            type: 'image/jpeg',
            lastModified: Date.now(),
        });
    } catch {
        return file;
    } finally {
        bitmap?.close();
    }
}
