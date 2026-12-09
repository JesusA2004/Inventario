<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Ban,
    Boxes,
    Building2,
    Camera,
    ClipboardCheck,
    FileBarChart,
    Landmark,
    Layers,
    Lightbulb,
    ListOrdered,
    Package,
    Printer,
    QrCode,
    Route,
    ScanLine,
    SlidersHorizontal,
    Tags,
    UserCog,
    Users,
    Wrench,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import IconTile from '@/components/IconTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import type { Tone } from '@/lib/tones';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Ayuda', href: '/ayuda' }] },
});

type Item = { title: string; text: string; icon: LucideIcon; tone: Tone };

const steps: Item[] = [
    {
        title: 'Organización desde People',
        text: 'Empresas, sucursales, áreas y personas llegan solas al sincronizar.',
        icon: Building2,
        tone: 'slate',
    },
    {
        title: 'Registra un activo',
        text: 'Activos, Nuevo activo: clave, tipo, marca, serie y ubicación.',
        icon: Boxes,
        tone: 'slate',
    },
    {
        title: 'Toma fotos',
        text: 'En la ficha del activo, con la cámara del celular.',
        icon: Camera,
        tone: 'slate',
    },
    {
        title: 'Imprime el QR',
        text: 'En Etiquetas o en la ficha: elige tamaño y descarga el PDF.',
        icon: Printer,
        tone: 'slate',
    },
    {
        title: 'Escanea',
        text: 'Consulta el activo o registra hallazgos en campo.',
        icon: ScanLine,
        tone: 'slate',
    },
    {
        title: 'Asigna responsable',
        text: 'Desde la ficha, cuando el equipo cambie de dueño.',
        icon: UserCog,
        tone: 'slate',
    },
    {
        title: 'Haz tus rondas',
        text: 'Revisa físicamente los equipos de tu ruta del día.',
        icon: Route,
        tone: 'slate',
    },
    {
        title: 'Mantenimiento',
        text: 'Registra servicios, reparaciones y su costo.',
        icon: Wrench,
        tone: 'slate',
    },
    {
        title: 'Audita una sucursal',
        text: 'Escanea cada QR y marca lo encontrado o las diferencias.',
        icon: ClipboardCheck,
        tone: 'slate',
    },
    {
        title: 'Da de baja',
        text: 'Motivo, fecha y notas quedan en el historial.',
        icon: Ban,
        tone: 'slate',
    },
    {
        title: 'Genera reportes',
        text: 'Exporta a PDF o Excel lo que ves filtrado.',
        icon: FileBarChart,
        tone: 'slate',
    },
];

const concepts: Item[] = [
    {
        icon: Landmark,
        tone: 'slate',
        title: 'Empresa y sucursal',
        text: 'La empresa es la dueña legal; la sucursal, cada lugar físico donde tiene equipos.',
    },
    {
        icon: Users,
        tone: 'slate',
        title: 'Responsable y usuario',
        text: 'El responsable tiene equipos asignados; el usuario inicia sesión. No siempre son la misma persona.',
    },
    {
        icon: Boxes,
        tone: 'slate',
        title: 'Activo y pieza',
        text: 'Activo es un equipo completo (laptop, monitor). Pieza es un componente (RAM, SSD, cargador).',
    },
    {
        icon: Layers,
        tone: 'slate',
        title: 'Pieza ensamblada',
        text: 'Forma parte física de un activo; se ve en su pestaña Piezas.',
    },
    {
        icon: QrCode,
        tone: 'slate',
        title: 'QR permanente',
        text: 'No cambia aunque edites clave, responsable o ubicación.',
    },
    {
        icon: Tags,
        tone: 'slate',
        title: 'Etiquetas en lote',
        text: 'Marca varios equipos y genera un solo PDF con todas sus etiquetas.',
    },
    {
        icon: SlidersHorizontal,
        tone: 'slate',
        title: 'Filtros',
        text: 'Se combinan entre sí; "Limpiar filtros" los quita de un clic.',
    },
    {
        icon: ArrowLeftRight,
        tone: 'slate',
        title: 'Historial',
        text: 'Cada cambio de responsable, ubicación o estado queda con fecha y usuario.',
    },
];

