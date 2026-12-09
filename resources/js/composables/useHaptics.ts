/**
 * Vibración corta para confirmar acciones de campo sin mirar la pantalla.
 * En iOS Safari `navigator.vibrate` no existe: las funciones no hacen nada.
 */
const patterns = {
    /** Lectura aceptada. */
    success: [45],
    /** Aviso: ya leído, fuera de lugar. */
    warning: [30, 60, 30],
    /** Código desconocido o fallo. */
    error: [220],
    /** Toque de un control. */
    tap: [12],
} as const;

export type HapticPattern = keyof typeof patterns;

export function haptic(pattern: HapticPattern | number[]): void {
    if (typeof navigator === 'undefined' || !('vibrate' in navigator)) {
        return;
    }

    try {
        navigator.vibrate(
            typeof pattern === 'string' ? [...patterns[pattern]] : pattern,
        );
    } catch {
        // Algunos navegadores lo bloquean sin gesto previo del usuario.
    }
}

export function useHaptics() {
    const supported =
        typeof navigator !== 'undefined' && 'vibrate' in navigator;

    return { supported, haptic };
}
