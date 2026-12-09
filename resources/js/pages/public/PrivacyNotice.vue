<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

defineProps<{
    version?: number;
    body?: string;
}>();
</script>

<template>
    <Head title="Aviso de privacidad" />

    <div class="min-h-dvh bg-background px-4 py-10">
        <div class="mx-auto max-w-2xl space-y-6">
            <div class="flex items-center gap-2">
                <span
                    class="flex size-9 items-center justify-center rounded-lg bg-primary"
                >
                    <AppLogoIcon
                        class="size-4 fill-current text-primary-foreground"
                    />
                </span>
                <span class="text-sm font-medium text-muted-foreground"
                    >MR LANA · Inventario</span
                >
            </div>

            <div
                class="rounded-xl border border-border bg-card p-6 shadow-[var(--shadow-soft)] sm:p-8"
            >
                <h1 class="text-xl font-semibold text-foreground">
                    Aviso de privacidad
                </h1>
                <p v-if="version" class="mt-1 text-xs text-ink-3">
                    Versión {{ version }}
                </p>

                <div
                    v-if="body"
                    class="prose prose-slate mt-6 max-w-none text-sm whitespace-pre-line text-foreground"
                >
                    {{ body }}
                </div>
                <p v-else class="mt-6 text-sm text-muted-foreground">
                    No hay un aviso de privacidad configurado todavía.
                </p>
            </div>
        </div>
    </div>
</template>
