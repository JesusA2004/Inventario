<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { KeyRound } from '@lucide/vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import HelpTip from '@/components/HelpTip.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/security';

type Props = {
    passwordRules: string;
};

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Seguridad',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Seguridad" />

    <h1 class="sr-only">Seguridad</h1>

    <div
        class="flex flex-col gap-6 rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)] sm:p-6"
    >
        <h2 class="flex items-center gap-3 text-lg font-semibold">
            <IconTile :icon="KeyRound" tone="mint" />
            Contraseña
            <HelpTip text="Usa una contraseña larga y difícil de adivinar." />
        </h2>

        <Form
            v-bind="SecurityController.update.form()"
            :options="{
                preserveScroll: true,
            }"
            reset-on-success
            :reset-on-error="[
                'password',
                'password_confirmation',
                'current_password',
            ]"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-5 lg:grid-cols-3">
                <div class="grid content-start gap-2">
                    <Label for="current_password">Contraseña actual</Label>
                    <PasswordInput
                        id="current_password"
                        name="current_password"
                        class="mt-1 block h-11 w-full"
                        autocomplete="current-password"
                        placeholder="Contraseña actual"
                    />
                    <InputError :message="errors.current_password" />
                </div>

                <div class="grid content-start gap-2">
                    <Label for="password">Nueva contraseña</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        class="mt-1 block h-11 w-full"
                        autocomplete="new-password"
                        placeholder="Nueva contraseña"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid content-start gap-2">
                    <Label for="password_confirmation"
                        >Confirmar contraseña</Label
                    >
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        class="mt-1 block h-11 w-full"
                        autocomplete="new-password"
                        placeholder="Confirmar contraseña"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    class="h-11 px-6"
                    data-test="update-password-button"
                >
                    Guardar
                </Button>
            </div>
        </Form>
    </div>
</template>
