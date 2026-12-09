<script setup lang="ts">
import { MapPin, UserRound } from '@lucide/vue';
import AssetShowFields from '@/components/assets/AssetShowFields.vue';
import AssetShowSection from '@/components/assets/AssetShowSection.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Button } from '@/components/ui/button';

type Named = { id: number; name: string } | null;
type Person = { id: number; full_name: string } | null;

/**
 * Quién tiene el activo y dónde está. Va en la columna lateral en
 * escritorio y dentro de "General" en el celular.
 */
defineProps<{
    responsible: Person;
    deliveredBy: Person;
    company: Named;
    branch: Named;
    department: Named;
    canEdit: boolean;
    columns?: 1 | 2;
}>();

const emit = defineEmits<{
    assign: [];
    relocate: [];
}>();
</script>

<template>
    <AssetShowSection title="Asignación actual" :icon="UserRound">
        <template v-if="canEdit" #actions>
            <Button
                variant="ghost"
                class="h-9 px-2.5 text-primary hover:text-primary"
                @click="emit('assign')"
            >
                {{ responsible ? 'Cambiar' : 'Asignar' }}
            </Button>
        </template>
        <div class="flex items-center gap-3 py-2.5">
            <PersonAvatar
                v-if="responsible"
                :name="responsible.full_name"
                size="sm"
                muted
                class="size-10 text-[13px]"
            />
            <span
                v-else
                aria-hidden="true"
                class="grid size-10 shrink-0 place-items-center rounded-full bg-muted text-ink-3"
            >
                <UserRound class="size-[18px]" stroke-width="1.75" />
            </span>
            <div class="min-w-0">
                <p
                    class="truncate text-sm font-medium"
                    :class="
                        responsible
                            ? 'text-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    {{ responsible?.full_name ?? 'Sin responsable' }}
                </p>
                <p class="text-[13px] text-muted-foreground">
                    {{ responsible ? 'Responsable' : 'En almacén' }}
                </p>
            </div>
        </div>
        <AssetShowFields
            v-if="deliveredBy"
            :columns="1"
            :items="[{ label: 'Entregó', value: deliveredBy.full_name }]"
            class="border-t border-border"
        />
    </AssetShowSection>

    <AssetShowSection title="Ubicación" :icon="MapPin">
        <template v-if="canEdit" #actions>
            <Button
                variant="ghost"
                class="h-9 px-2.5 text-primary hover:text-primary"
                @click="emit('relocate')"
            >
                Cambiar
            </Button>
        </template>
        <AssetShowFields
            :columns="columns ?? 1"
            :items="[
                { label: 'Empresa', value: company?.name },
                { label: 'Sucursal', value: branch?.name },
                { label: 'Área', value: department?.name },
            ]"
        />
    </AssetShowSection>
</template>
