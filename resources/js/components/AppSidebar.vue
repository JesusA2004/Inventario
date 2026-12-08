<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Boxes,
    Cable,
    Building2,
    ClipboardCheck,
    FileBarChart,
    FileSignature,
    HelpCircle,
    Landmark,
    LayoutGrid,
    MapPin,
    Package,
    PackageOpen,
    Printer,
    Route,
    ScanLine,
    Settings,
    Shapes,
    ShieldCheck,
    Tag,
    Users,
    UsersRound,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCan } from '@/composables/useCan';
import { dashboard } from '@/routes';
import type { NavGroup } from '@/types';

const { can } = useCan();

const allGroups: NavGroup[] = [
    {
        title: 'Inicio',
        items: [
            { title: 'Panel', href: dashboard(), icon: LayoutGrid },
            { title: 'Ayuda', href: '/ayuda', icon: HelpCircle },
        ],
    },
    {
        title: 'Inventario',
        items: [
            {
                title: 'Activos',
                href: '/activos',
                icon: Boxes,
                permission: 'ver-activos',
            },
            {
                title: 'Consumibles',
                href: '/consumibles',
                icon: PackageOpen,
                permission: 'ver-consumibles',
            },
            {
                title: 'Piezas y refacciones',
                href: '/piezas',
                icon: Package,
                permission: 'ver-piezas',
            },
            {
                title: 'Préstamos',
                href: '/prestamos',
                icon: UsersRound,
                permission: 'ver-prestamos',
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
        title: 'Control patrimonial',
        items: [
            {
                title: 'Rondas de escaneo',
                href: '/rondas',
                icon: Route,
                permission: 'ver-rondas',
            },
            {
                title: 'Escanear QR',
                href: '/escanear',
                icon: ScanLine,
                permission: 'ver-activos',
            },
            {
                title: 'Centro de etiquetas',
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
                title: 'Responsivas',
                href: '/responsivas',
                icon: FileSignature,
                permission: 'ver-responsivas',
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
        title: 'Organización',
        items: [
            {
                title: 'Empresas',
                href: '/empresas',
                icon: Landmark,
                permission: 'ver-catalogos',
            },
            {
                title: 'Sucursales',
                href: '/sucursales',
                icon: Building2,
                permission: 'ver-catalogos',
            },
            {
                title: 'Áreas / departamentos',
                href: '/areas',
                icon: MapPin,
                permission: 'ver-catalogos',
            },
            {
                title: 'Responsables',
                href: '/responsables',
                icon: Users,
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
                title: 'Integración People',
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
                icon: Users,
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

const navGroups = computed(() =>
    allGroups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => can(item.permission)),
        }))
        .filter((group) => group.items.length > 0),
);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain
                v-for="group in navGroups"
                :key="group.title"
                :title="group.title"
                :items="group.items"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
