import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import type { Tone } from '@/lib/tones';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    /** Permiso requerido para mostrar el acceso (sólo UX; el backend autoriza). */
    permission?: string;
    /** Color pastel del módulo (ver lib/tones.ts). */
    tone?: Tone;
    /** Una línea que explica para qué sirve (accesos de Inicio). */
    description?: string;
};

export type NavGroup = {
    title: string;
    items: NavItem[];
};
