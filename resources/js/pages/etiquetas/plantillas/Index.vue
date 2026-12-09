<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Clock,
    Copy,
    EyeOff,
    LayoutTemplate,
    MoreHorizontal,
    Pencil,
    Plus,
    Printer,
    Star,
    Tags,
    Trash2,
} from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import LabelThumb from '@/components/labels/LabelThumb.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { FONT_STACKS } from '@/lib/labels/fonts';
import { formatMm } from '@/lib/labels/layout';
import type { LabelData, Plantilla } from '@/lib/labels/types';

defineProps<{
    plantillas: Plantilla[];
    sample: LabelData;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Etiquetas QR', href: '/etiquetas' },
            { title: 'Plantillas', href: '/etiquetas/plantillas' },
        ],
    },
});

const PAPER: Record<string, string> = {
    letter: 'Carta',
    a4: 'A4',
    oficio: 'Oficio',
    custom: 'Rollo / personalizado',
};

function duplicate(p: Plantilla) {
    router.post(`/etiquetas/plantillas/${p.id}/duplicar`);
}

function makeDefault(p: Plantilla) {
    router.post(
        `/etiquetas/plantillas/${p.id}/predeterminada`,
        {},
        { preserveScroll: true },
    );
}

function destroy(p: Plantilla) {
    if (
        window.confirm(
            `¿Eliminar la plantilla «${p.nombre}»? Las impresiones anteriores conservan su copia.`,
        )
    ) {
        router.delete(`/etiquetas/plantillas/${p.id}`, {
            preserveScroll: true,
        });
    }
}

function updated(value?: string | null): string {
    return value
        ? new Date(value).toLocaleDateString('es-MX', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          })
        : '';
}
</script>

<template>
    <Head title="Plantillas de etiqueta" />

    <div class="flex w-full flex-col gap-6">
        <PageHeader
            title="Plantillas de etiqueta"
            description="Diseños para hojas y rollos"
            :icon="LayoutTemplate"
            :count="plantillas.length"
            help-text="Cada plantilla define el tamaño de la etiqueta, su diseño (QR, textos, logotipo) y cómo se acomodan en la hoja: papel, márgenes y separación. La predeterminada es la que se propone al imprimir."
        >
            <template #actions>
                <div class="flex items-center gap-2">
                    <Button
                        variant="outline"
                        as-child
                        class="h-11 flex-1 rounded-xl sm:flex-none"
                    >
                        <Link href="/etiquetas"
                            ><Printer class="size-4" /> Imprimir</Link
                        >
                    </Button>
                    <Button
                        as-child
                        class="h-11 flex-1 rounded-xl px-5 sm:flex-none"
                    >
                        <Link href="/etiquetas/plantillas/crear"
                            ><Plus class="size-4" /> Nueva plantilla</Link
                        >
                    </Button>
                </div>
            </template>
        </PageHeader>

        <EmptyState
            v-if="plantillas.length === 0"
            :icon="Tags"
            title="Aún no hay plantillas"
            description="Parte de un diseño base."
        >
            <template #action>
                <Button as-child class="h-11 rounded-xl"
                    ><Link href="/etiquetas/plantillas/crear"
                        ><Plus class="size-4" /> Crear plantilla</Link
                    ></Button
                >
            </template>
        </EmptyState>

        <ul
            v-else
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
        >
            <li
                v-for="p in plantillas"
                :key="p.id ?? p.nombre"
                class="lift group relative flex flex-col overflow-hidden rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
                :class="!p.activo ? 'opacity-70' : ''"
            >
                <Link
                    :href="`/etiquetas/plantillas/${p.id}/editar`"
                    class="relative flex h-48 items-center justify-center bg-p-rose/40 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset"
                    :aria-label="`Editar ${p.nombre}`"
                    style="
                        background-image: radial-gradient(
                            color-mix(
                                    in srgb,
                                    var(--muted-foreground) 16%,
                                    transparent
                                )
                                1px,
                            transparent 1px
                        );
                        background-size: 12px 12px;
                    "
                >
                    <LabelThumb
                        class="transition-transform duration-300 group-hover:scale-[1.04]"
                        :ancho="p.ancho_mm"
                        :alto="p.alto_mm"
                        :radio="p.radio_mm"
                        :diseno="p.diseno"
                        :data="sample"
                        :fonts="FONT_STACKS"
                        :max-width="240"
                        :max-height="140"
                    />
                    <span
                        v-if="p.es_predeterminada"
                        class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 rounded-full bg-p-lemon px-2 py-0.5 text-[11px] font-medium text-p-lemon-ink"
                    >
                        <Star class="size-3 fill-current" />
                        Predeterminada
                    </span>
                    <span
                        v-if="!p.activo"
                        class="absolute top-2.5 right-2.5 inline-flex items-center gap-1 rounded-full bg-p-slate px-2 py-0.5 text-[11px] text-p-slate-ink"
                        ><EyeOff class="size-3" /> Oculta al imprimir</span
                    >
                </Link>

                <div
                    class="flex items-start gap-2 border-t border-border px-4 py-3"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-foreground">
                            {{ p.nombre }}
                        </p>
                        <p
                            class="mt-0.5 font-mono text-[11px] text-muted-foreground tabular-nums"
                        >
                            {{ formatMm(p.ancho_mm) }} ×
                            {{ formatMm(p.alto_mm) }} mm
                            <span class="font-sans">
                                · {{ p.layout?.per_page ?? 0 }} por hoja ·
                                {{ PAPER[p.hoja.papel] ?? p.hoja.papel }}
                            </span>
                        </p>
                        <p
                            v-if="p.descripcion"
                            class="mt-1.5 line-clamp-1 text-xs text-muted-foreground"
                            :title="p.descripcion"
                        >
                            {{ p.descripcion }}
                        </p>
                        <p
                            v-if="p.updated_at"
                            class="mt-1.5 flex items-center gap-1 text-[11px] text-muted-foreground/80"
                        >
                            <Clock class="size-3" />
                            {{ updated(p.updated_at)
                            }}<template v-if="p.editado_por">
                                · {{ p.editado_por }}</template
                            >
                        </p>
                    </div>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-10 shrink-0 rounded-xl"
                                :aria-label="`Acciones de ${p.nombre}`"
                            >
                                <MoreHorizontal class="size-4" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-56">
                            <DropdownMenuItem as-child>
                                <Link
                                    :href="`/etiquetas/plantillas/${p.id}/editar`"
                                    ><Pencil class="size-4" /> Editar
                                    diseño</Link
                                >
                            </DropdownMenuItem>
                            <DropdownMenuItem @select="duplicate(p)"
                                ><Copy class="size-4" />
                                Duplicar</DropdownMenuItem
                            >
                            <DropdownMenuItem
                                :disabled="p.es_predeterminada"
                                @select="makeDefault(p)"
                            >
                                <Star class="size-4" /> Usar como predeterminada
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                :disabled="p.es_predeterminada"
                                class="text-destructive focus:text-destructive"
                                @select="destroy(p)"
                            >
                                <Trash2 class="size-4" /> Eliminar
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </li>
        </ul>
    </div>
</template>
