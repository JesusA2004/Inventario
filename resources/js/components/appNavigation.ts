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
const groups: AppNavGroup[] = [
    {
        items: [{ title: 'Inicio', href: dashboard(), icon: House }],
    },
    {
        title: 'Activos',
        items: [
            {
                title: 'Activos',
                href: '/activos',
                icon: Boxes,
                permission: 'ver-activos',
            },
            {
                title: 'Piezas',
                href: '/piezas',
                icon: Package,
                permission: 'ver-piezas',
            },
            {
                title: 'Mantenimiento',
                href: '/mantenimientos',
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
                icon: ScanLine,
                permission: 'ver-activos',
            },
            {
                title: 'Rondas',
                href: '/rondas',
                icon: Route,
                permission: 'ver-rondas',
            },
            {
                title: 'Etiquetas',
                href: '/etiquetas',
                icon: Printer,
                permission: 'ver-activos',
            },
            {
                title: 'Auditorías',
                href: '/auditorias',
                icon: ClipboardCheck,
                permission: 'ver-auditorias',
            },
            {
                title: 'Movimientos',
                href: '/movimientos',
                icon: ArrowLeftRight,
                permission: 'ver-activos',
            },
            {
                title: 'Reportes',
                href: '/reportes',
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
                icon: Shapes,
                permission: 'ver-catalogos',
            },
            {
                title: 'Marcas',
                href: '/marcas',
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
                icon: Cable,
                permission: 'ver-integraciones',
            },
            {
                title: 'Usuarios',
                href: '/usuarios',
                icon: ShieldCheck,
                permission: 'gestionar-usuarios',
            },
            {
                title: 'Roles y permisos',
                href: '/roles',
                icon: UserCog,
                permission: 'gestionar-usuarios',
            },
            {
                title: 'Configuración',
                href: '/configuracion',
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
