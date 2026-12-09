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
    words: s.text.split(' ').map((w) => ({ w, d: 250 + n++ * 35 })),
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
                <p class="stage-lead rise" style="--d: 700ms">
                    Etiquetas QR, rondas de escaneo, responsivas y mantenimiento
                    de los equipos de MR. LANA en un solo lugar.
                </p>
            </div>
        </section>

        <!-- Acceso -->
        <main class="panel">
            <p class="wordmark rise" style="--d: 40ms">
                Inventario <span>MR. LANA</span>
            </p>

            <div class="panel-center">
                <div class="card">
                    <div class="rise" style="--d: 100ms">
                        <h1 class="panel-title">Iniciar sesión</h1>
                        <p class="panel-sub">Usa tu correo de trabajo.</p>
                    </div>

                    <div v-if="status" class="notice rise" style="--d: 140ms">
                        {{ status }}
                    </div>

                    <Form
                        v-bind="store.form()"
                        :reset-on-success="['password']"
                        v-slot="{ errors, processing }"
                        class="form rise"
                        style="--d: 180ms"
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

            <p class="panel-foot rise" style="--d: 260ms">
                ¿No tienes acceso? Pídeselo al área de sistemas. ·
                {{ year }}
            </p>
        </main>
    </div>
</template>

<style scoped>
.login {
    --paper: var(--card);
    --stage-bg: var(--background);
    --ink: var(--foreground);
    --ink-soft: var(--muted-foreground);
    --accent: var(--primary);
    --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
    min-height: 100svh;
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(400px, 34rem);
    background: var(--paper);
    color: var(--ink);
}

/* ── Escena ─────────────────────────────── */
.stage {
    position: relative;
    overflow: hidden;
    background: var(--stage-bg);
    border-right: 1px solid var(--border);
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
    font-size: clamp(1.75rem, 1rem + 1.8vw, 2.75rem);
    line-height: 1.05;
    letter-spacing: -0.035em;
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
    animation: line-up 0.5s var(--ease-out) both;
    animation-delay: var(--d, 0ms);
}
.stage-lead {
    margin: 0.9rem 0 0;
    max-width: 30rem;
    font-size: 0.9375rem;
    line-height: 1.55;
    color: var(--ink-soft);
}

/* ── Panel de acceso ────────────────────── */
.panel {
    --surface: var(--card);
    --line: var(--border);
    --ink-2: var(--muted-foreground);
    --ink-3: var(--ink-3);
    --accent: var(--primary);
    --accent-soft: color-mix(in oklab, var(--primary) 22%, transparent);
    position: relative;
    isolation: isolate;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    padding: clamp(24px, 4vh, 40px) clamp(24px, 4vw, 56px);
    background: var(--paper);
}

.wordmark {
    margin: 0;
    font-size: 0.9375rem;
    font-weight: 600;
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
    max-width: 360px;
}
.panel-title {
    margin: 0;
    font-size: 1.375rem;
    font-weight: 600;
    line-height: 1.2;
    letter-spacing: -0.02em;
    color: var(--ink);
}
.panel-sub {
    margin: 0.375rem 0 0;
    font-size: 0.875rem;
    line-height: 1.5;
    color: var(--ink-2);
}
.notice {
    margin-top: 1.25rem;
    border-radius: 8px;
    padding: 0.7rem 0.9rem;
    font-size: 0.8125rem;
    color: var(--success);
    background: var(--success-soft);
}
.form {
    margin-top: 1.5rem;
    display: grid;
    gap: 0.875rem;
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
    font-size: 0.8125rem;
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
    margin-top: 0.4rem;
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    height: 44px;
    width: 100%;
    border: 0;
    border-radius: 10px;
    background: var(--primary);
    color: var(--primary-foreground);
    font-weight: 500;
    font-size: 0.9375rem;
    cursor: pointer;
    transition:
        background-color 180ms var(--ease-out),
        transform 140ms var(--ease-out);
}
.cta-arrow {
    transition: transform 180ms var(--ease-out);
}
.cta:hover {
    background: color-mix(in oklab, var(--primary) 90%, black);
}
.cta:hover .cta-arrow {
    transform: translateX(2px);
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

.panel-foot {
    margin: 0;
    font-size: 0.75rem;
    color: var(--ink-3);
}

.rise {
    animation: rise 0.4s var(--ease-out) both;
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
        transform: translateY(6px);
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
        height: 34svh;
        min-height: 220px;
        border-right: 0;
        border-bottom: 1px solid var(--border);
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
        padding: 20px;
        border-radius: 14px;
        background: var(--surface);
        border: 1px solid var(--line);
        box-shadow: var(--shadow-soft);
    }
    .panel-foot {
        text-align: center;
    }
}

@media (prefers-reduced-motion: reduce) {
    .word > span,
    .rise {
        animation: none;
    }
}
</style>
