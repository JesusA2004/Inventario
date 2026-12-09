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
import IconTile from '@/components/IconTile.vue';
import { Button } from '@/components/ui/button';
import { toneBg, toneInk } from '@/lib/tones';
import type { Tone } from '@/lib/tones';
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

const styles: Record<FeedbackKind, { icon: LucideIcon; tone: Tone }> = {
    verificado: { icon: CircleCheck, tone: 'mint' },
    duplicado: { icon: RotateCcw, tone: 'slate' },
    fuera_de_ruta: { icon: MapPinned, tone: 'sky' },
    no_reconocido: { icon: CircleX, tone: 'rose' },
    ronda_cerrada: { icon: Lock, tone: 'slate' },
    error: { icon: WifiOff, tone: 'rose' },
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
                'flex items-start gap-3 rounded-2xl p-3',
                'animate-in duration-200 zoom-in-95 fade-in motion-reduce:animate-none',
                toneBg[style.tone],
            )
        "
    >
        <IconTile
            :icon="style.icon"
            :tone="style.tone"
            class="tile-pop bg-card/70 dark:bg-card/40"
        />
        <div class="min-w-0 flex-1">
            <p class="font-semibold" :class="toneInk[style.tone]">
                {{ feedback.title }}
            </p>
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
            class="h-11 shrink-0 rounded-xl"
            @click="$emit('retry')"
        >
            <CircleAlert />
            Reintentar
        </Button>
    </div>
</template>
