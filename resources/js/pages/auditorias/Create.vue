<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { MapPin, Play, ScanLine } from '@lucide/vue';
import { computed, watch } from 'vue';
import Combobox from '@/components/Combobox.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type Option = { id: number; name: string; company_id?: number | null };

const props = defineProps<{
    companies: Option[];
    branches: Option[];
    departments: Option[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Auditorías', href: '/auditorias' },
            { title: 'Nueva auditoría', href: '/auditorias/crear' },
        ],
    },
});

const form = useForm({
    company_id: '' as number | string,
    branch_id: '' as number | string,
    department_id: '' as number | string,
    name: '',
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

watch(
    () => form.company_id,
    (newCompanyId) => {
        const branch = props.branches.find((b) => b.id === form.branch_id);

        if (branch && String(branch.company_id) !== String(newCompanyId)) {
            form.branch_id = '';
        }

        const department = props.departments.find(
            (d) => d.id === form.department_id,
        );

        if (
            department &&
            department.company_id &&
            String(department.company_id) !== String(newCompanyId)
        ) {
            form.department_id = '';
        }
    },
);

// Encadenamiento inverso: elegir la sucursal autoselecciona su empresa.
watch(
    () => form.branch_id,
    (newBranchId) => {
        const branch = props.branches.find((b) => b.id === newBranchId);

        if (
            branch &&
            branch.company_id != null &&
            String(branch.company_id) !== String(form.company_id)
        ) {
            form.company_id = branch.company_id;
        }
    },
);

function submit() {
    form.transform((data) => ({
        ...data,
        department_id: data.department_id || null,
    })).post('/auditorias');
}
</script>

<template>
    <Head title="Nueva auditoría" />

    <div class="flex w-full flex-col gap-6">
        <PageHeader
            title="Nueva auditoría"
            description="Elige qué se va a levantar"
        />

        <form
            class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]"
            @submit.prevent="submit"
        >
            <div
                class="space-y-5 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-6"
            >
                <h2 class="flex items-center gap-2.5 font-semibold">
                    <IconTile :icon="MapPin" tone="aqua" size="sm" />
                    Alcance
                </h2>
                <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                    <div class="grid content-start gap-2">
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
                    <div class="grid content-start gap-2">
                        <Label>Sucursal</Label>
                        <Combobox
                            v-model="form.branch_id"
                            :options="branchOptions"
                            :placeholder="
                                form.company_id
                                    ? 'Selecciona una sucursal'
                                    : 'Primero la empresa'
                            "
                            :disabled="!form.company_id"
                        />
                        <InputError :message="form.errors.branch_id" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label>Área</Label>
                        <Combobox
                            v-model="form.department_id"
                            :options="departmentOptions"
                            :placeholder="
                                form.company_id
                                    ? 'Toda la sucursal'
                                    : 'Primero la empresa'
                            "
                            :disabled="!form.company_id"
                        />
                        <InputError :message="form.errors.department_id" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="audit-name">Nombre</Label>
                        <Input
                            id="audit-name"
                            v-model="form.name"
                            placeholder="Automático"
                        />
                    </div>
                </div>
            </div>

            <aside
                class="relative flex h-fit flex-col gap-4 overflow-hidden rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-6 xl:sticky xl:top-4"
            >
                <span
                    aria-hidden="true"
                    class="pointer-events-none absolute -top-10 -right-10 size-28 rounded-full bg-p-aqua opacity-80 blur-2xl"
                />
                <div class="relative flex items-center gap-3">
                    <IconTile :icon="ScanLine" tone="aqua" size="lg" />
                    <p class="text-sm text-muted-foreground">
                        Luego escanea cada QR para marcarlo como encontrado.
                    </p>
                </div>
                <Button
                    type="submit"
                    class="relative h-11 w-full rounded-xl"
                    :disabled="
                        form.processing || !form.company_id || !form.branch_id
                    "
                >
                    <Spinner v-if="form.processing" class="mr-1" />
                    <Play v-else />
                    Iniciar auditoría
                </Button>
            </aside>
        </form>
    </div>
</template>
