<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    CheckCircle2,
    MoreHorizontal,
    Pencil,
    Play,
    Wrench,
    XCircle,
} from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import CancelarMantenimientoDialog from '@/components/mantenimiento/CancelarMantenimientoDialog.vue';
import CompletarMantenimientoSheet from '@/components/mantenimiento/CompletarMantenimientoSheet.vue';
import {
    formatDate,
    formatMoney,
    parseLocalDate,
} from '@/components/mantenimiento/formato';
import MantenimientoSheet from '@/components/mantenimiento/MantenimientoSheet.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { statusColorClass } from '@/lib/statusColors';
import type {
    Mantenimiento,
    MantenimientoOptions,
} from '@/types/mantenimiento';

withDefaults(
    defineProps<{
        mantenimientos: Mantenimiento[];
        options: MantenimientoOptions | null;
        showAsset?: boolean;
    }>(),
    { showAsset: false },
);

const mesCorto = new Intl.DateTimeFormat('es-MX', { month: 'short' });

/** Día y mes para el cuadro de fecha de las tarjetas (celular). */
function fechaPartes(m: Mantenimiento) {
    const fecha = parseLocalDate(m.realizado_en ?? m.programado_para);

    return {
        dia: fecha.getDate(),
        mes: mesCorto.format(fecha).replace('.', ''),
    };
}

function abierto(m: Mantenimiento): boolean {
    return m.estado.value === 'programado' || m.estado.value === 'en_proceso';
}

const seleccionado = ref<Mantenimiento | null>(null);
const editarOpen = ref(false);
const completarOpen = ref(false);
const cancelarOpen = ref(false);
const iniciarOpen = ref(false);
const iniciando = ref(false);

function abrir(
    m: Mantenimiento,
    accion: 'editar' | 'completar' | 'cancelar' | 'iniciar',
) {
    seleccionado.value = m;
    editarOpen.value = accion === 'editar';
    completarOpen.value = accion === 'completar';
    cancelarOpen.value = accion === 'cancelar';
    iniciarOpen.value = accion === 'iniciar';
}

function iniciar() {
    if (!seleccionado.value) {
        return;
    }

    iniciando.value = true;
    router.post(
        `/mantenimientos/${seleccionado.value.id}/iniciar`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                iniciando.value = false;
                iniciarOpen.value = false;
            },
        },
    );
}
</script>

