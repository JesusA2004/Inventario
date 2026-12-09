<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { cn } from '@/lib/utils';
import type { PaginationLink } from '@/types/assets';

defineProps<{
    links: PaginationLink[];
}>();

type Kind = 'prev' | 'next' | 'page';

function kind(raw: string): Kind {
    if (raw.includes('&laquo;') || raw.includes('Previous')) {
        return 'prev';
    }

    if (raw.includes('&raquo;') || raw.includes('Next')) {
        return 'next';
    }

    return 'page';
}

function label(raw: string): string {
    return raw
        .replace('&laquo; ', '')
        .replace(' &raquo;', '')
        .replace('Previous', 'Anterior')
        .replace('Next', 'Siguiente');
}

const base =
    'flex h-11 min-w-11 items-center justify-center rounded-xl px-3 text-sm font-medium tabular-nums sm:h-10 sm:min-w-10';
</script>

<template>
    <nav
        v-if="links.length > 3"
        aria-label="Paginación"
        class="flex flex-wrap items-center justify-center gap-1"
    >
        <template v-for="(link, index) in links" :key="index">
            <span
                v-if="!link.url"
                :class="cn(base, 'text-muted-foreground/50')"
                :aria-label="
                    kind(link.label) === 'page' ? undefined : label(link.label)
                "
            >
                <ChevronLeft
                    v-if="kind(link.label) === 'prev'"
                    class="size-4"
                    aria-hidden="true"
                />
                <ChevronRight
                    v-else-if="kind(link.label) === 'next'"
                    class="size-4"
                    aria-hidden="true"
                />
                <template v-else>{{ label(link.label) }}</template>
            </span>
            <Link
                v-else
                :href="link.url"
                preserve-scroll
                :aria-label="
                    kind(link.label) === 'page' ? undefined : label(link.label)
                "
                :aria-current="link.active ? 'page' : undefined"
                :class="
                    cn(
                        base,
                        'transition-[background-color,color,transform] duration-200 active:scale-95',
                        link.active
                            ? 'bg-primary text-primary-foreground shadow-[var(--shadow-soft)]'
                            : 'text-foreground hover:bg-p-sky hover:text-p-sky-ink',
                    )
                "
            >
                <ChevronLeft
                    v-if="kind(link.label) === 'prev'"
                    class="size-4"
                    aria-hidden="true"
                />
                <ChevronRight
                    v-else-if="kind(link.label) === 'next'"
                    class="size-4"
                    aria-hidden="true"
                />
                <template v-else>{{ label(link.label) }}</template>
            </Link>
        </template>
    </nav>
</template>
