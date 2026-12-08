<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <div
        class="flex aspect-square size-9 shrink-0 items-center justify-center rounded-xl bg-brand-navy text-brand-sky ring-1 ring-white/10"
    >
        <AppLogoIcon class="size-5 fill-current" />
    </div>
    <div
        class="ml-0.5 grid flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden"
    >
        <span
            class="truncate text-[0.95rem] font-semibold tracking-[-0.02em] text-foreground"
            >Inventario</span
        >
        <span class="truncate text-xs text-ink-3">MR. LANA</span>
    </div>
</template>