<template>
    <!-- Celular: tarjetas -->
    <ul class="grid gap-2.5 sm:grid-cols-2 md:hidden">
        <li
            v-for="m in mantenimientos"
            :key="m.id"
            class="flex flex-col gap-3 rounded-2xl border border-border bg-card p-3 shadow-[var(--shadow-soft)]"
        >
            <div class="flex items-start gap-3">
                <span
                    class="grid size-12 shrink-0 place-content-center rounded-xl text-center leading-none"
                    :class="
                        statusColorClass(m.vencido ? 'red' : m.estado.color)
                    "
                >
                    <span class="text-lg font-semibold tabular-nums">{{
                        fechaPartes(m).dia
                    }}</span>
                    <span class="text-[11px] font-medium">{{
                        fechaPartes(m).mes
                    }}</span>
                </span>
                <div class="min-w-0 flex-1">
                    <Link
                        v-if="showAsset && m.asset"
                        :href="`/activos/${m.asset.public_id}`"
                        class="block truncate font-medium text-foreground hover:underline"
                        >{{ m.asset.name }}</Link
                    >
                    <p
                        v-else
                        class="flex items-center gap-1.5 truncate font-medium text-foreground"
                    >
                        <Wrench class="size-4 shrink-0 text-ink-3" />
                        {{ m.tipo.label }}
                    </p>
                    <p
                        class="truncate text-sm text-muted-foreground"
                        :title="m.solucion ?? m.descripcion ?? undefined"
                    >
                        {{
                            m.solucion ??
                            m.descripcion ??
                            m.proveedor ??
                            formatDate(m.programado_para)
                        }}
                    </p>
                </div>
                <span
                    v-if="m.costo !== null && m.costo !== undefined"
                    class="shrink-0 text-sm font-medium tabular-nums"
                    >{{ formatMoney(m.costo) }}</span
                >
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <StatusBadge v-if="m.vencido" label="Vencido" color="red" />
                <StatusBadge
                    v-if="showAsset"
                    :label="m.tipo.label"
                    :color="m.tipo.color"
                />
                <StatusBadge :label="m.estado.label" :color="m.estado.color" />
            </div>
            <div v-if="options && abierto(m)" class="flex gap-2">
                <Button
                    v-if="m.estado.value === 'programado'"
                    variant="outline"
                    class="h-11 flex-1 rounded-xl"
                    @click="abrir(m, 'iniciar')"
                >
                    <Play class="size-4" />
                    Iniciar
                </Button>
                <Button
                    v-else
                    class="h-11 flex-1 rounded-xl"
                    @click="abrir(m, 'completar')"
                >
                    <CheckCircle2 class="size-4" />
                    Completar
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            class="size-11 rounded-xl"
                            aria-label="Más acciones"
                        >
                            <MoreHorizontal class="size-5" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        class="w-60 rounded-2xl p-1.5"
                    >
                        <DropdownMenuItem
                            v-if="m.estado.value === 'programado'"
                            class="min-h-11 gap-3 rounded-xl px-3"
                            @click="abrir(m, 'completar')"
                        >
                            <CheckCircle2 />
                            Completar sin iniciar
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="min-h-11 gap-3 rounded-xl px-3"
                            @click="abrir(m, 'editar')"
                        >
                            <Pencil />
                            Editar
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            variant="destructive"
                            class="min-h-11 gap-3 rounded-xl px-3"
                            @click="abrir(m, 'cancelar')"
                        >
                            <XCircle />
                            Cancelar mantenimiento
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
            <p v-else-if="m.completer" class="text-xs text-muted-foreground">
                Cerró {{ m.completer }}
            </p>
        </li>
    </ul>

    <!-- Escritorio: tabla -->
    <div
        class="hidden overflow-x-auto rounded-[20px] border border-border bg-card shadow-[var(--shadow-soft)] md:block"
    >
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead class="w-32 pl-5">Fecha</TableHead>
                    <TableHead v-if="showAsset">Activo</TableHead>
                    <TableHead>Tipo y estado</TableHead>
                    <TableHead class="hidden md:table-cell">Detalle</TableHead>
                    <TableHead class="hidden lg:table-cell"
                        >Proveedor / técnico</TableHead
                    >
                    <TableHead class="hidden text-right sm:table-cell"
                        >Costo</TableHead
                    >
                    <TableHead v-if="options" class="w-px text-right">
                        <span class="sr-only">Acciones</span>
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow
                    v-for="m in mantenimientos"
                    :key="m.id"
                    class="text-sm"
                >
                    <TableCell class="py-2.5 pl-5 align-top whitespace-nowrap">
                        <p class="font-medium text-foreground tabular-nums">
                            {{
                                formatDate(m.realizado_en ?? m.programado_para)
                            }}
                        </p>
                        <p
                            v-if="m.realizado_en"
                            class="text-xs text-muted-foreground"
                        >
                            Programado {{ formatDate(m.programado_para) }}
                        </p>
                        <StatusBadge
                            v-if="m.vencido"
                            label="Vencido"
                            color="red"
                            class="mt-1"
                        />
                    </TableCell>
                    <TableCell v-if="showAsset" class="py-2 align-top">
                        <Link
                            v-if="m.asset"
                            :href="`/activos/${m.asset.public_id}`"
                            class="block max-w-56 rounded-sm hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <span
                                class="font-mono text-xs text-muted-foreground"
                                >{{ m.asset.internal_code }}</span
                            >
                            <span class="block truncate text-foreground">{{
                                m.asset.name
                            }}</span>
                        </Link>
                    </TableCell>
                    <TableCell class="py-2 align-top">
                        <div class="flex flex-wrap gap-1">
                            <StatusBadge
                                :label="m.tipo.label"
                                :color="m.tipo.color"
                            />
                            <StatusBadge
                                :label="m.estado.label"
                                :color="m.estado.color"
                            />
                        </div>
                    </TableCell>
                    <TableCell
                        class="hidden max-w-80 py-2 align-top md:table-cell"
                    >
                        <p
                            v-if="m.solucion"
                            class="line-clamp-2 whitespace-normal text-foreground"
                        >
                            {{ m.solucion }}
                        </p>
                        <p
                            v-if="m.descripcion"
                            class="line-clamp-2 whitespace-normal text-muted-foreground"
                        >
                            {{ m.descripcion }}
                        </p>
                        <span
                            v-if="!m.solucion && !m.descripcion"
                            class="text-muted-foreground"
                            >—</span
                        >
                    </TableCell>
                    <TableCell class="hidden py-2 align-top lg:table-cell">
                        <p class="text-foreground">{{ m.proveedor ?? '—' }}</p>
                        <p
                            v-if="m.tecnico"
                            class="text-xs text-muted-foreground"
                        >
                            {{ m.tecnico }}
                        </p>
                    </TableCell>
                    <TableCell
                        class="hidden py-2 text-right align-top tabular-nums sm:table-cell"
                    >
                        {{ formatMoney(m.costo) }}
                    </TableCell>
                    <TableCell
                        v-if="options"
                        class="py-2 text-right align-top whitespace-nowrap"
                    >
                        <div
                            v-if="abierto(m)"
                            class="flex items-center justify-end gap-1"
                        >
                            <Button
                                v-if="m.estado.value === 'programado'"
                                size="sm"
                                variant="outline"
                                @click="abrir(m, 'iniciar')"
                            >
                                <Play class="mr-1 size-3.5" />
                                Iniciar
                            </Button>
                            <Button
                                v-else
                                size="sm"
                                variant="outline"
                                @click="abrir(m, 'completar')"
                            >
                                <CheckCircle2 class="mr-1 size-3.5" />
                                Completar
                            </Button>
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="size-8"
                                        aria-label="Más acciones"
                                    >
                                        <MoreHorizontal class="size-4" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                    <DropdownMenuItem
                                        v-if="m.estado.value === 'programado'"
                                        @click="abrir(m, 'completar')"
                                    >
                                        <CheckCircle2 />
                                        Completar sin iniciar
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        @click="abrir(m, 'editar')"
                                    >
                                        <Pencil />
                                        Editar
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem
                                        variant="destructive"
                                        @click="abrir(m, 'cancelar')"
                                    >
                                        <XCircle />
                                        Cancelar mantenimiento
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                        <span
                            v-else-if="m.completer"
                            class="text-xs text-muted-foreground"
                            >Cerró {{ m.completer }}</span
                        >
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>

    <template v-if="options">
        <MantenimientoSheet
            v-model:open="editarOpen"
            :options="options"
            :mantenimiento="seleccionado"
        />
        <CompletarMantenimientoSheet
            v-model:open="completarOpen"
            :mantenimiento="seleccionado"
            :proveedores="options.proveedores"
        />
        <CancelarMantenimientoDialog
            v-model:open="cancelarOpen"
            :mantenimiento="seleccionado"
        />
        <ConfirmDialog
            :open="iniciarOpen"
            title="¿Iniciar este mantenimiento?"
            description="El activo pasará a En revisión hasta que el mantenimiento se complete o se cancele; entonces recuperará su estatus actual."
            confirm-text="Iniciar mantenimiento"
            :loading="iniciando"
            @update:open="(value) => (iniciarOpen = value)"
            @confirm="iniciar"
        />
    </template>
</template>
