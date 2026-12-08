import type { LabelData } from './types';

/**
 * Mismo criterio que LabelTemplateService::resolvePlaceholders(): si todos
 * los marcadores de un texto quedan vacíos se omite el texto completo, y se
 * quitan los separadores que quedan colgando.
 */
export function resolvePlaceholders(text: string, data: LabelData): string {
    let found = 0;
    let filled = 0;

    let result = text.replace(/\{([a-z_]+)\}/g, (match, key: string) => {
        if (!(key in data)) {
            return match;
        }

        found++;
        const value = (data[key] ?? '').trim();

        if (value !== '') {
            filled++;
        }

        return value;
    });

    if (found > 0 && filled === 0) {
        return '';
    }

    if (found > filled) {
        const sep = '[·•|/,–—]';
        result = result
            .replace(new RegExp(`\\s*${sep}\\s*(?=${sep})`, 'gu'), '')
            .replace(new RegExp(`^\\s*${sep}\\s*|\\s*${sep}\\s*$`, 'gu'), '');
    }

    return result.replace(/\s{2,}/g, ' ').trim();
}
