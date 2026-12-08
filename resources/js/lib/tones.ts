/**
 * Colores pastel por módulo (docs/DISENO.md, "Color por módulo").
 * Cada módulo tiene su color: el mismo tono aparece en el menú, en el
 * encabezado de la página y en sus tarjetas, para ubicarse de un vistazo.
 */
export const tones = [
    'sky',
    'mint',
    'lilac',
    'peach',
    'lemon',
    'rose',
    'aqua',
    'slate',
] as const;

export type Tone = (typeof tones)[number];

/** Fondo pastel + tinta del mismo tono (texto e íconos). */
export const toneClasses: Record<Tone, string> = {
    sky: 'bg-p-sky text-p-sky-ink',
    mint: 'bg-p-mint text-p-mint-ink',
    lilac: 'bg-p-lilac text-p-lilac-ink',
    peach: 'bg-p-peach text-p-peach-ink',
    lemon: 'bg-p-lemon text-p-lemon-ink',
    rose: 'bg-p-rose text-p-rose-ink',
    aqua: 'bg-p-aqua text-p-aqua-ink',
    slate: 'bg-p-slate text-p-slate-ink',
};

/** Sólo la tinta, para números y textos destacados. */
export const toneInk: Record<Tone, string> = {
    sky: 'text-p-sky-ink',
    mint: 'text-p-mint-ink',
    lilac: 'text-p-lilac-ink',
    peach: 'text-p-peach-ink',
    lemon: 'text-p-lemon-ink',
    rose: 'text-p-rose-ink',
    aqua: 'text-p-aqua-ink',
    slate: 'text-p-slate-ink',
};

/** Sólo el fondo pastel (manchas y fondos decorativos). */
export const toneBg: Record<Tone, string> = {
    sky: 'bg-p-sky',
    mint: 'bg-p-mint',
    lilac: 'bg-p-lilac',
    peach: 'bg-p-peach',
    lemon: 'bg-p-lemon',
    rose: 'bg-p-rose',
    aqua: 'bg-p-aqua',
    slate: 'bg-p-slate',
};

/** Equivalencias de los tonos anteriores (StatCard) a la paleta pastel. */
export const legacyTone: Record<string, Tone> = {
    default: 'sky',
    positive: 'mint',
    warning: 'lemon',
    destructive: 'rose',
};
