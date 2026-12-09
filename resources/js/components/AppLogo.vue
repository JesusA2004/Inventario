<script setup lang="ts">
import AppLogoMark from '@/components/AppLogoMark.vue';
</script>

<template>
    <AppLogoMark
        class="size-9! shrink-0 transition-transform duration-300 group-hover/logo:-rotate-6"
    />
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
