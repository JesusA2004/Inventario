<script setup lang="ts">
defineProps<{ title: string }>();
</script>

<template>
    <section class="border-b border-border px-3 py-3 last:border-b-0">
        <div class="mb-2 flex items-center justify-between gap-2">
            <h3
                class="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
            >
                {{ title }}
            </h3>
            <slot name="actions" />
        </div>
        <div class="space-y-2">
            <slot />
        </div>
    </section>
</template>
