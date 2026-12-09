import {
    ArrowLeftRight,
    Boxes,
    Building2,
    Cable,
    ClipboardCheck,
    ClipboardPlus,
    FileBarChart,
    House,
    Package,
    PackagePlus,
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
import { computed, ref } from 'vue';
import { useCan } from '@/composables/useCan';
import { dashboard } from '@/routes';
import { create as createAsset } from '@/routes/assets';
import { create as createAudit } from '@/routes/audits';
import { index as maintenanceIndex } from '@/routes/mantenimientos';
import { create as createRonda } from '@/routes/rondas';
import { index as scannerIndex } from '@/routes/scanner';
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
            { title: 'Inicio', href: dashboard(), icon: House, tone: 'slate' },
        ],
    },
    {
        title: 'Activos',
        items: [
            {
                title: 'Activos',
                href: '/activos',
                tone: 'slate',
                icon: Boxes,
                permission: 'ver-activos',
            },
            {
                title: 'Piezas',
                href: '/piezas',
                tone: 'slate',
                icon: Package,
                permission: 'ver-piezas',
            },
            {
                title: 'Mantenimiento',
                href: '/mantenimientos',
                tone: 'slate',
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
                tone: 'slate',
                icon: ScanLine,
                permission: 'ver-activos',
            },
            {
                title: 'Rondas',
                href: '/rondas',
                tone: 'slate',
                icon: Route,
                permission: 'ver-rondas',
            },
            {
                title: 'Etiquetas',
                href: '/etiquetas',
                tone: 'slate',
                icon: Printer,
                permission: 'ver-activos',
            },
            {
                title: 'Auditorías',
                href: '/auditorias',
                tone: 'slate',
                icon: ClipboardCheck,
                permission: 'ver-auditorias',
            },
            {
                title: 'Movimientos',
                href: '/movimientos',
                tone: 'slate',
                icon: ArrowLeftRight,
                permission: 'ver-activos',
            },
            {
                title: 'Reportes',
                href: '/reportes',
                tone: 'slate',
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
                tone: 'slate',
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
                tone: 'slate',
                icon: Shapes,
                permission: 'ver-catalogos',
            },
            {
                title: 'Marcas',
                href: '/marcas',
                tone: 'slate',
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
                tone: 'slate',
                icon: Cable,
                permission: 'ver-integraciones',
            },
            {
                title: 'Usuarios',
                href: '/usuarios',
                tone: 'slate',
                icon: ShieldCheck,
                permission: 'gestionar-usuarios',
            },
            {
                title: 'Roles y permisos',
                href: '/roles',
                tone: 'slate',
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

/** Hrefs que ya están en la barra inferior del celular (no se repiten en "Más"). */
export const tabBarHrefs = ['/activos', '/escanear', '/movimientos'];

/*
 * Acciones rápidas: las comparten Inicio y la paleta de comandos. Cada una
 * es una ruta real y lleva el permiso que el backend exige para entrar.
 */
export const quickActions: NavItem[] = [
    {
        title: 'Escanear QR',
        description: 'Lee la etiqueta y mira de quién es el equipo',
        href: scannerIndex(),
        icon: ScanLine,
        permission: 'ver-activos',
    },
    {
        title: 'Registrar equipo',
        description: 'Da de alta un equipo nuevo con su foto',
        href: createAsset(),
        icon: PackagePlus,
        permission: 'crear-activos',
    },
    {
        title: 'Mantenimiento',
        description: 'Programa o revisa servicios y reparaciones',
        href: maintenanceIndex(),
        icon: Wrench,
        permission: 'ver-mantenimientos',
    },
    {
        title: 'Nueva ronda',
        description: 'Recorre un área y confirma qué equipos están',
        href: createRonda(),
        icon: Route,
        permission: 'gestionar-rondas',
    },
    {
        title: 'Nueva auditoría',
        description: 'Revisa equipo por equipo y anota diferencias',
        href: createAudit(),
        icon: ClipboardPlus,
        permission: 'gestionar-auditorias',
    },
];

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

    const actions = computed(() =>
        quickActions.filter((item) => can(item.permission)),
    );

    return { navGroups, actions, can };
}

/*
 * Paleta de comandos: un solo diálogo (GlobalSearch, montado en el layout)
 * que cualquier botón "Buscar" puede abrir.
 */
const paletteOpen = ref(false);

export function useCommandPalette() {
    return {
        open: paletteOpen,
        show: () => {
            paletteOpen.value = true;
        },
        toggle: () => {
            paletteOpen.value = !paletteOpen.value;
        },
    };
}

/** Atajo que se muestra junto a "Buscar": ⌘K en Mac, Ctrl K en el resto. */
export const paletteShortcut =
    typeof navigator !== 'undefined' &&
    /Mac|iPhone|iPad/.test(navigator.userAgent)
        ? '⌘K'
        : 'Ctrl K';
