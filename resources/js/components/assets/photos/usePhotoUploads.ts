import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive } from 'vue';
import { toast } from 'vue-sonner';
import { compressPhoto } from './compressPhoto';

export type PendingPhotoStatus =
    'preparing' | 'queued' | 'uploading' | 'done' | 'error';

export type PendingPhoto = {
    key: number;
    preview: string;
    file: File | null;
    status: PendingPhotoStatus;
    progress: number;
    error: string | null;
};

let nextKey = 1;

function xsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : null;
}

function firstError(payload: unknown): string {
    const data = payload as {
        message?: string;
        errors?: Record<string, string[]>;
    } | null;
    const first = data?.errors ? Object.values(data.errors)[0]?.[0] : null;

    return first ?? data?.message ?? 'No se pudo subir.';
}

/**
 * Sube una foto con XMLHttpRequest para poder mostrar el avance real.
 * Usa `files[]` del endpoint de archivos del activo y pide JSON, así el
 * servidor no redirige ni re-renderiza la página por cada foto.
 */
function uploadOne(
    url: string,
    file: File,
    onProgress: (value: number) => void,
): Promise<void> {
    return new Promise((resolve, reject) => {
        const body = new FormData();
        body.append('type', 'foto');
        body.append('files[]', file, file.name);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', url);
        xhr.withCredentials = true;
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        const token = xsrfToken();

        if (token) {
            xhr.setRequestHeader('X-XSRF-TOKEN', token);
        }

        xhr.upload.onprogress = (event) => {
            if (event.lengthComputable) {
                onProgress(event.loaded / event.total);
            }
        };

        xhr.onload = () => {
            if (xhr.status >= 200 && xhr.status < 300) {
                onProgress(1);
                resolve();

                return;
            }

            let payload: unknown = null;

            try {
                payload = JSON.parse(xhr.responseText);
            } catch {
                // respuesta no JSON (p. ej. 413 del servidor web)
            }

            reject(
                new Error(
                    xhr.status === 403
                        ? 'No tienes permiso para subir fotos.'
                        : xhr.status === 413
                          ? 'La foto es demasiado grande.'
                          : firstError(payload),
                ),
            );
        };

        xhr.onerror = () => reject(new Error('Sin conexión. Reintenta.'));
        xhr.send(body);
    });
}

/**
 * Cola de fotos de un activo: se comprimen en el teléfono y se suben una por
 * una en cuanto se toman, con avance por foto. Al terminar la tanda, se
 * recarga solo el activo para que aparezcan en la galería.
 */
export function usePhotoUploads(assetPublicId: () => string) {
    const items = reactive<PendingPhoto[]>([]);
    let running = false;

    const url = () => `/activos/${assetPublicId()}/archivos`;

    const total = computed(() => items.length);
    const doneCount = computed(
        () => items.filter((item) => item.status === 'done').length,
    );
    const failedCount = computed(
        () => items.filter((item) => item.status === 'error').length,
    );
    const busy = computed(() =>
        items.some((item) =>
            ['preparing', 'queued', 'uploading'].includes(item.status),
        ),
    );

    function find(key: number): PendingPhoto | undefined {
        return items.find((item) => item.key === key);
    }

    async function pump() {
        if (running) {
            return;
        }

        running = true;
        let uploaded = 0;

        try {
            let next = items.find((item) => item.status === 'queued');

            while (next) {
                const current = next;
                current.status = 'uploading';
                current.progress = 0;

                try {
                    await uploadOne(url(), current.file as File, (value) => {
                        current.progress = value;
                    });
                    current.status = 'done';
                    current.file = null;
                    uploaded++;
                } catch (error) {
                    current.status = 'error';
                    current.error = (error as Error).message;
                }

                next = items.find((item) => item.status === 'queued');
            }
        } finally {
            running = false;
        }

        if (uploaded > 0) {
            router.reload({ only: ['asset'] });
        }

        if (!busy.value && failedCount.value === 0 && doneCount.value > 0) {
            toast.success(
                doneCount.value === 1
                    ? 'Foto guardada.'
                    : `${doneCount.value} fotos guardadas.`,
            );
            setTimeout(clearFinished, 1600);
        }
    }

    async function add(files: Iterable<File>) {
        const accepted = Array.from(files).filter((file) =>
            file.type.startsWith('image/'),
        );

        const fresh = accepted.map((file) => {
            const item: PendingPhoto = {
                key: nextKey++,
                preview: URL.createObjectURL(file),
                file,
                status: 'preparing',
                progress: 0,
                error: null,
            };
            items.push(item);

            return item;
        });

        // Comprimir en orden: cada foto entra a la cola en cuanto está lista.
        for (const pending of fresh) {
            const item = find(pending.key);

            if (!item || !item.file) {
                continue;
            }

            const compressed = await compressPhoto(item.file);
            const still = find(pending.key);

            if (!still) {
                continue;
            }

            still.file = compressed;
            still.status = 'queued';
            void pump();
        }
    }

    function retry(key: number) {
        const item = find(key);

        if (item && item.status === 'error' && item.file) {
            item.status = 'queued';
            item.error = null;
            void pump();
        }
    }

    function remove(key: number) {
        const index = items.findIndex((item) => item.key === key);

        if (index === -1 || items[index].status === 'uploading') {
            return;
        }

        URL.revokeObjectURL(items[index].preview);
        items.splice(index, 1);
    }

    function clearFinished() {
        for (const item of [...items]) {
            if (item.status === 'done') {
                remove(item.key);
            }
        }
    }

    function clearAll() {
        for (const item of [...items]) {
            remove(item.key);
        }
    }

    onBeforeUnmount(() => {
        items.forEach((item) => URL.revokeObjectURL(item.preview));
    });

    return {
        items,
        total,
        doneCount,
        failedCount,
        busy,
        add,
        retry,
        remove,
        clearFinished,
        clearAll,
    };
}

export type PhotoUploads = ReturnType<typeof usePhotoUploads>;
