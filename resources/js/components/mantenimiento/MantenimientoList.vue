<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CheckCircle2, MoreHorizontal, Play } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import CancelarMantenimientoDialog from '@/components/mantenimiento/CancelarMantenimientoDialog.vue';
import CompletarMantenimientoSheet from '@/components/mantenimiento/CompletarMantenimientoSheet.vue';
import { formatDate, formatMoney } from '@/components/mantenimiento/formato';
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
    <div class="overflow-x-auto rounded-xl border border-border bg-card">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead class="w-32">Fecha</TableHead>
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
                    <TableCell class="py-2 align-top whitespace-nowrap">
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
                                        Completar sin iniciar
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        @click="abrir(m, 'editar')"
                                    >
                                        Editar
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem
                                        class="text-destructive focus:text-destructive"
                                        @click="abrir(m, 'cancelar')"
                                    >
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
