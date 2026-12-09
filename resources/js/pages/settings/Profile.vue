<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { UserRound } from '@lucide/vue';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Mi perfil',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Mi perfil" />

    <h1 class="sr-only">Mi perfil</h1>

    <div
        class="flex flex-col gap-6 rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)] sm:p-6"
    >
        <div class="flex items-center gap-4">
            <PersonAvatar :name="user.name" size="lg" />
            <div class="min-w-0">
                <h2
                    class="flex items-center gap-2 truncate text-lg font-semibold"
                >
                    {{ user.name }}
                </h2>
                <p class="truncate text-sm text-muted-foreground">
                    {{ user.email }}
                </p>
            </div>
            <IconTile
                :icon="UserRound"
                tone="sky"
                class="ml-auto hidden sm:grid"
            />
        </div>

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-5 lg:grid-cols-2">
                <div class="grid content-start gap-2">
                    <Label for="name">Nombre</Label>
                    <Input
                        id="name"
                        class="mt-1 block h-11 w-full"
                        name="name"
                        :default-value="user.name"
                        required
                        autocomplete="name"
                        placeholder="Nombre completo"
                    />
                    <InputError class="mt-2" :message="errors.name" />
                </div>

                <div class="grid content-start gap-2">
                    <Label for="email">Correo</Label>
                    <Input
                        id="email"
                        type="email"
                        class="mt-1 block h-11 w-full"
                        name="email"
                        :default-value="user.email"
                        required
                        autocomplete="username"
                        placeholder="Correo electrónico"
                    />
                    <InputError class="mt-2" :message="errors.email" />
                </div>
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-2 text-sm text-muted-foreground">
                    Tu correo no está verificado.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Reenviar verificación
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    Enlace enviado a tu correo.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    class="h-11 px-6"
                    data-test="update-profile-button"
                >
                    Guardar
                </Button>
            </div>
        </Form>
    </div>

    <div
        class="rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)] sm:p-6"
    >
        <DeleteUser />
    </div>
</template>
