<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Boxes,
    CalendarClock,
    Check,
    Loader2,
    MapPin,
    NotebookPen,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Combobox from '@/components/Combobox.vue';
import DatePicker from '@/components/DatePicker.vue';
import HelpTip from '@/components/HelpTip.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { formatFecha } from '@/components/rondas/format';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { getJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import type { Opcion } from '@/types/rondas';

const props = defineProps<{
    companies: Opcion[];
    branches: Opcion[];
    departments: Opcion[];
    assetTypes: Opcion[];
    responsables: Array<{ id: number; name: string; email: string }>;
    recurrencias: Array<{ value: string; label: string }>;
    hoy: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Rondas de escaneo', href: '/rondas' },
            { title: 'Programar ronda', href: '/rondas/crear' },
        ],
    },
});

const form = useForm({
    nombre: '',
    company_id: (props.companies.length === 1 ? props.companies[0].id : '') as
        number | string,
    branch_id: '' as number | string,
    department_id: '' as number | string,
    responsable_id: '' as number | string,
    programada_para: props.hoy as string | null,
    hora_inicio_programada: '',
    fecha_limite: null as string | null,
    recurrencia: 'ninguna',
    asset_type_ids: [] as number[],
    notas: '',
});

const branchOptions = computed(() =>
    props.branches
        .filter((b) => String(b.company_id) === String(form.company_id))
        .map((b) => ({ value: b.id, label: b.name })),
);
const departmentOptions = computed(() =>
    props.departments
        .filter(
            (d) =>
                !d.company_id ||
                String(d.company_id) === String(form.company_id),
        )
        .map((d) => ({ value: d.id, label: d.name })),
);
const responsableOptions = computed(() =>
    props.responsables.map((r) => ({
        value: r.id,
        label: r.name,
        description: r.email,
    })),
);

watch(
    () => form.company_id,
    (companyId) => {
        const branch = props.branches.find((b) => b.id === form.branch_id);

        if (branch && String(branch.company_id) !== String(companyId)) {
            form.branch_id = '';
        }

        const department = props.departments.find(
            (d) => d.id === form.department_id,
        );

        if (
            department?.company_id &&
            String(department.company_id) !== String(companyId)
        ) {
            form.department_id = '';
        }
    },
);

watch(
    () => form.branch_id,
    (branchId) => {
        const branch = props.branches.find((b) => b.id === branchId);

        if (
            branch?.company_id != null &&
            String(branch.company_id) !== String(form.company_id)
        ) {
            form.company_id = branch.company_id;
        }
    },
);

function toggleType(id: number) {
    form.asset_type_ids = form.asset_type_ids.includes(id)
        ? form.asset_type_ids.filter((t) => t !== id)
        : [...form.asset_type_ids, id];
}

// Conteo en vivo de activos esperados.
type Conteo = {
    total: number;
    por_area: Array<{ area: string; total: number }>;
};
const conteo = ref<Conteo | null>(null);
const contando = ref(false);
let conteoTimer: ReturnType<typeof setTimeout> | undefined;
let conteoSeq = 0;

watch(
    () => [
        form.company_id,
        form.branch_id,
        form.department_id,
        form.asset_type_ids.join(','),
    ],
    () => {
        clearTimeout(conteoTimer);

        if (!form.company_id || !form.branch_id) {
            conteo.value = null;

            return;
        }

        contando.value = true;
        conteoTimer = setTimeout(async () => {
            const seq = ++conteoSeq;

            try {
                const result = await getJson<Conteo>(
                    '/rondas/conteo-esperado',
                    {
                        company_id: form.company_id,
                        branch_id: form.branch_id,
                        department_id: form.department_id || undefined,
                        tipos: form.asset_type_ids.join(',') || undefined,
                    },
                );

                if (seq === conteoSeq) {
                    conteo.value = result;
                }
            } finally {
                if (seq === conteoSeq) {
                    contando.value = false;
                }
            }
        }, 250);
    },
    { immediate: true },
);

const resumenRecurrencia = computed(() => {
    if (form.recurrencia === 'ninguna' || !form.programada_para) {
        return null;
    }

    const label =
        props.recurrencias.find((r) => r.value === form.recurrencia)?.label ??
        '';

    return `${label}, a partir del ${formatFecha(form.programada_para)}. La siguiente ronda se programa al cerrar la anterior.`;
});

const canSubmit = computed(
    () =>
        !form.processing &&
        Boolean(form.company_id) &&
        Boolean(form.branch_id) &&
        Boolean(form.responsable_id) &&
        Boolean(form.programada_para),
);

