<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import type { QrVoxelController } from '@/components/auth/qrVoxelScene';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

/*
 * Escena 3D: los bloques del inventario llegan volando y arman un QR.
 * Three.js se carga aparte (import dinámico) para no pesar en el resto de la app.
 * Sin WebGL se muestra un QR plano; con movimiento reducido, quieto.
 */
const canvas = ref<HTMLCanvasElement>();
const ready = ref(false);
const has3d = ref(true);
let scene: QrVoxelController | null = null;
let ro: ResizeObserver | null = null;
let mo: MutationObserver | null = null;
let disposed = false;

const isDark = () => document.documentElement.classList.contains('dark');
const onVisibility = () => scene?.setActive(!document.hidden);

onMounted(async () => {
    if (!canvas.value) {
        return;
    }

    const probe = document.createElement('canvas');

    if (!(probe.getContext('webgl2') || probe.getContext('webgl'))) {
        has3d.value = false;

        return;
    }

    try {
        const { createQrVoxelScene } =
            await import('@/components/auth/qrVoxelScene');

        if (disposed || !canvas.value) {
            return;
        }

        scene = await createQrVoxelScene(canvas.value, {
            lite: window.matchMedia('(max-width: 767px), (pointer: coarse)')
                .matches,
            reduced: window.matchMedia('(prefers-reduced-motion: reduce)')
                .matches,
            dark: isDark(),
        });

        if (disposed) {
            scene.dispose();

            return;
        }

        ready.value = true;
        ro = new ResizeObserver(() => scene?.resize());
        ro.observe(canvas.value);
        mo = new MutationObserver(() => scene?.setDark(isDark()));
        mo.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class'],
        });
        document.addEventListener('visibilitychange', onVisibility);
    } catch {
        has3d.value = false;
    }
});

onBeforeUnmount(() => {
    disposed = true;
    ro?.disconnect();
    mo?.disconnect();
    document.removeEventListener('visibilitychange', onVisibility);
    scene?.dispose();
    scene = null;
});

const onPulse = (e: PointerEvent) => scene?.pulse(e.clientX, e.clientY);

const sentences = [
    { text: 'Cada activo en su lugar.', light: false },
    { text: 'Y cada responsable, a la vista.', light: true },
];
let n = 0;
const headline = sentences.map((s) => ({
    light: s.light,
    words: s.text.split(' ').map((w) => ({ w, d: 1400 + n++ * 55 })),
}));

const year = new Date().getFullYear();
</script>

<template>
    <Head title="Iniciar sesión" />

    <div class="login">
        <!-- Escena -->
        <section
            class="stage"
            :class="{ 'is-ready': ready, 'no-3d': !has3d }"
            aria-hidden="true"
        >
            <canvas ref="canvas" class="stage-canvas" @pointerdown="onPulse" />

            <svg class="stage-fallback" viewBox="0 0 25 25">
                <rect x="0" y="0" width="7" height="7" rx="1" />
                <rect x="18" y="0" width="7" height="7" rx="1" />
                <rect x="0" y="18" width="7" height="7" rx="1" />
                <rect x="2" y="2" width="3" height="3" fill="var(--paper)" />
            </svg>

            <div class="stage-copy">
                <p class="stage-title">
                    <span
                        v-for="(s, si) in headline"
                        :key="si"
                        class="block"
                        :class="{ 'is-light': s.light }"
                    >
                        <template v-for="(word, wi) in s.words" :key="wi">
                            <span class="word"
                                ><span :style="{ '--d': `${word.d}ms` }">{{
                                    word.w
                                }}</span></span
                            >{{ ' ' }}
                        </template>
                    </span>
                </p>
                <p class="stage-lead rise" style="--d: 2000ms">
                    Etiquetas QR, rondas de escaneo, responsivas y mantenimiento
                    de los equipos de MR. LANA en un solo lugar.
                </p>
            </div>
        </section>

        <!-- Acceso -->
        <main class="panel">
            <div class="panel-brand rise" style="--d: 150ms">
                <span class="brand-mark">
                    <AppLogoIcon class="size-5" />
                </span>
                <span class="leading-tight">
                    <span class="block font-semibold text-foreground"
                        >Inventario</span
                    >
                    <span class="block text-xs text-muted-foreground"
                        >Control patrimonial MR. LANA</span
                    >
                </span>
            </div>

            <div class="panel-body">
                <div class="rise" style="--d: 300ms">
                    <h1 class="panel-title">Inicia sesión</h1>
                    <p class="mt-2 text-[0.95rem] text-muted-foreground">
                        Entra con el correo que te dio el área de sistemas.
                    </p>
                </div>

                <div
                    v-if="status"
                    class="mt-6 rounded-lg border border-emerald-600/25 bg-emerald-600/10 px-3.5 py-2.5 text-sm font-medium text-emerald-700 dark:text-emerald-300"
                >
                    {{ status }}
                </div>

                <Form
                    v-bind="store.form()"
                    :reset-on-success="['password']"
                    v-slot="{ errors, processing }"
                    class="rise mt-8 grid gap-5"
                    style="--d: 450ms"
                >
                    <div class="grid gap-2">
                        <Label for="email">Correo electrónico</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="email"
                            placeholder="correo@empresa.com"
                            class="h-11 text-[0.95rem]"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between">
                            <Label for="password">Contraseña</Label>
                            <TextLink
                                v-if="canResetPassword"
                                :href="request()"
                                class="text-sm"
                                :tabindex="5"
                            >
                                ¿Olvidaste tu contraseña?
                            </TextLink>
                        </div>
                        <PasswordInput
                            id="password"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="Tu contraseña"
                            class="h-11 text-[0.95rem]"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <Label
                        for="remember"
                        class="flex w-fit items-center gap-3 font-normal text-muted-foreground"
                    >
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        Mantener la sesión abierta
                    </Label>

                    <button
                        type="submit"
                        class="submit"
                        :tabindex="4"
                        :disabled="processing"
                        data-test="login-button"
                    >
                        <Spinner v-if="processing" />
                        Iniciar sesión
                        <span class="submit-orb">
                            <ArrowRight class="size-4" />
                        </span>
                    </button>
                </Form>
            </div>

            <p class="panel-foot rise" style="--d: 650ms">
                © {{ year }} MR. LANA · Uso interno
            </p>
        </main>
    </div>
