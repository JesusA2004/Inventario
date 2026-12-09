<script setup lang="ts">
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { ApiValidationError } from '@/lib/http';
import { postJson } from '@/lib/http';
import type { ProveedorOption } from '@/types/mantenimiento';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{ initialName?: string }>();

const emit = defineEmits<{
    created: [proveedor: ProveedorOption];
}>();

const form = ref({
    nombre: '',
    rfc: '',
    contacto: '',
    telefono: '',
    correo: '',
});
const processing = ref(false);
const errors = ref<Record<string, string[]>>({});

function reset() {
    form.value = {
        nombre: props.initialName ?? '',
        rfc: '',
        contacto: '',
        telefono: '',
        correo: '',
    };
    errors.value = {};
}

async function submit() {
    processing.value = true;
    errors.value = {};

    try {
        const proveedor = await postJson<ProveedorOption>('/proveedores', {
            ...form.value,
        });
        emit('created', proveedor);
        open.value = false;
        reset();
    } catch (error) {
        errors.value = (error as ApiValidationError).errors ?? {};
    } finally {
        processing.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        @update:open="(value: boolean) => value && reset()"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Nuevo proveedor</DialogTitle>
                <DialogDescription>
                    Se agregará al catálogo y quedará seleccionado.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="quick-proveedor-nombre"
                        >Nombre o razón social</Label
                    >
                    <Input
                        id="quick-proveedor-nombre"
                        v-model="form.nombre"
                        autocomplete="organization"
                        class="h-11"
                        autofocus
                        placeholder="Ej. Compucentro del Bajío"
                    />
                    <InputError :message="errors.nombre?.[0]" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="quick-proveedor-rfc">RFC</Label>
                        <Input
                            id="quick-proveedor-rfc"
                            v-model="form.rfc"
                            autocomplete="off"
                            autocapitalize="characters"
                            class="h-11 font-mono uppercase"
                            placeholder="Opcional"
                        />
                        <InputError :message="errors.rfc?.[0]" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="quick-proveedor-telefono">Teléfono</Label>
                        <Input
                            id="quick-proveedor-telefono"
                            v-model="form.telefono"
                            type="tel"
                            inputmode="tel"
                            autocomplete="tel"
                            class="h-11"
                            placeholder="Opcional"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="quick-proveedor-contacto">Contacto</Label>
                        <Input
                            id="quick-proveedor-contacto"
                            v-model="form.contacto"
                            autocomplete="name"
                            class="h-11"
                            placeholder="Opcional"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="quick-proveedor-correo">Correo</Label>
                        <Input
                            id="quick-proveedor-correo"
                            v-model="form.correo"
                            type="email"
                            inputmode="email"
                            autocomplete="email"
                            class="h-11"
                            placeholder="Opcional"
                        />
                        <InputError :message="errors.correo?.[0]" />
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        type="submit"
                        :disabled="processing || !form.nombre"
                    >
                        <Spinner v-if="processing" class="mr-1" />
                        Crear proveedor
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
