/**
 * Pilas tipográficas de las etiquetas (espejo de
 * LabelTemplateService::FONTS). Fuentes del sistema: el render en pantalla,
 * en el navegador al imprimir y en Browsershot usa las mismas.
 */
export const FONT_STACKS: Record<string, string> = {
    sans: '"Helvetica Neue", Arial, "Liberation Sans", "Nimbus Sans", sans-serif',
    condensada:
        '"Bahnschrift SemiCondensed", "Roboto Condensed", "Arial Narrow", "Liberation Sans Narrow", sans-serif',
    mono: 'Consolas, "JetBrains Mono", "DejaVu Sans Mono", "Liberation Mono", monospace',
    serif: 'Georgia, "DejaVu Serif", "Liberation Serif", serif',
};
