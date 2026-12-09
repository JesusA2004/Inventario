<script setup lang="ts">
import { CircleHelp } from '@lucide/vue';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

defineProps<{
    text: string;
}>();
</script>

<template>
    <Tooltip>
        <TooltipTrigger as-child>
            <button
                type="button"
                class="inline-flex rounded-full text-ink-3 outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25"
                aria-label="Ayuda"
            >
                <CircleHelp class="size-4" />
            </button>
        </TooltipTrigger>
        <TooltipContent class="max-w-xs text-left">{{ text }}</TooltipContent>
    </Tooltip>
</template>
