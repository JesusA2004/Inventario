import type { ResultadoEscaneoValor } from '@/types/rondas';

/** Resultado del servidor, fallo de red o lectura en espera de conexión. */
type Kind = ResultadoEscaneoValor | 'error' | 'en_cola';

/**
 * Retroalimentación no visual de cada lectura: vibración y un tono corto.
 * Cada resultado tiene un patrón distinto para reconocerlo sin mirar.
 */
const vibration: Record<Kind, number[]> = {
    verificado: [60],
    duplicado: [30, 60, 30],
    fuera_de_ruta: [120, 80, 120],
    no_reconocido: [300],
    ronda_cerrada: [300],
    error: [300],
    en_cola: [30, 60, 30],
};

const tones: Record<Kind, Array<{ freq: number; ms: number }>> = {
    verificado: [{ freq: 1046, ms: 90 }],
    duplicado: [
        { freq: 660, ms: 60 },
        { freq: 660, ms: 60 },
    ],
    fuera_de_ruta: [
        { freq: 784, ms: 90 },
        { freq: 523, ms: 130 },
    ],
    no_reconocido: [{ freq: 220, ms: 260 }],
    ronda_cerrada: [{ freq: 220, ms: 260 }],
    error: [{ freq: 220, ms: 260 }],
    en_cola: [{ freq: 523, ms: 90 }],
};

let audioContext: AudioContext | null = null;

function context(): AudioContext | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const Ctor =
        window.AudioContext ??
        (window as unknown as { webkitAudioContext?: typeof AudioContext })
            .webkitAudioContext;

    if (!Ctor) {
        return null;
    }

    audioContext ??= new Ctor();

    return audioContext;
}

/** Debe llamarse desde un gesto del usuario para desbloquear el audio en iOS. */
export function unlockAudio(): void {
    const ctx = context();

    if (ctx && ctx.state === 'suspended') {
        void ctx.resume();
    }
}

export function beep(kind: Kind): void {
    const ctx = context();

    if (!ctx) {
        return;
    }

    let start = ctx.currentTime;

    for (const tone of tones[kind]) {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        const duration = tone.ms / 1000;

        osc.type = 'sine';
        osc.frequency.value = tone.freq;
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(0.25, start + 0.01);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
        osc.connect(gain).connect(ctx.destination);
        osc.start(start);
        osc.stop(start + duration + 0.02);
        start += duration + 0.05;
    }
}

export function vibrate(kind: Kind): void {
    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        navigator.vibrate(vibration[kind]);
    }
}

/**
 * Misma lógica que la pantalla general de escaneo: URL de la etiqueta
 * (…/a/{id}) o el identificador crudo. El servidor vuelve a validar.
 */
export function normalizeScan(text: string): string {
    return text.trim();
}

export function scanKey(text: string): string {
    const match = text.match(/\/a\/([^/?#\s]+)/);

    return (match ? match[1] : text.trim()).toUpperCase();
}
