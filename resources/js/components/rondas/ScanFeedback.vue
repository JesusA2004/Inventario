<script setup lang="ts">
import {
    CircleCheck,
    CircleX,
    CloudOff,
    Lock,
    MapPinned,
    RotateCcw,
    WifiOff,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type { ResultadoEscaneoValor, RondaActivo } from '@/types/rondas';

/** `en_cola`: leído sin conexión, se envía al volver la red. */
export type FeedbackKind = ResultadoEscaneoValor | 'error' | 'en_cola';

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

/**
 * Tarjeta neutra: el estado lo dice el ícono en su color semántico
 * (correcto, información, problema), no el fondo.
 */
const styles: Record<FeedbackKind, { icon: LucideIcon; ink: string }> = {
    verificado: { icon: CircleCheck, ink: 'text-success' },
    duplicado: { icon: RotateCcw, ink: 'text-ink-3' },
    fuera_de_ruta: { icon: MapPinned, ink: 'text-primary' },
    no_reconocido: { icon: CircleX, ink: 'text-destructive' },
    ronda_cerrada: { icon: Lock, ink: 'text-ink-3' },
    error: { icon: WifiOff, ink: 'text-destructive' },
    en_cola: { icon: CloudOff, ink: 'text-warning' },
};

const style = computed(() => styles[props.feedback.kind] ?? styles.error);
const asset = computed(() => props.feedback.activo?.asset ?? null);
</script>

<template>
    <div
        role="status"
        aria-live="assertive"
        class="flex items-center gap-3 rounded-xl border border-border bg-card px-3 py-2.5 text-card-foreground shadow-[var(--shadow-overlay)]"
    >
        <component
            :is="style.icon"
            class="size-6 shrink-0"
            :class="style.ink"
            stroke-width="1.75"
            aria-hidden="true"
        />
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm leading-tight font-semibold">
                {{ feedback.title }}
            </p>
            <template v-if="asset">
                <p class="mt-0.5 truncate text-[13px]">
                    <span class="text-muted-foreground tabular-nums">{{
                        asset.internal_code
                    }}</span>
                    · {{ asset.name }}
                </p>
                <p
                    v-if="feedback.kind === 'fuera_de_ruta'"
                    class="truncate text-xs text-muted-foreground"
                >
                    Asignado a
                    {{ asset.sucursal ?? 'otra ubicación'
                    }}<template v-if="asset.area"> · {{ asset.area }}</template>
                </p>
                <p
                    v-else-if="feedback.kind !== 'verificado'"
                    class="truncate text-xs text-muted-foreground"
                >
                    {{ feedback.message }}
                </p>
            </template>
            <template v-else>
                <p class="mt-0.5 line-clamp-2 text-xs text-muted-foreground">
                    {{ feedback.message }}
                </p>
                <p
                    v-if="feedback.valor && feedback.kind !== 'error'"
                    class="mt-0.5 truncate font-mono text-xs text-ink-3"
                >
                    {{ feedback.valor }}
                </p>
            </template>
        </div>
        <Button
            v-if="feedback.retryable"
            size="sm"
            variant="outline"
            class="h-10 shrink-0"
            @click="$emit('retry')"
        >
            Reintentar
        </Button>
    </div>
</template>
