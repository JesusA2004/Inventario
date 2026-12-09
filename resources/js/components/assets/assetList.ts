import {
    Cable,
    Camera,
    Cpu,
    HardDrive,
    Keyboard,
    Laptop,
    Monitor,
    Mouse,
    Package,
    Printer,
    Router,
    Server,
    Smartphone,
    Tablet,
    Tv,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import type { AssetListItem } from '@/types/assets';

/** Acción de fila: la misma lista alimenta el menú "⋯" y el clic derecho. */
export type AssetAction = {
    key: string;
    label: string;
    icon: LucideIcon;
    run: (asset: AssetListItem) => void;
    separatorBefore?: boolean;
};

export type AssetGroup = {
    key: string;
    label: string;
    items: AssetListItem[];
};

/* Ícono de la categoría por palabra clave del nombre del tipo. */
const iconRules: [RegExp, LucideIcon][] = [
    [/lap|port[aá]til|notebook/, Laptop],
    [/monitor|pantalla|display/, Monitor],
    [/tel|cel|phone|m[oó]vil|smart/, Smartphone],
    [/tablet|ipad/, Tablet],
    [/impres|printer|multifun/, Printer],
    [/server|servidor|nas\b/, Server],
    [/router|switch|red\b|wifi|access|modem|m[oó]dem/, Router],
    [/teclado|keyboard/, Keyboard],
    [/mouse|rat[oó]n/, Mouse],
    [/c[aá]mara|camera|cctv|dvr/, Camera],
    [/disco|ssd|hdd|usb|memoria/, HardDrive],
    [/tv|televis|proyector/, Tv],
    [/cable|cargador|adaptador/, Cable],
    [/cpu|desktop|escritorio|pc\b|c[oó]mputo|torre/, Cpu],
];

export function assetTypeIcon(typeName?: string | null): LucideIcon {
    const text = (typeName ?? '').toLowerCase();

    return iconRules.find(([pattern]) => pattern.test(text))?.[1] ?? Package;
}

/** "Marca · Modelo", o el tipo si no hay ninguno de los dos. */
export function assetSubtitle(asset: AssetListItem): string {
    const parts = [asset.brand?.name, asset.model].filter(Boolean);

    return parts.length ? parts.join(' · ') : (asset.assetType?.name ?? '');
}

/** "Sucursal · Área" con lo que haya. */
export function assetPlace(asset: AssetListItem): string {
    return [asset.branch?.name, asset.department?.name]
        .filter(Boolean)
        .join(' · ');
}

export function formatShortDate(value?: string | null): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value.length === 10 ? `${value}T00:00:00` : value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return date.toLocaleDateString('es-MX', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

export function personInitials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase())
        .join('');
}

/* Mismas clases que DropdownMenuItem, para el menú contextual (reka-ui). */
export const menuItemClass =
    'relative flex cursor-default items-center gap-2 rounded-sm px-2 py-1.5 text-sm outline-hidden select-none data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0 [&_svg]:text-muted-foreground';
