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
    'h-11 min-w-11 items-center justify-center rounded-md px-3 text-sm font-medium tabular-nums lg:h-8 lg:min-w-8 lg:px-2';

/**
 * En el celular sólo se ven anterior, la página actual y siguiente; los
 * demás números aparecen desde `sm` para no ocupar dos renglones.
 */
function visibility(link: PaginationLink): string {
    return kind(link.label) === 'page' && !link.active
        ? 'hidden sm:flex'
        : 'flex';
}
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
                :class="cn(base, visibility(link), 'text-ink-3/60')"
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
                        visibility(link),
                        'transition-colors duration-(--dur-micro) outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        link.active
                            ? 'bg-primary-soft text-primary'
                            : 'text-muted-foreground hover:bg-accent hover:text-foreground',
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
