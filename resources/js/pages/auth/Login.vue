<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowRight, LockKeyhole, Mail } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import FloatField from '@/components/auth/FloatField.vue';
import type { QrVoxelController } from '@/components/auth/qrVoxelScene';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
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
            <div class="panel-bg" aria-hidden="true">
                <span class="blob b1" />
                <span class="blob b2" />
                <span class="blob b3" />
            </div>

            <p class="wordmark rise" style="--d: 150ms">
                Inventario <span>MR. LANA</span>
            </p>

            <div class="panel-center">
                <div class="card">
                    <div class="rise" style="--d: 250ms">
                        <h1 class="panel-title">Hola de nuevo</h1>
                        <p class="panel-sub">
                            Entra con tu correo de trabajo para ver y
                            administrar el inventario.
                        </p>
                    </div>

                    <div v-if="status" class="notice rise" style="--d: 300ms">
                        {{ status }}
                    </div>

                    <Form
                        v-bind="store.form()"
                        :reset-on-success="['password']"
                        v-slot="{ errors, processing }"
                        class="form rise"
                        style="--d: 380ms"
                    >
                        <div class="field">
                            <FloatField
                                id="email"
                                name="email"
                                type="email"
                                label="Correo electrónico"
                                :icon="Mail"
                                autocomplete="email"
                                autofocus
                                :tabindex="1"
                                :invalid="!!errors.email"
                            />
                            <InputError :message="errors.email" />
                        </div>

                        <div class="field">
                            <FloatField
                                id="password"
                                name="password"
                                type="password"
                                label="Contraseña"
                                :icon="LockKeyhole"
                                autocomplete="current-password"
                                :tabindex="2"
                                :invalid="!!errors.password"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <div class="row">
                            <label for="remember" class="remember">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    :tabindex="3"
                                />
                                Recordarme
                            </label>
                            <a
                                v-if="canResetPassword"
                                :href="request().url"
                                class="link"
                                :tabindex="5"
                                >¿Olvidaste tu contraseña?</a
                            >
                        </div>

                        <button
                            type="submit"
                            class="cta"
                            :tabindex="4"
                            :disabled="processing"
                            :aria-busy="processing"
                            data-test="login-button"
                        >
                            <Spinner v-if="processing" />
                            <template v-else>
                                Entrar
                                <ArrowRight class="cta-arrow size-[18px]" />
                            </template>
                        </button>
                    </Form>
                </div>
            </div>

            <p class="panel-foot rise" style="--d: 600ms">
                ¿No tienes acceso? Pídeselo al área de sistemas. ·
                {{ year }}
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
    --surface: #ffffff;
    --line: #d6deea;
    --ink-2: #46536a;
    --ink-3: #7a879c;
    --accent: #2563eb;
    --accent-soft: rgba(37, 99, 235, 0.14);
    position: relative;
    isolation: isolate;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    padding: clamp(24px, 4vh, 40px) clamp(24px, 4vw, 56px);
    background: var(--paper);
}
.dark .panel {
    --surface: #13203b;
    --line: #2a3a5a;
    --ink-2: #b3c2de;
    --ink-3: #8a9bbb;
    --accent: #5b8eff;
    --accent-soft: rgba(91, 142, 255, 0.2);
}

/* Fondo vivo: manchas de luz azul que se desplazan despacio */
.panel-bg {
    position: absolute;
    inset: 0;
    z-index: -1;
    pointer-events: none;
}
.blob {
    position: absolute;
    border-radius: 50%;
    filter: blur(70px);
    will-change: transform;
    animation: drift 26s ease-in-out infinite alternate;
}
.b1 {
    width: 32vmax;
    height: 32vmax;
    right: -12vmax;
    top: -14vmax;
    background: #2563eb;
    opacity: 0.18;
}
.b2 {
    width: 26vmax;
    height: 26vmax;
    left: -10vmax;
    top: 30%;
    background: #bfdbfe;
    opacity: 0.7;
    animation-duration: 32s;
    animation-delay: -8s;
}
.b3 {
    width: 22vmax;
    height: 22vmax;
    right: -4vmax;
    bottom: -12vmax;
    background: #7ec3f0;
    opacity: 0.35;
    animation-duration: 36s;
    animation-delay: -4s;
}
.dark .b1 {
    opacity: 0.3;
}
.dark .b2,
.dark .b3 {
    opacity: 0.18;
}
@keyframes drift {
    0% {
        transform: translate3d(0, 0, 0) scale(1);
    }
    50% {
        transform: translate3d(3vmax, 3vmax, 0) scale(1.08);
    }
    100% {
        transform: translate3d(-3vmax, 4vmax, 0) scale(0.96);
    }
}