function submit() {
    form.transform((data) => ({
        ...data,
        department_id: data.department_id || null,
        hora_inicio_programada: data.hora_inicio_programada || null,
        fecha_limite: data.fecha_limite || null,
        nombre: data.nombre || null,
        notas: data.notas || null,
    })).post('/rondas');
}
</script>

<template>
    <Head title="Programar ronda" />

    <div class="flex w-full flex-col gap-6">
        <PageHeader
            title="Programar ronda"
            description="Dónde, quién y cuándo"
            help-text="Los activos esperados se fijan al guardar."
        />

        <form
            class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]"
            @submit.prevent="submit"
        >
            <div class="grid gap-5 lg:grid-cols-2">
                <fieldset
                    class="space-y-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5"
                >
                    <legend class="sr-only">Alcance</legend>
                    <h2 class="flex items-center gap-2.5 font-semibold">
                        <IconTile :icon="MapPin" tone="lemon" size="sm" />
                        Alcance
                    </h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label>Empresa</Label>
                            <Combobox
                                v-model="form.company_id"
                                :options="
                                    companies.map((c) => ({
                                        value: c.id,
                                        label: c.name,
                                    }))
                                "
                                placeholder="Selecciona una empresa"
                            />
                            <InputError :message="form.errors.company_id" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Sucursal</Label>
                            <Combobox
                                v-model="form.branch_id"
                                :options="branchOptions"
                                :placeholder="
                                    form.company_id
                                        ? 'Selecciona una sucursal'
                                        : 'Primero selecciona una empresa'
                                "
                                :disabled="!form.company_id"
                            />
                            <InputError :message="form.errors.branch_id" />
                        </div>
                        <div class="grid gap-2 sm:col-span-2">
                            <Label>Área (opcional)</Label>
                            <Combobox
                                v-model="form.department_id"
                                :options="departmentOptions"
                                :placeholder="
                                    form.company_id
                                        ? 'Toda la sucursal'
                                        : 'Primero selecciona una empresa'
                                "
                                :disabled="!form.company_id"
                                clearable
                            />
                            <InputError :message="form.errors.department_id" />
                        </div>
                    </div>

                    <div v-if="assetTypes.length > 0" class="grid gap-2">
                        <Label
                            id="tipos-label"
                            class="flex items-center gap-1.5"
                            >Tipos de activo
                            <HelpTip
                                text="Opcional. Si no eliges ninguno, entran todos."
                        /></Label>
                        <div
                            class="flex flex-wrap gap-1.5"
                            role="group"
                            aria-labelledby="tipos-label"
                        >
                            <button
                                v-for="t in assetTypes"
                                :key="t.id"
                                type="button"
                                :aria-pressed="
                                    form.asset_type_ids.includes(t.id)
                                "
                                :class="
                                    cn(
                                        'inline-flex h-9 items-center gap-1 rounded-full border px-3 text-sm transition-colors',
                                        form.asset_type_ids.includes(t.id)
                                            ? 'border-transparent bg-p-lemon font-medium text-p-lemon-ink'
                                            : 'border-border bg-background text-muted-foreground hover:bg-p-lemon/40 hover:text-foreground',
                                    )
                                "
                                @click="toggleType(t.id)"
                            >
                                <Check
                                    v-if="form.asset_type_ids.includes(t.id)"
                                    class="size-3.5"
                                />
                                {{ t.name }}
                            </button>
                        </div>
                        <InputError :message="form.errors.asset_type_ids" />
                    </div>
                </fieldset>

                <fieldset
                    class="space-y-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5"
                >
                    <legend class="sr-only">Responsable y fechas</legend>
                    <h2 class="flex items-center gap-2.5 font-semibold">
                        <IconTile :icon="CalendarClock" tone="sky" size="sm" />
                        Quién y cuándo
                    </h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2 sm:col-span-2">
                            <Label>Responsable</Label>
                            <Combobox
                                v-model="form.responsable_id"
                                :options="responsableOptions"
                                placeholder="Quién realizará la ronda"
                                search-placeholder="Buscar usuario..."
                                empty-text="Ningún usuario con permiso para realizar rondas."
                            />
                            <InputError :message="form.errors.responsable_id" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Fecha programada</Label>
                            <DatePicker
                                v-model="form.programada_para"
                                from-today
                            />
                            <InputError
                                :message="form.errors.programada_para"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="hora">Hora de inicio</Label>
                            <Input
                                id="hora"
                                v-model="form.hora_inicio_programada"
                                type="time"
                            />
                            <InputError
                                :message="form.errors.hora_inicio_programada"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label>Fecha límite</Label>
                            <DatePicker
                                v-model="form.fecha_limite"
                                placeholder="El mismo día"
                                from-today
                            />
                            <InputError :message="form.errors.fecha_limite" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label id="recurrencia-label">Repetición</Label>
                        <div
                            class="inline-flex w-fit max-w-full flex-wrap rounded-xl bg-muted/60 p-1"
                            role="radiogroup"
                            aria-labelledby="recurrencia-label"
                        >
                            <button
                                v-for="r in recurrencias"
                                :key="r.value"
                                type="button"
                                role="radio"
                                :aria-checked="form.recurrencia === r.value"
                                :class="
                                    cn(
                                        'h-9 rounded-lg px-3 text-sm transition-colors',
                                        form.recurrencia === r.value
                                            ? 'bg-background font-medium shadow-xs'
                                            : 'text-muted-foreground hover:text-foreground',
                                    )
                                "
                                @click="form.recurrencia = r.value"
                            >
                                {{ r.label }}
                            </button>
                        </div>
                        <p
                            v-if="resumenRecurrencia"
                            class="text-xs text-muted-foreground"
                        >
                            {{ resumenRecurrencia }}
                        </p>
                        <InputError :message="form.errors.recurrencia" />
                    </div>
                </fieldset>

                <fieldset
                    class="grid gap-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5 lg:col-span-2 lg:grid-cols-2"
                >
                    <legend class="sr-only">Detalles</legend>
                    <h2
                        class="flex items-center gap-2.5 font-semibold lg:col-span-2"
                    >
                        <IconTile :icon="NotebookPen" tone="peach" size="sm" />
                        Detalles
                    </h2>
                    <div class="grid content-start gap-2">
                        <Label for="nombre">Nombre</Label>
                        <Input
                            id="nombre"
                            v-model="form.nombre"
                            placeholder="Automático: sucursal y fecha"
                            maxlength="255"
                        />
                        <InputError :message="form.errors.nombre" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="notas">Instrucciones</Label>
                        <Textarea
                            id="notas"
                            v-model="form.notas"
                            rows="3"
                            maxlength="2000"
                            placeholder="Ej.: empezar por almacén"
                        />
                        <InputError :message="form.errors.notas" />
                    </div>
                </fieldset>

                <div class="flex items-center gap-2 lg:col-span-2">
                    <Button
                        type="submit"
                        :disabled="!canSubmit"
                        class="h-11 flex-1 rounded-xl px-6 sm:flex-none"
                    >
                        <Spinner v-if="form.processing" />
                        Programar ronda
                    </Button>
                    <Button variant="ghost" as-child class="h-11 rounded-xl">
                        <Link href="/rondas">Cancelar</Link>
                    </Button>
                </div>
            </div>

            <!-- Conteo en vivo -->
            <aside
                class="relative h-fit overflow-hidden rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5 xl:sticky xl:top-4"
                aria-live="polite"
            >
                <span
                    aria-hidden="true"
                    class="pointer-events-none absolute -top-10 -right-10 size-28 rounded-full bg-p-lemon opacity-80 blur-2xl"
                />
                <div class="relative flex items-center gap-3">
                    <IconTile :icon="Boxes" tone="lemon" />
                    <p
                        class="flex items-center gap-1.5 text-sm text-muted-foreground"
                    >
                        Activos esperados
                        <HelpTip
                            text="Solo cuentan activos en inventario que no estén dados de baja."
                        />
                    </p>
                </div>
                <div class="relative mt-3 flex items-baseline gap-2">
                    <span
                        class="text-4xl font-semibold tracking-tight text-p-lemon-ink tabular-nums"
                        >{{ conteo ? conteo.total : '—' }}</span
                    >
                    <Loader2
                        v-if="contando"
                        class="size-4 animate-spin text-muted-foreground motion-reduce:animate-none"
                        aria-label="Calculando"
                    />
                </div>
                <p
                    v-if="!form.company_id || !form.branch_id"
                    class="relative mt-2 text-xs text-muted-foreground"
                >
                    Elige empresa y sucursal.
                </p>
                <p
                    v-else-if="conteo && conteo.total === 0"
                    class="relative mt-2 text-xs text-p-peach-ink"
                >
                    Sin activos con este alcance; solo se registrará lo que se
                    encuentre.
                </p>
                <ul
                    v-else-if="conteo && conteo.por_area.length > 0"
                    class="relative mt-3 grid gap-1.5 border-t border-border pt-3 sm:grid-cols-2 xl:grid-cols-1"
                >
                    <li
                        v-for="a in conteo.por_area"
                        :key="a.area"
                        class="flex items-center justify-between gap-2 text-xs"
                    >
                        <span class="truncate text-muted-foreground">{{
                            a.area
                        }}</span>
                        <span class="tabular-nums">{{ a.total }}</span>
                    </li>
                </ul>
            </aside>
        </form>
    </div>
</template>
