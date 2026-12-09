<script setup lang="ts">
import { Download, Printer, QrCode } from '@lucide/vue';
import AssetShowSection from '@/components/assets/AssetShowSection.vue';
import { Button } from '@/components/ui/button';

/** Código QR del activo con sus dos salidas: etiqueta impresa y descarga. */
defineProps<{
    publicId: string;
    internalCode: string;
    qrUrl: string;
}>();

const emit = defineEmits<{
    print: [];
}>();
</script>

<template>
    <AssetShowSection title="Código QR" :icon="QrCode">
        <div class="flex items-center gap-4 py-2.5">
            <img
                :src="`/activos/${publicId}/qr`"
                :alt="`QR de ${internalCode}`"
                loading="lazy"
                class="size-24 shrink-0 rounded-md border border-border bg-white p-1.5"
            />
            <div class="flex min-w-0 flex-1 flex-col gap-2">
                <p
                    class="truncate font-mono text-[13px] tracking-tight text-foreground"
                    :title="qrUrl"
                >
                    {{ internalCode }}
                </p>
                <div class="flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        class="h-10 flex-1 px-3 md:h-9"
                        @click="emit('print')"
                    >
                        <Printer stroke-width="1.75" />
                        Etiqueta
                    </Button>
                    <Button
                        variant="outline"
                        as-child
                        class="h-10 flex-1 px-3 md:h-9"
                    >
                        <a :href="`/activos/${publicId}/qr/descargar`">
                            <Download stroke-width="1.75" />
                            Descargar
                        </a>
                    </Button>
                </div>
            </div>
        </div>
    </AssetShowSection>
</template>
