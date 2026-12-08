<script setup lang="ts">
defineProps<{ label: string; for?: string }>();
</script>

<template>
    <div class="grid grid-cols-[84px_1fr] items-center gap-2">
        <label
            :for="$props.for"
            class="truncate text-xs text-muted-foreground"
            :title="label"
            >{{ label }}</label
        >
        <div class="min-w-0"><slot /></div>
    </div>
</template>
