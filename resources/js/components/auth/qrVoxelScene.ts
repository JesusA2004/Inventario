import {
    ACESFilmicToneMapping,
    AdditiveBlending,
    BufferAttribute,
    BufferGeometry,
    Color,
    DirectionalLight,
    DynamicDrawUsage,
    HemisphereLight,
    InstancedMesh,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    NormalBlending,
    Object3D,
    PerspectiveCamera,
    Plane,
    PlaneGeometry,
    PMREMGenerator,
    Points,
    Quaternion,
    Raycaster,
    Scene,
    ShaderMaterial,
    SRGBColorSpace,
    Vector2,
    Vector3,
    WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';

/**
 * Escena del login: bloques (las "cajas" del inventario) que llegan volando y
 * arman un código QR en 3D. El cursor los aparta, un clic manda una onda y una
 * línea de escaneo recorre el código cada pocos segundos levantando los
 * bloques por donde pasa.
 *
 * Un solo InstancedMesh (una llamada de dibujo), DPR limitado y pausa cuando
 * la pestaña no está visible. Con movimiento reducido se dibuja ya armado y
 * quieto.
 */
export interface QrVoxelController {
    resize(): void;
    pulse(clientX: number, clientY: number): void;
    setDark(dark: boolean): void;
    setActive(on: boolean): void;
    dispose(): void;
}

interface Opts {
    lite: boolean;
    reduced: boolean;
    dark: boolean;
}

const SIZE = 25;

type Kind = 'eye' | 'data' | 'timing';

/** Módulos encendidos de un QR decorativo 25×25 (ojos, alineación, sincronía y datos). */
function qrModules(): { x: number; y: number; kind: Kind }[] {
    const out: { x: number; y: number; kind: Kind }[] = [];
    const finders = [
        [0, 0],
        [SIZE - 7, 0],
        [0, SIZE - 7],
    ];
    const hash = (x: number, y: number) => {
        let h = (x * 374761393 + y * 668265263) ^ 0x5bd1e995;
        h = Math.imul(h ^ (h >>> 13), 1274126177);

        return ((h ^ (h >>> 16)) >>> 0) % 100;
    };

    for (let y = 0; y < SIZE; y++) {
        for (let x = 0; x < SIZE; x++) {
            let reserved = false;
            let on = false;
            let kind: Kind = 'data';

            for (const [ox, oy] of finders) {
                const dx = x - ox!;
                const dy = y - oy!;

                if (dx >= -1 && dx <= 7 && dy >= -1 && dy <= 7) {
                    reserved = true;

                    if (dx >= 0 && dx < 7 && dy >= 0 && dy < 7) {
                        const border =
                            dx === 0 || dx === 6 || dy === 0 || dy === 6;
                        const center = dx >= 2 && dx <= 4 && dy >= 2 && dy <= 4;
                        on = border || center;
                        kind = 'eye';
                    }
                }
            }

            // Patrón de alineación
            const ax = x - 16;
            const ay = y - 16;

            if (!reserved && ax >= 0 && ax < 5 && ay >= 0 && ay < 5) {
                reserved = true;
                on =
                    ax === 0 ||
                    ax === 4 ||
                    ay === 0 ||
                    ay === 4 ||
                    (ax === 2 && ay === 2);
                kind = 'eye';
            }

            // Líneas de sincronía
            if (!reserved && (x === 6 || y === 6)) {
                reserved = true;
                on = (x + y) % 2 === 0;
                kind = 'timing';
            }

            if (!reserved) {
                on = hash(x, y) < 48;
            }

            if (on) {
                out.push({ x, y, kind });
            }
        }
    }

    return out;
}

const PALETTE = {
    light: {
        eye: '#1d4f9c',
        data: '#132a45',
        alt: '#ffffff',
        spark: '#7ec3f0',
        particles: ['#132a45', '#8aa0b8', '#1d4f9c'],
    },
    dark: {
        eye: '#7ec3f0',
        data: '#e8f1f9',
        alt: '#3b6fb6',
        spark: '#7ec3f0',
        particles: ['#c4e4f8', '#4f6c8c', '#7ec3f0'],
    },
};

export async function createQrVoxelScene(
    canvas: HTMLCanvasElement,
    opts: Opts,
): Promise<QrVoxelController> {
    const renderer = new WebGLRenderer({
        canvas,
        antialias: !opts.lite,
        alpha: true,
        powerPreference: 'high-performance',
        preserveDrawingBuffer: opts.reduced,
    });
    renderer.setPixelRatio(
        Math.min(window.devicePixelRatio, opts.lite ? 1.5 : 1.75),
    );
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;

    const scene = new Scene();
    const pmrem = new PMREMGenerator(renderer);
    const envTex = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environment = envTex;
    pmrem.dispose();

    const camera = new PerspectiveCamera(32, 1, 0.1, 300);
    scene.add(new HemisphereLight('#ffffff', '#d8dde6', 0.45));
    const key = new DirectionalLight('#ffffff', 2.1);
    key.position.set(-9, 12, 10);
    scene.add(key);
    const rim = new DirectionalLight('#ffffff', 0.9);
    rim.position.set(10, -4, -6);
    scene.add(rim);

    const modules = qrModules();
    const N = modules.length;
    const half = (SIZE - 1) / 2;
    const target = modules.map((m) => new Vector3(m.x - half, half - m.y, 0));

    const geo = new RoundedBoxGeometry(0.9, 0.9, 1.5, 2, 0.15);
    const mat = new MeshStandardMaterial({
        color: '#ffffff',
        roughness: 0.28,
        metalness: 0.05,
        envMapIntensity: 0.8,
    });
    const mesh = new InstancedMesh(geo, mat, N);
    mesh.instanceMatrix.setUsage(DynamicDrawUsage);
    scene.add(mesh);

    const rnd = MathUtils.seededRandom;
    MathUtils.seededRandom(11);
    const cloud: Vector3[] = [];
    const delay: number[] = [];
    const spinAxis: Vector3[] = [];
    const spinSpeed: number[] = [];
    const off: Vector3[] = [];
    const offV: Vector3[] = [];
    const kick: number[] = [];
    const tone: number[] = [];

    for (let i = 0; i < N; i++) {
        const u = rnd() * Math.PI * 2;
        const v = Math.acos(2 * rnd() - 1);
        const r = 14 + rnd() * 18;
        cloud.push(
            new Vector3(
                Math.sin(v) * Math.cos(u) * r * 1.5,
                Math.sin(v) * Math.sin(u) * r * 0.8,
                Math.cos(v) * r - 8,
            ),
        );
        // Se arma de arriba hacia abajo, como si se imprimiera
        delay.push(rnd() * 0.35 + (modules[i]!.y / SIZE) * 0.4);
        spinAxis.push(
            new Vector3(rnd() - 0.5, rnd() - 0.5, rnd() - 0.5).normalize(),
        );
        spinSpeed.push(0.6 + rnd() * 1.6);
        off.push(new Vector3());
        offV.push(new Vector3());
        kick.push(0);
        tone.push(rnd());
    }

    const color = new Color();
    function paint(dark: boolean) {
        const p = dark ? PALETTE.dark : PALETTE.light;

        for (let i = 0; i < N; i++) {
            const m = modules[i]!;
            const k = tone[i]!;

            if (m.kind === 'eye') {
                color.set(p.eye);
            } else {
                color.set(k < 0.8 ? p.data : k < 0.94 ? p.alt : p.spark);
            }

            mesh.setColorAt(i, color);
        }

        mesh.instanceColor!.needsUpdate = true;
        pc.forEach((c, i) => c.set(p.particles[i]!));

        for (let i = 0; i < PN; i++) {
            const c = pc[pIdx[i]!]!;
            pCol[i * 3] = c.r;
            pCol[i * 3 + 1] = c.g;
            pCol[i * 3 + 2] = c.b;
        }

        pGeo.getAttribute('aColor').needsUpdate = true;
        scanMat.color.set(p.spark);
    }

    /* Partículas que flotan alrededor del código (un solo Points con shader propio) */
    const PN = opts.lite ? 220 : 520;
    const pPos = new Float32Array(PN * 3);
    const pSize = new Float32Array(PN);
    const pCol = new Float32Array(PN * 3);
    const pPhase = new Float32Array(PN);
    const pIdx = new Uint8Array(PN);
    const pc = [new Color(), new Color(), new Color()];
    const span = SIZE * 1.25;

    for (let i = 0; i < PN; i++) {
        pPos[i * 3] = (rnd() - 0.5) * span * 2.4;
        pPos[i * 3 + 1] = (rnd() - 0.5) * span * 2;
        pPos[i * 3 + 2] = -SIZE * 0.8 + rnd() * SIZE * 1.1;
        pSize[i] = rnd() < 0.18 ? 5 + rnd() * 8 : 1.6 + rnd() * 2.6;
        const k = rnd();
        pIdx[i] = k < 0.5 ? 0 : k < 0.8 ? 1 : 2;
        pPhase[i] = rnd() * 100;
    }

    const pGeo = new BufferGeometry();
    pGeo.setAttribute('position', new BufferAttribute(pPos, 3));
    pGeo.setAttribute('aSize', new BufferAttribute(pSize, 1));
    pGeo.setAttribute('aColor', new BufferAttribute(pCol, 3));
    pGeo.setAttribute('aPhase', new BufferAttribute(pPhase, 1));
    const pMat = new ShaderMaterial({
        transparent: true,
        depthWrite: false,
        toneMapped: false,
        blending: NormalBlending,
        uniforms: {
            uTime: { value: 0 },
            uPointer: { value: new Vector3(999, 999, 0) },
            uSpanY: { value: span },
            uPx: { value: renderer.getPixelRatio() },
            uFade: { value: 0 },
        },
        vertexShader: `
            attribute float aSize; attribute vec3 aColor; attribute float aPhase;
            uniform float uTime; uniform vec3 uPointer; uniform float uSpanY; uniform float uPx; uniform float uFade;
            varying vec3 vColor; varying float vAlpha;
            void main() {
                vec3 p = position;
                float speed = 0.3 + fract(aPhase * 0.37) * 0.55;
                p.y = mod(p.y + uSpanY + uTime * speed, uSpanY * 2.0) - uSpanY;
                p.x += sin(uTime * 0.5 + aPhase) * 0.9;
                vec2 d = p.xy - uPointer.xy;
                p.xy += normalize(d + 0.0001) * smoothstep(7.0, 0.0, length(d)) * 3.0;
                vec4 mv = modelViewMatrix * vec4(p, 1.0);
                gl_Position = projectionMatrix * mv;
                gl_PointSize = aSize * uPx * (115.0 / -mv.z);
                float edge = smoothstep(uSpanY, uSpanY * 0.7, abs(p.y));
                vAlpha = edge * uFade * (0.5 + 0.4 * sin(uTime * 1.3 + aPhase));
                vColor = aColor;
            }`,
        fragmentShader: `
            varying vec3 vColor; varying float vAlpha;
            void main() {
                float d = length(gl_PointCoord - 0.5);
                float a = smoothstep(0.5, 0.3, d) * vAlpha;
                if (a < 0.01) discard;
                gl_FragColor = vec4(vColor, a);
            }`,
    });
    const particles = new Points(pGeo, pMat);
    particles.frustumCulled = false;
    scene.add(particles);

    /* Línea de escaneo: una banda de luz que baja por el código */
    const scanMat = new MeshBasicMaterial({
        color: '#7ec3f0',
        transparent: true,
        opacity: 0,
        blending: AdditiveBlending,
        depthWrite: false,
    });
    const scan = new Mesh(new PlaneGeometry(SIZE + 4, 0.35), scanMat);
    scan.position.z = 1.4;
    scene.add(scan);
    const SCAN_EVERY = 6.5;
    const SCAN_TIME = 1.8;

    paint(opts.dark);

    const dummy = new Object3D();
    const q = new Quaternion();
    const tmp = new Vector3();
    const ray = new Raycaster();
    const plane = new Plane(new Vector3(0, 0, 1), 0);
    const ndc = new Vector2(9, 9);
    const pointerWorld = new Vector3(999, 999, 0);
    let pointerActive = false;
    const tilt = new Vector2();
    const tiltT = new Vector2();

    let intro = opts.reduced ? 1 : 0;
    let active = true;
    let raf = 0;
    let last = performance.now();
    let elapsed = 0;
    const pulses: { at: Vector3; t: number }[] = [];

    const clamp01 = (t: number) => Math.min(1, Math.max(0, t));
    const easeInOut = (t: number) =>
        t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;

    function fit() {
        const w = canvas.clientWidth || 1;
        const h = canvas.clientHeight || 1;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        const vFov = MathUtils.degToRad(camera.fov);
        const hFov = 2 * Math.atan(Math.tan(vFov / 2) * camera.aspect);
        const share = w < 700 ? 0.6 : 0.5;
        const byWidth = SIZE / share / 2 / Math.tan(hFov / 2);
        const byHeight =
            SIZE / (w < 700 ? 0.58 : 0.56) / 2 / Math.tan(vFov / 2);
        camera.userData.dist = Math.max(byWidth, byHeight);
        // En escritorio el código queda un poco arriba para dejar aire al titular
        camera.userData.lift = w < 700 ? -SIZE * 0.2 : -SIZE * 0.16;
        camera.updateProjectionMatrix();
    }

    function onMove(e: PointerEvent) {
        const r = canvas.getBoundingClientRect();
        ndc.set(
            ((e.clientX - r.left) / r.width) * 2 - 1,
            -((e.clientY - r.top) / r.height) * 2 + 1,
        );
        pointerActive =
            e.clientX >= r.left &&
            e.clientX <= r.right &&
            e.clientY >= r.top &&
            e.clientY <= r.bottom;
        tiltT.set(pointerActive ? ndc.x : 0, pointerActive ? ndc.y : 0);
    }

    function onLeave() {
        pointerActive = false;
        tiltT.set(0, 0);
    }

    window.addEventListener('pointermove', onMove, { passive: true });
    canvas.addEventListener('pointerleave', onLeave);

    function frame(now: number) {
        raf = requestAnimationFrame(frame);
        const dt = Math.min(0.05, (now - last) / 1000);
        last = now;

        if (!active) {
            return;
        }

        elapsed += dt;
        pMat.uniforms.uTime.value = opts.reduced ? 0 : elapsed;
        pMat.uniforms.uFade.value = opts.reduced
            ? 1
            : Math.min(1, pMat.uniforms.uFade.value + dt * 0.8);

        if (!opts.reduced && intro < 1) {
            intro = Math.min(1, intro + dt / 2.4);
        }

        // Cámara: vaivén lento + inclinación con el cursor
        tilt.lerp(tiltT, 1 - Math.pow(0.001, dt));
        const dist = camera.userData.dist as number;
        const lift = camera.userData.lift as number;
        const sway = opts.reduced ? 0 : Math.sin(elapsed * 0.25) * 0.12;
        const ang = -0.18 + sway + tilt.x * 0.14;
        const elev = 0.1 - tilt.y * 0.08;
        camera.position.set(
            Math.sin(ang) * dist,
            Math.sin(elev) * dist + lift,
            Math.cos(ang) * dist * Math.cos(elev),
        );
        camera.lookAt(0, lift, 0);

        if (pointerActive && !opts.reduced) {
            ray.setFromCamera(ndc, camera);
            ray.ray.intersectPlane(plane, pointerWorld);
        } else {
            pointerWorld.set(999, 999, 0);
        }

        for (let p = pulses.length - 1; p >= 0; p--) {
            pulses[p]!.t += dt;

            if (pulses[p]!.t > 1.8) {
                pulses.splice(p, 1);
            }
        }

        // Escaneo periódico (sólo cuando el código ya está armado)
        let scanY = 999;

        if (!opts.reduced && intro >= 1) {
            const t = (elapsed % SCAN_EVERY) / SCAN_TIME;

            if (t <= 1) {
                scanY = half + 2 - easeInOut(t) * (SIZE + 4);
                scan.position.y = scanY;
                scanMat.opacity = Math.sin(t * Math.PI) * 0.75;
            } else {
                scanMat.opacity = 0;
            }
        }

        for (let i = 0; i < N; i++) {
            const a = easeInOut(clamp01((intro - delay[i]! * 0.7) / 0.5));
            tmp.copy(cloud[i]!).lerp(target[i]!, a);
            tmp.z +=
                Math.sin(
                    elapsed * 1.2 + target[i]!.x * 0.3 + target[i]!.y * 0.2,
                ) *
                0.1 *
                a;

            // La línea de escaneo levanta los bloques por donde pasa
            const sd = Math.abs(tmp.y - scanY);

            if (sd < 1.6) {
                tmp.z += (1.6 - sd) * 0.55;
            }

            const dx = tmp.x - pointerWorld.x;
            const dy = tmp.y - pointerWorld.y;
            const d2 = dx * dx + dy * dy;
            const R = 3.4;

            if (d2 < R * R) {
                const d = Math.sqrt(d2) || 0.001;
                const f = (1 - d / R) * 1.6;
                offV[i]!.x += (dx / d) * f * dt * 20;
                offV[i]!.y += (dy / d) * f * dt * 20;
                offV[i]!.z += f * dt * 32;
                kick[i] = Math.min(1.2, kick[i]! + f * dt * 6);
            }

            for (const pl of pulses) {
                const ring = Math.abs(
                    Math.hypot(tmp.x - pl.at.x, tmp.y - pl.at.y) - pl.t * 14,
                );

                if (ring < 1.2) {
                    offV[i]!.z += (1.2 - ring) * dt * 70 * (1 - pl.t / 1.8);
                    kick[i] = Math.min(1.4, kick[i]! + dt * 4);
                }
            }

            offV[i]!.addScaledVector(off[i]!, -dt * 38).multiplyScalar(
                Math.pow(0.02, dt),
            );
            off[i]!.addScaledVector(offV[i]!, dt);
            kick[i] = kick[i]! * Math.pow(0.15, dt);

            const loose = 1 - a + kick[i]!;
            q.setFromAxisAngle(
                spinAxis[i]!,
                (elapsed * spinSpeed[i]! + i) * Math.min(1, loose),
            );
            dummy.position.copy(tmp).add(off[i]!);
            dummy.quaternion.copy(q);
            dummy.scale.setScalar(1);
            dummy.updateMatrix();
            mesh.setMatrixAt(i, dummy.matrix);
        }

        mesh.instanceMatrix.needsUpdate = true;
        pMat.uniforms.uPointer.value.copy(pointerWorld);
        renderer.render(scene, camera);

        if (opts.reduced) {
            cancelAnimationFrame(raf);
            raf = 0;
        }
    }

    fit();
    raf = requestAnimationFrame(frame);

    const redraw = () => {
        if (opts.reduced && !raf) {
            raf = requestAnimationFrame(frame);
        }
    };

    return {
        resize() {
            fit();
            redraw();
        },
        pulse(x, y) {
            if (opts.reduced) {
                return;
            }

            const r = canvas.getBoundingClientRect();
            ray.setFromCamera(
                new Vector2(
                    ((x - r.left) / r.width) * 2 - 1,
                    -((y - r.top) / r.height) * 2 + 1,
                ),
                camera,
            );
            const at = new Vector3();

            if (ray.ray.intersectPlane(plane, at)) {
                pulses.push({ at, t: 0 });
            }
        },
        setDark(dark) {
            paint(dark);
            redraw();
        },
        setActive(on) {
            active = on;
            last = performance.now();
        },
        dispose() {
            cancelAnimationFrame(raf);
            window.removeEventListener('pointermove', onMove);
            canvas.removeEventListener('pointerleave', onLeave);
            geo.dispose();
            mat.dispose();
            mesh.dispose();
            pGeo.dispose();
            pMat.dispose();
            scan.geometry.dispose();
            scanMat.dispose();
            envTex.dispose();
            renderer.dispose();
        },
    };
}
