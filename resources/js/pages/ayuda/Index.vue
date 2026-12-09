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
        tone: 'peach',
    },
    {
        title: 'Registra un activo',
        text: 'Activos, Nuevo activo: clave, tipo, marca, serie y ubicación.',
        icon: Boxes,
        tone: 'sky',
    },
    {
        title: 'Toma fotos',
        text: 'En la ficha del activo, con la cámara del celular.',
        icon: Camera,
        tone: 'lilac',
    },
    {
        title: 'Imprime el QR',
        text: 'En Etiquetas o en la ficha: elige tamaño y descarga el PDF.',
        icon: Printer,
        tone: 'rose',
    },
    {
        title: 'Escanea',
        text: 'Consulta el activo o registra hallazgos en campo.',
        icon: ScanLine,
        tone: 'mint',
    },
    {
        title: 'Asigna responsable',
        text: 'Desde la ficha, cuando el equipo cambie de dueño.',
        icon: UserCog,
        tone: 'aqua',
    },
    {
        title: 'Haz tus rondas',
        text: 'Revisa físicamente los equipos de tu ruta del día.',
        icon: Route,
        tone: 'lemon',
    },
    {
        title: 'Mantenimiento',
        text: 'Registra servicios, reparaciones y su costo.',
        icon: Wrench,
        tone: 'peach',
    },
    {
        title: 'Audita una sucursal',
        text: 'Escanea cada QR y marca lo encontrado o las diferencias.',
        icon: ClipboardCheck,
        tone: 'aqua',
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
        tone: 'mint',
    },
];

const concepts: Item[] = [
    {
        icon: Landmark,
        tone: 'peach',
        title: 'Empresa y sucursal',
        text: 'La empresa es la dueña legal; la sucursal, cada lugar físico donde tiene equipos.',
    },
    {
        icon: Users,
        tone: 'aqua',
        title: 'Responsable y usuario',
        text: 'El responsable tiene equipos asignados; el usuario inicia sesión. No siempre son la misma persona.',
    },
    {
        icon: Boxes,
        tone: 'sky',
        title: 'Activo y pieza',
        text: 'Activo es un equipo completo (laptop, monitor). Pieza es un componente (RAM, SSD, cargador).',
    },
    {
        icon: Layers,
        tone: 'lilac',
        title: 'Pieza ensamblada',
        text: 'Forma parte física de un activo; se ve en su pestaña Piezas.',
    },
    {
        icon: QrCode,
        tone: 'rose',
        title: 'QR permanente',
        text: 'No cambia aunque edites clave, responsable o ubicación.',
    },
    {
        icon: Tags,
        tone: 'lemon',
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
        tone: 'lilac',
        title: 'Historial',
        text: 'Cada cambio de responsable, ubicación o estado queda con fecha y usuario.',
    },
];

const tips: Item[] = [
    {
        title: 'Activos',
        icon: Boxes,
        tone: 'sky',
        text: 'Las tarjetas muestran la foto; la tabla sirve para comparar muchos campos.',
    },
    {
        title: 'Piezas',
        icon: Package,
        tone: 'lilac',
        text: 'Sin activo ligado, la pieza está suelta en almacén.',
    },
    {
        title: 'Auditorías',
        icon: ClipboardCheck,
        tone: 'aqua',
        text: 'Solo se escanea con la auditoría en progreso; finalízala al terminar.',
    },
    {
        title: 'Etiquetas',
        icon: Printer,
        tone: 'rose',
        text: 'Tamaño chico para accesorios, grande para laptops y monitores.',
    },
    {
        title: 'Reportes',
        icon: FileBarChart,
        tone: 'mint',
        text: 'El reporte de inventario se actualiza en vivo con tus filtros.',
    },
];
</script>

<template>
    <Head title="Ayuda" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader title="Ayuda" description="Guía rápida del sistema" />

        <Tabs default-value="inicio" class="w-full gap-4">
            <TabsList
                class="h-auto w-full justify-start gap-1 overflow-x-auto rounded-2xl p-1 sm:w-fit"
            >
                <TabsTrigger
                    value="inicio"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <ListOrdered class="size-4" />
                    Primeros pasos
                </TabsTrigger>
                <TabsTrigger
                    value="conceptos"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <Layers class="size-4" />
                    Conceptos
                </TabsTrigger>
                <TabsTrigger
                    value="tips"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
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
                        class="lift relative flex gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <IconTile :icon="step.icon" :tone="step.tone" />
                        <div class="min-w-0 flex-1 pr-6">
                            <p class="font-medium text-foreground">
                                {{ step.title }}
                            </p>
                            <p class="text-sm text-muted-foreground">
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
                        class="lift flex flex-col gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <IconTile :icon="concept.icon" :tone="concept.tone" />
                        <div>
                            <p class="font-medium text-foreground">
                                {{ concept.title }}
                            </p>
                            <p class="text-sm text-muted-foreground">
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
                        class="lift flex gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <IconTile :icon="tip.icon" :tone="tip.tone" />
                        <div class="min-w-0">
                            <p class="font-medium text-foreground">
                                {{ tip.title }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ tip.text }}
                            </p>
                        </div>
                    </div>
                </div>
            </TabsContent>
        </Tabs>
    </div>
</template>
