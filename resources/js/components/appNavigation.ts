import {
    ArrowLeftRight,
    Boxes,
    Building2,
    Cable,
    ClipboardCheck,
    FileBarChart,
    House,
    Package,
    Printer,
    Route,
    ScanLine,
    Settings,
    Shapes,
    ShieldCheck,
    Tag,
    UserCog,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import { useCan } from '@/composables/useCan';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

/** Grupo del menú; sin título se dibuja como acceso suelto. */
export type AppNavGroup = {
    title?: string;
    items: NavItem[];
};

/*
 * Menú principal (docs/DISENO.md, "Navegación"). Responsivas, Préstamos y
 * Consumibles quedan fuera del menú a propósito: sus rutas siguen vivas.
 */
export const groups: AppNavGroup[] = [
    {
        items: [
            { title: 'Inicio', href: dashboard(), icon: House, tone: 'sky' },
        ],
    },
    {
        title: 'Activos',
        items: [
            {
                title: 'Activos',
                href: '/activos',
                tone: 'sky',
                icon: Boxes,
                permission: 'ver-activos',
            },
            {
                title: 'Piezas',
                href: '/piezas',
                tone: 'lilac',
                icon: Package,
                permission: 'ver-piezas',
            },
            {
                title: 'Mantenimiento',
                href: '/mantenimientos',
                tone: 'peach',
                icon: Wrench,
                permission: 'ver-mantenimientos',
            },
        ],
    },
    {
        title: 'Control',
        items: [
            {
                title: 'Escanear',
                href: '/escanear',
                tone: 'mint',
                icon: ScanLine,
                permission: 'ver-activos',
            },
            {
                title: 'Rondas',
                href: '/rondas',
                tone: 'lemon',
                icon: Route,
                permission: 'ver-rondas',
            },
            {
                title: 'Etiquetas',
                href: '/etiquetas',
                tone: 'rose',
                icon: Printer,
                permission: 'ver-activos',
            },
            {
                title: 'Auditorías',
                href: '/auditorias',
                tone: 'aqua',
                icon: ClipboardCheck,
                permission: 'ver-auditorias',
            },
            {
                title: 'Movimientos',
                href: '/movimientos',
                tone: 'lilac',
                icon: ArrowLeftRight,
                permission: 'ver-activos',
            },
            {
                title: 'Reportes',
                href: '/reportes',
                tone: 'mint',
                icon: FileBarChart,
                permission: 'ver-reportes',
            },
        ],
    },
    {
        items: [
            {
                title: 'Organización',
                href: '/organizacion',
                tone: 'peach',
                icon: Building2,
                permission: 'ver-catalogos',
            },
        ],
    },
    {
        title: 'Catálogos',
        items: [
            {
                title: 'Tipos de activo',
                href: '/tipos-activo',
                tone: 'lilac',
                icon: Shapes,
                permission: 'ver-catalogos',
            },
            {
                title: 'Marcas',
                href: '/marcas',
                tone: 'rose',
                icon: Tag,
                permission: 'ver-catalogos',
            },
        ],
    },
    {
        title: 'Administración',
        items: [
            {
                title: 'People',
                href: '/integraciones/people',
                tone: 'aqua',
                icon: Cable,
                permission: 'ver-integraciones',
            },
            {
                title: 'Usuarios',
                href: '/usuarios',
                tone: 'sky',
                icon: ShieldCheck,
                permission: 'gestionar-usuarios',
            },
            {
                title: 'Roles y permisos',
                href: '/roles',
                tone: 'lilac',
                icon: UserCog,
                permission: 'gestionar-usuarios',
            },
            {
                title: 'Configuración',
                href: '/configuracion',
                tone: 'slate',
                icon: Settings,
                permission: 'gestionar-configuracion',
            },
        ],
    },
];

/** Hrefs que ya están en la barra inferior del celular. */
export const tabBarHrefs = ['/escanear', '/activos', '/rondas'];

/** Menú filtrado por los permisos de quien está dentro. */
export function useAppNavigation() {
    const { can } = useCan();

    const navGroups = computed(() =>
        groups
            .map((group) => ({
                ...group,
                items: group.items.filter((item) => can(item.permission)),
            }))
            .filter((group) => group.items.length > 0),
    );

    return { navGroups, can };
}