const tips: Item[] = [
    {
        title: 'Activos',
        icon: Boxes,
        tone: 'slate',
        text: 'Las tarjetas muestran la foto; la tabla sirve para comparar muchos campos.',
    },
    {
        title: 'Piezas',
        icon: Package,
        tone: 'slate',
        text: 'Sin activo ligado, la pieza está suelta en almacén.',
    },
    {
        title: 'Auditorías',
        icon: ClipboardCheck,
        tone: 'slate',
        text: 'Solo se escanea con la auditoría en progreso; finalízala al terminar.',
    },
    {
        title: 'Etiquetas',
        icon: Printer,
        tone: 'slate',
        text: 'Tamaño chico para accesorios, grande para laptops y monitores.',
    },
    {
        title: 'Reportes',
        icon: FileBarChart,
        tone: 'slate',
        text: 'El reporte de inventario se actualiza en vivo con tus filtros.',
    },
];
</script>

<template>
    <Head title="Ayuda" />

    <div class="flex w-full flex-col gap-4 lg:gap-5">
        <PageHeader title="Ayuda" description="Guía rápida del sistema" />

        <Tabs default-value="inicio" class="w-full gap-4">
            <TabsList class="w-full justify-start overflow-x-auto sm:w-fit">
                <TabsTrigger value="inicio" class="flex-none gap-2 px-3">
                    <ListOrdered class="size-4" />
                    Primeros pasos
                </TabsTrigger>
                <TabsTrigger value="conceptos" class="flex-none gap-2 px-3">
                    <Layers class="size-4" />
                    Conceptos
                </TabsTrigger>
                <TabsTrigger value="tips" class="flex-none gap-2 px-3">
                    <Lightbulb class="size-4" />
                    Tips
                </TabsTrigger>
            </TabsList>

            <TabsContent value="inicio">
                <ol
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
                >
                    <li
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="relative flex gap-3 rounded-xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <IconTile :icon="step.icon" :tone="step.tone" />
                        <div class="min-w-0 flex-1 pr-6">
                            <p class="text-sm font-medium text-foreground">
                                {{ step.title }}
                            </p>
                            <p
                                class="mt-0.5 text-[13px] leading-relaxed text-muted-foreground"
                            >
                                {{ step.text }}
                            </p>
                        </div>
                        <span
                            class="absolute top-3 right-3 grid size-6 place-items-center rounded-full bg-muted text-xs font-semibold text-muted-foreground tabular-nums"
                            >{{ index + 1 }}</span
                        >
                    </li>
                </ol>
            </TabsContent>

            <TabsContent value="conceptos">
                <div
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
                >
                    <div
                        v-for="concept in concepts"
                        :key="concept.title"
                        class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <IconTile :icon="concept.icon" :tone="concept.tone" />
                        <div>
                            <p class="text-sm font-medium text-foreground">
                                {{ concept.title }}
                            </p>
                            <p
                                class="mt-0.5 text-[13px] leading-relaxed text-muted-foreground"
                            >
                                {{ concept.text }}
                            </p>
                        </div>
                    </div>
                </div>
            </TabsContent>

            <TabsContent value="tips">
                <div
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
                >
                    <div
                        v-for="tip in tips"
                        :key="tip.title"
                        class="flex gap-3 rounded-xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <IconTile :icon="tip.icon" :tone="tip.tone" />
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-foreground">
                                {{ tip.title }}
                            </p>
                            <p
                                class="mt-0.5 text-[13px] leading-relaxed text-muted-foreground"
                            >
                                {{ tip.text }}
                            </p>
                        </div>
                    </div>
                </div>
            </TabsContent>
        </Tabs>
    </div>
</template>
