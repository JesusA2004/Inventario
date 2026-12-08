<script setup lang="ts">
import {
    CircleAlert,
    CircleCheck,
    CircleX,
    Lock,
    MapPinned,
    RotateCcw,
    WifiOff,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { ResultadoEscaneoValor, RondaActivo } from '@/types/rondas';

export type FeedbackKind = ResultadoEscaneoValor | 'error';

export type Feedback = {
    id: number;
    kind: FeedbackKind;
    title: string;
    message: string;
    activo: RondaActivo | null;
    valor?: string | null;
    retryable?: boolean;
};

const props = defineProps<{
    feedback: Feedback;
}>();

defineEmits<{ retry: [] }>();

const styles: Record<
    FeedbackKind,
    { icon: LucideIcon; box: string; icon_class: string }
> = {
    verificado: {
        icon: CircleCheck,
        box: 'border-emerald-300 bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10',
        icon_class: 'text-emerald-600 dark:text-emerald-400',
    },
    duplicado: {
        icon: RotateCcw,
        box: 'border-border bg-muted/60',
        icon_class: 'text-muted-foreground',
    },
    fuera_de_ruta: {
        icon: MapPinned,
        box: 'border-sky-300 bg-sky-50 dark:border-sky-500/30 dark:bg-sky-500/10',
        icon_class: 'text-sky-700 dark:text-sky-400',
    },
    no_reconocido: {
        icon: CircleX,
        box: 'border-red-300 bg-red-50 dark:border-red-500/30 dark:bg-red-500/10',
        icon_class: 'text-red-600 dark:text-red-400',
    },
    ronda_cerrada: {
        icon: Lock,
        box: 'border-border bg-muted/60',
        icon_class: 'text-muted-foreground',
    },
    error: {
        icon: WifiOff,
        box: 'border-red-300 bg-red-50 dark:border-red-500/30 dark:bg-red-500/10',
        icon_class: 'text-red-600 dark:text-red-400',
    },
};

const style = computed(() => styles[props.feedback.kind] ?? styles.error);
const asset = computed(() => props.feedback.activo?.asset ?? null);
</script>

<template>
    <div
        role="status"
        aria-live="assertive"
        :class="
            cn(
                'flex items-start gap-3 rounded-lg border p-3',
                'animate-in duration-200 zoom-in-95 fade-in motion-reduce:animate-none',
                style.box,
            )
        "
    >
        <component
            :is="style.icon"
            :class="cn('mt-0.5 size-6 shrink-0', style.icon_class)"
            aria-hidden="true"
        />
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold">{{ feedback.title }}</p>
            <template v-if="asset">
                <p class="mt-0.5 truncate text-sm">
                    <span class="font-mono text-xs">{{
                        asset.internal_code
                    }}</span>
                    · {{ asset.name }}
                </p>
                <p class="truncate text-xs text-muted-foreground">
                    {{ asset.area ?? 'Sin área' }}
                    <span
                        v-if="
                            feedback.kind === 'fuera_de_ruta' && asset.sucursal
                        "
                    >
                        · asignado a {{ asset.sucursal }}</span
                    >
                </p>
            </template>
            <p
                v-if="feedback.kind !== 'verificado' || !asset"
                class="mt-0.5 text-xs text-muted-foreground"
            >
                {{ feedback.message }}
            </p>
            <p
                v-if="feedback.kind === 'no_reconocido' && feedback.valor"
                class="mt-1 truncate font-mono text-xs text-muted-foreground"
            >
                {{ feedback.valor }}
            </p>
        </div>
        <Button
            v-if="feedback.retryable"
            size="sm"
            variant="outline"
            class="h-10 shrink-0"
            @click="$emit('retry')"
        >
            <CircleAlert />
            Reintentar
        </Button>
    </div>
</template>