.wordmark {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 650;
    letter-spacing: -0.02em;
    color: var(--ink);
}
.wordmark span {
    font-weight: 400;
    color: var(--ink-3);
}

.panel-center {
    flex: 1;
    display: grid;
    place-items: center;
    padding-block: 32px;
}
.card {
    width: 100%;
    max-width: 400px;
}
.panel-title {
    margin: 0;
    font-size: clamp(1.9rem, 1.4rem + 1.4vw, 2.4rem);
    font-weight: 600;
    line-height: 1.1;
    letter-spacing: -0.035em;
    color: var(--ink);
}
.panel-sub {
    margin: 0.7rem 0 0;
    font-size: 1rem;
    line-height: 1.55;
    color: var(--ink-2);
}
.notice {
    margin-top: 1.5rem;
    border-radius: 12px;
    padding: 0.7rem 0.9rem;
    font-size: 0.9rem;
    color: #0e7a55;
    background: rgba(14, 143, 100, 0.1);
}
.form {
    margin-top: 2rem;
    display: grid;
    gap: 1rem;
}
.field {
    display: grid;
    gap: 0.4rem;
}
.row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-top: 0.15rem;
    font-size: 0.92rem;
}
.remember {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    color: var(--ink-2);
    cursor: pointer;
}
.link {
    white-space: nowrap;
    color: var(--accent);
    font-weight: 500;
    text-decoration: none;
    border-radius: 4px;
}
.link:hover {
    text-decoration: underline;
    text-underline-offset: 3px;
}
.link:focus-visible {
    outline: 2px solid var(--accent);
    outline-offset: 2px;
}

.cta {
    margin-top: 0.6rem;
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    height: 54px;
    width: 100%;
    border-radius: 14px;
    background: var(--accent);
    color: #fff;
    font-weight: 600;
    font-size: 1rem;
    box-shadow:
        0 1px 0 rgba(255, 255, 255, 0.25) inset,
        0 10px 24px -10px rgba(37, 99, 235, 0.65);
    transition:
        background-color 0.2s ease,
        transform 0.15s ease,
        box-shadow 0.2s ease;
}
.cta-arrow {
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.cta:hover {
    background: #1d4ed8;
    box-shadow:
        0 1px 0 rgba(255, 255, 255, 0.25) inset,
        0 14px 30px -12px rgba(37, 99, 235, 0.75);
}
.cta:hover .cta-arrow {
    transform: translateX(4px);
}
.cta:active {
    transform: scale(0.99);
}
.cta:focus-visible {
    outline: 3px solid var(--accent-soft);
    outline-offset: 3px;
}
.cta:disabled {
    opacity: 0.75;
    cursor: progress;
}
.dark .cta {
    background: #2f6df2;
}
.dark .cta:hover {
    background: #4a82f5;
}

.panel-foot {
    margin: 0;
    font-size: 0.82rem;
    color: var(--ink-3);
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
    .panel-center {
        padding-block: 8px 24px;
    }
    .card {
        padding: 22px;
        border-radius: 22px;
        background: color-mix(in srgb, var(--surface) 80%, transparent);
        backdrop-filter: blur(20px) saturate(1.4);
        border: 1px solid var(--line);
        box-shadow: 0 20px 40px -24px rgba(19, 42, 69, 0.35);
    }
    .panel-foot {
        text-align: center;
    }
}

@media (prefers-reduced-motion: reduce) {
    .word > span,
    .rise,
    .blob {
        animation: none;
    }
}
</style>
