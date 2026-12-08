<script setup lang="ts" generic="T extends string | number">
import { ChevronDown } from '@lucide/vue';

defineProps<{
    options: { value: T; label: string }[];
    ariaLabel: string;
    id?: string;
}>();

const model = defineModel<T>({ required: true });

function onChange(event: Event, options: { value: T }[]) {
    const raw = (event.target as HTMLSelectElement).value;
    const match = options.find((o) => String(o.value) === raw);

    if (match) {
        model.value = match.value;
    }
}
</script>

<template>
    <div class="relative">
        <select
            :id="id"
            :value="String(model)"
            :aria-label="ariaLabel"
            class="h-7 w-full appearance-none rounded-md border border-transparent bg-muted/70 pr-7 pl-2 text-xs text-foreground outline-none hover:border-border focus-visible:border-ring focus-visible:bg-background"
            @change="onChange($event, options)"
        >
            <option
                v-for="option in options"
                :key="String(option.value)"
                :value="String(option.value)"
            >
                {{ option.label }}
            </option>
        </select>
        <ChevronDown
            class="pointer-events-none absolute top-1/2 right-2 size-3.5 -translate-y-1/2 text-muted-foreground"
        />
    </div>
</template>