</template>

<style scoped>
.login {
    --paper: #ffffff;
    --stage-bg: #f3f7fd;
    --ink: #0f1b33;
    --ink-soft: #66738a;
    --accent: #1d4f9c;
    --ease-out: cubic-bezier(0.16, 1, 0.3, 1);
    min-height: 100svh;
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(400px, 34rem);
    background: var(--paper);
    color: var(--ink);
}
.dark .login {
    --paper: #0b1428;
    --stage-bg: #0f1a31;
    --ink: #ecf2ff;
    --ink-soft: #8a9bbb;
    --accent: #7ec3f0;
}

/* ── Escena ─────────────────────────────── */
.stage {
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(
            60% 50% at 50% 38%,
            rgba(126, 195, 240, 0.22),
            transparent 70%
        ),
        var(--stage-bg);
    border-right: 1px solid color-mix(in oklab, var(--ink) 8%, transparent);
}
.stage-canvas {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    transition: opacity 0.9s ease;
    touch-action: pan-y;
}
.stage.is-ready .stage-canvas {
    opacity: 1;
}
.stage-fallback {
    display: none;
    position: absolute;
    left: 50%;
    top: 34%;
    width: min(40%, 280px);
    translate: -50% -50%;
    fill: var(--ink);
}
.stage.no-3d .stage-fallback {
    display: block;
}

.stage-copy {
    position: absolute;
    left: clamp(28px, 5vw, 72px);
    right: clamp(28px, 5vw, 72px);
    bottom: clamp(32px, 7vh, 80px);
    pointer-events: none;
}
.stage-title {
    margin: 0;
    font-weight: 600;
    font-size: clamp(2rem, 1rem + 2.6vw, 3.6rem);
    line-height: 1;
    letter-spacing: -0.045em;
    text-wrap: balance;
    max-width: 14em;
}
.stage-title .is-light {
    color: var(--ink-soft);
}
.word {
    display: inline-block;
    overflow: hidden;
    vertical-align: top;
    padding-bottom: 0.1em;
    margin-bottom: -0.1em;
}
.word > span {
    display: inline-block;
    animation: line-up 1s var(--ease-out) both;
    animation-delay: var(--d, 0ms);
}
.stage-lead {
    margin: 1.1rem 0 0;
    max-width: 30rem;
    font-size: 1.05rem;
    line-height: 1.55;
    color: var(--ink-soft);
}

/* ── Panel de acceso ────────────────────── */
.panel {
    display: flex;
    flex-direction: column;
    padding: clamp(24px, 4vh, 40px) clamp(24px, 4vw, 56px);
    background: var(--paper);
}
.panel-brand {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.brand-mark {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 11px;
    background: #132a45;
    color: #7ec3f0;
}
.panel-body {
    width: 100%;
    max-width: 380px;
    margin: auto;
    padding-block: 40px;
}
.panel-title {
    margin: 0;
    font-size: 2rem;
    font-weight: 600;
    letter-spacing: -0.035em;
    color: var(--ink);
}
.panel-foot {
    margin: 0;
    font-size: 0.8rem;
    color: var(--ink-soft);
}

.submit {
    margin-top: 0.5rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    height: 48px;
    width: 100%;
    border-radius: 999px;
    background: #132a45;
    color: #fff;
    font-weight: 600;
    font-size: 0.98rem;
    padding-inline: 1.4rem 0.4rem;
    transition:
        background-color 0.2s ease,
        transform 0.15s ease;
}
.submit-orb {
    margin-left: auto;
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border-radius: 999px;
    background: #7ec3f0;
    color: #0b1a2c;
    transition: transform 0.35s var(--ease-out);
}
.submit:hover {
    background: #1d4f9c;
}
.submit:hover .submit-orb {
    transform: translateX(3px) rotate(-45deg);
}
.submit:active {
    transform: scale(0.99);
}
.submit:focus-visible {
    outline: 3px solid #7ec3f0;
    outline-offset: 3px;
}
.submit:disabled {
    opacity: 0.7;
    cursor: progress;
}
.dark .submit {
    background: #2f6df2;
}
.dark .submit:hover {
    background: #4a82f5;
}

.rise {
    animation: rise 0.9s var(--ease-out) both;
    animation-delay: var(--d, 0ms);
}
@keyframes line-up {
    from {
        transform: translateY(105%);
    }
    to {
        transform: none;
    }
}
@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

/* ── Celular: escena arriba, formulario abajo ── */
@media (max-width: 900px) {
    .login {
        grid-template-columns: 1fr;
    }
    .stage {
        height: 44svh;
        min-height: 300px;
        border-right: 0;
        border-bottom: 1px solid color-mix(in oklab, var(--ink) 8%, transparent);
    }
    .stage-copy {
        bottom: 18px;
        left: 22px;
        right: 22px;
    }
    .stage-title {
        font-size: clamp(1.5rem, 6.4vw, 2.1rem);
    }
    .stage-lead {
        display: none;
    }
    .panel-body {
        padding-block: 28px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .word > span,
    .rise {
        animation: none;
    }
}
</style>
