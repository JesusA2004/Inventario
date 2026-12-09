<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Palette } from '@lucide/vue';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import IconTile from '@/components/IconTile.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Apariencia',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Apariencia" />

    <h1 class="sr-only">Apariencia</h1>

    <div
        class="flex flex-col gap-5 rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)] sm:p-6"
    >
        <h2 class="flex items-center gap-3 text-lg font-semibold">
            <IconTile :icon="Palette" tone="lilac" />
            Tema
        </h2>
        <AppearanceTabs />
    </div>
</template>
