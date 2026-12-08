<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Check, Loader2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Combobox from '@/components/Combobox.vue';
import DatePicker from '@/components/DatePicker.vue';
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

    <div class="flex w-full max-w-5xl flex-col gap-6">
        <PageHeader
            title="Programar ronda"
            description="Define dónde, quién y cuándo. Los activos esperados se fijan al guardar."
        />

        <form
            class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]"
            @submit.prevent="submit"
        >
            <div class="space-y-6">
                <fieldset class="space-y-4">
                    <legend class="mb-3 text-sm font-semibold">Alcance</legend>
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
                        <Label id="tipos-label"
                            >Tipos de activo
                            <span class="font-normal text-muted-foreground"
                                >(opcional, todos si no eliges ninguno)</span
                            ></Label
                        >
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
                                        'inline-flex h-8 items-center gap-1 rounded-md border px-2.5 text-sm transition-colors',
                                        form.asset_type_ids.includes(t.id)
                                            ? 'border-primary bg-accent text-accent-foreground'
                                            : 'border-border bg-background text-muted-foreground hover:text-foreground',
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

                <fieldset class="space-y-4 border-t border-border pt-6">
                    <legend class="sr-only">Responsable y fechas</legend>
                    <h3 class="text-sm font-semibold">Responsable y fechas</h3>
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
                            <Label for="hora">Hora de inicio (opcional)</Label>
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
                            <Label>Fecha límite (opcional)</Label>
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
                            class="inline-flex w-fit flex-wrap rounded-md border border-border bg-muted/50 p-0.5"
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
                                        'h-8 rounded px-3 text-sm',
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

                <fieldset class="space-y-4 border-t border-border pt-6">
                    <legend class="sr-only">Detalles</legend>
                    <div class="grid gap-2">
                        <Label for="nombre">Nombre (opcional)</Label>
                        <Input
                            id="nombre"
                            v-model="form.nombre"
                            placeholder="Se genera con la sucursal y la fecha si lo dejas vacío"
                            maxlength="255"
                        />
                        <InputError :message="form.errors.nombre" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="notas"
                            >Instrucciones para el responsable (opcional)</Label
                        >
                        <Textarea
                            id="notas"
                            v-model="form.notas"
                            rows="3"
                            maxlength="2000"
                            placeholder="Ejemplo: empezar por almacén, pedir acceso a dirección"
                        />
                        <InputError :message="form.errors.notas" />
                    </div>
                </fieldset>

                <div
                    class="flex items-center gap-2 border-t border-border pt-6"
                >
                    <Button type="submit" :disabled="!canSubmit">
                        <Spinner v-if="form.processing" />
                        Programar ronda
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link href="/rondas">Cancelar</Link>
                    </Button>
                </div>
            </div>

            <!-- Conteo en vivo -->
            <aside
                class="h-fit rounded-lg border border-border bg-card p-4 lg:sticky lg:top-4"
                aria-live="polite"
            >
                <p
                    class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                >
                    Activos esperados
                </p>
                <div class="mt-1 flex items-baseline gap-2">
                    <span
                        class="text-3xl font-semibold tracking-tight tabular-nums"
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
                    class="mt-2 text-xs text-muted-foreground"
                >
                    Elige empresa y sucursal para calcular cuántos activos
                    tendrá la ronda.
                </p>
                <p
                    v-else-if="conteo && conteo.total === 0"
                    class="mt-2 text-xs text-amber-700 dark:text-amber-400"
                >
                    No hay activos en inventario con este alcance. La ronda solo
                    registrará lo que se encuentre.
                </p>
                <ul
                    v-else-if="conteo && conteo.por_area.length > 0"
                    class="mt-3 space-y-1.5 border-t border-border pt-3"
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
                <p class="mt-3 text-xs text-muted-foreground">
                    Solo cuentan activos en inventario que no estén dados de
                    baja.
                </p>
            </aside>
        </form>
    </div>
</template>
