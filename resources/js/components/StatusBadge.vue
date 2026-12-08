<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { statusColorClass } from '@/lib/statusColors';
import { cn } from '@/lib/utils';

withDefaults(
    defineProps<{
        label: string;
        color?: string | null;
        class?: string;
    }>(),
    {
        color: 'gray',
    },
);
</script>

<template>
    <Badge
        variant="outline"
        :class="
            cn(
                'gap-1.5 rounded-full border px-2.5 font-medium',
                statusColorClass(color),
                $props.class,
            )
        "
    >
        <span
            aria-hidden="true"
            class="size-1.5 shrink-0 rounded-full bg-current opacity-80"
        />
        {{ label }}
    </Badge>
</template>
