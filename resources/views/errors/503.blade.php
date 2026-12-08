{{--
    Pantalla de mantenimiento (503). Se muestra con `php artisan down` en la web
    y en la PWA instalada. Es autocontenida: sin Vite, sin fuentes externas ni
    JavaScript, para que funcione aunque el build esté a medio desplegar.
    Recomendado: `php artisan down --render="errors::503" --retry=60`
    (pre-renderiza esta vista y no toca la base de datos mientras dure).
--}}
@php
    // QR decorativo de 21×21 que se "arma" en la pantalla del monitor.
    $n = 21;
    $finder = function (int $x, int $y): ?bool {
        foreach ([[0, 0], [14, 0], [0, 14]] as [$ox, $oy]) {
            $dx = $x - $ox;
            $dy = $y - $oy;
            if ($dx >= 0 && $dx < 7 && $dy >= 0 && $dy < 7) {
                $borde = $dx === 0 || $dx === 6 || $dy === 0 || $dy === 6;
                $centro = $dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4;

                return $borde || $centro;
            }
            if ($dx >= -1 && $dx <= 7 && $dy >= -1 && $dy <= 7) {
                return false;
            }
        }

        return null;
    };
    $modulos = [];
    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            $f = $finder($x, $y);
            $on = $f ?? (crc32("mrlana-{$x}-{$y}") % 100) < 47;
            if ($on) {
                $modulos[] = [$x, $y, $f !== null];
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b1a2c">
    <meta http-equiv="refresh" content="60">
    <title>En mantenimiento · Inventario MR. LANA</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        :root {
            --noche: #07111e;
            --marino: #0b1a2c;
            --marino-medio: #132a45;
            --acero: #23405f;
            --cielo: #7ec3f0;
            --cielo-claro: #c4e4f8;
            --ambar: #f2b84b;
            --verde: #5fd3a2;
            --texto: #e8f1f9;
            --texto-suave: #9fb6cc;
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            font-family: "Segoe UI Variable Display", "Segoe UI", system-ui, -apple-system, Roboto, "Helvetica Neue", Arial, sans-serif;
            color: var(--texto);
            background:
                radial-gradient(70% 55% at 50% 38%, rgba(126, 195, 240, .13), transparent 70%),
                linear-gradient(180deg, var(--marino) 0%, var(--noche) 100%);
            display: grid;
            place-items: center;
            overflow: hidden;
            padding: max(24px, env(safe-area-inset-top)) max(20px, env(safe-area-inset-right)) max(24px, env(safe-area-inset-bottom)) max(20px, env(safe-area-inset-left));
        }

        /* ---------- Fondo: pistas de circuito con pulsos de señal ---------- */
        .circuito {
            position: fixed; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 0;
            -webkit-mask-image: radial-gradient(38rem 30rem at 50% 55%, transparent 45%, #000 80%);
            mask-image: radial-gradient(38rem 30rem at 50% 55%, transparent 45%, #000 80%);
        }
        .pista { fill: none; stroke: rgba(126, 195, 240, .1); stroke-width: 1.4; }
        .pulso {
            fill: none; stroke: var(--cielo); stroke-width: 2.2; stroke-linecap: round;
            stroke-dasharray: 26 1400; stroke-dashoffset: 1426;
            filter: drop-shadow(0 0 4px rgba(126, 195, 240, .9));
            animation: senal 6s linear infinite;
        }
        .pulso.p2 { animation-duration: 7.5s; animation-delay: -2s; }
        .pulso.p3 { animation-duration: 5.2s; animation-delay: -3.6s; stroke: var(--verde); filter: drop-shadow(0 0 4px rgba(95, 211, 162, .9)); }
        .pulso.p4 { animation-duration: 8.4s; animation-delay: -1s; }
        .pulso.p5 { animation-duration: 6.6s; animation-delay: -4.4s; stroke: var(--ambar); filter: drop-shadow(0 0 4px rgba(242, 184, 75, .8)); }
        .pulso.p6 { animation-duration: 7s; animation-delay: -5.5s; }
        @keyframes senal { to { stroke-dashoffset: 0; } }
        .pad { fill: var(--marino); stroke: rgba(126, 195, 240, .28); stroke-width: 1.4; }

        main {
            position: relative; z-index: 1; width: 100%; max-width: 42rem; text-align: center;
            display: grid; gap: 1.05rem; justify-items: center;
            animation: aparecer .9s cubic-bezier(.2, .8, .2, 1) both;
        }
        @keyframes aparecer { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }

        /* ---------- Escena: monitor, CPU y celular ---------- */
        .escena { position: relative; width: min(86vw, 360px); aspect-ratio: 360 / 270; margin-bottom: .4rem; }
        .escena > svg { position: absolute; overflow: visible; }

        .monitor { left: 50%; top: 0; width: 72%; transform: translateX(-50%); animation: flotar 5s ease-in-out infinite; }
        @keyframes flotar { 0%, 100% { translate: 0 0; } 50% { translate: 0 -6px; } }
        .pantalla-brillo { animation: parpadeo 4s ease-in-out infinite; }
        @keyframes parpadeo { 0%, 100% { opacity: .55; } 50% { opacity: .85; } }

        .qr rect { fill: var(--cielo-claro); opacity: 0; animation: armar 7s ease-out infinite; }
        .qr rect.ojo { fill: var(--cielo); }
        @keyframes armar {
            0% { opacity: 0; transform: scale(.2); }
            8%, 78% { opacity: 1; transform: none; }
            90%, 100% { opacity: 0; transform: none; }
        }
        .barrido { animation: barrer 3.5s ease-in-out infinite; }
        @keyframes barrer { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(96px); } }
        .led { animation: led 1.6s steps(2, jump-none) infinite; }
        @keyframes led { 50% { fill: var(--marino-medio); } }

        .cpu { left: 0; bottom: 2%; width: 27%; animation: flotar 4.2s ease-in-out infinite -1.5s; }
        .ventilador { transform-box: fill-box; transform-origin: center; animation: girar 1.4s linear infinite; }
        @keyframes girar { to { transform: rotate(360deg); } }

        .celular { right: 1%; bottom: 3%; width: 20%; transform: rotate(8deg); animation: flotar 4.6s ease-in-out infinite -3s; }
        .haz { transform-box: fill-box; transform-origin: center top; animation: haz 2.2s ease-in-out infinite; }
        @keyframes haz { 0%, 100% { opacity: .25; transform: scaleY(.85); } 50% { opacity: .7; transform: scaleY(1); } }
        .check { stroke-dasharray: 30; stroke-dashoffset: 30; animation: palomita 2.2s ease-in-out infinite; }
        @keyframes palomita { 0%, 35% { stroke-dashoffset: 30; } 55%, 85% { stroke-dashoffset: 0; } 100% { stroke-dashoffset: 30; opacity: 0; } }

        .herramienta { left: 79%; top: -9%; width: 13%; transform-origin: 50% 85%; animation: apretar 2.6s ease-in-out infinite; }
        @keyframes apretar { 0%, 100% { transform: rotate(-18deg); } 50% { transform: rotate(22deg); } }

        /* ---------- Texto ---------- */
        .marca { display: inline-flex; align-items: center; gap: .55rem; font-weight: 600; font-size: .95rem; color: var(--cielo-claro); }
        .marca svg { width: 26px; height: 26px; }
        h1 { margin: 0; font-size: clamp(1.9rem, 6.4vw, 3rem); line-height: 1.12; font-weight: 750; letter-spacing: -.02em; text-wrap: balance; }
        p { margin: 0; color: var(--texto-suave); line-height: 1.6; max-width: 31rem; font-size: clamp(1rem, 3.5vw, 1.15rem); text-wrap: pretty; }

        .estado {
            display: inline-flex; align-items: center; gap: .7rem;
            font-size: .92rem; color: var(--texto);
            background: rgba(19, 42, 69, .7); border: 1px solid rgba(126, 195, 240, .18);
            padding: .55rem 1rem; border-radius: 12px;
        }
        .estado .punto { width: 9px; height: 9px; border-radius: 50%; background: var(--ambar); box-shadow: 0 0 0 0 rgba(242, 184, 75, .6); animation: latido 1.8s ease-out infinite; }
        @keyframes latido { 70% { box-shadow: 0 0 0 9px rgba(242, 184, 75, 0); } 100% { box-shadow: 0 0 0 0 rgba(242, 184, 75, 0); } }
        .estado .pasos { position: relative; display: inline-block; height: 1.4em; overflow: hidden; text-align: left; min-width: 15.5em; }
        .estado .pasos span { display: block; height: 1.4em; line-height: 1.4em; animation: pasos 12s cubic-bezier(.7, 0, .3, 1) infinite; }
        @keyframes pasos {
            0%, 22% { transform: translateY(0); }
            25%, 47% { transform: translateY(-100%); }
            50%, 72% { transform: translateY(-200%); }
            75%, 97% { transform: translateY(-300%); }
            100% { transform: translateY(-400%); }
        }

        .barra { width: min(100%, 22rem); height: 6px; border-radius: 999px; background: rgba(126, 195, 240, .12); overflow: hidden; }
        .barra span { display: block; height: 100%; width: 38%; border-radius: inherit; background: linear-gradient(90deg, transparent, var(--cielo), var(--cielo-claro)); animation: cargar 1.9s ease-in-out infinite; }
        @keyframes cargar { 0% { transform: translateX(-110%); } 100% { transform: translateX(270%); } }

        .boton {
            margin-top: .2rem; display: inline-flex; align-items: center; gap: .55rem;
            font: inherit; font-weight: 650; font-size: 1.02rem; color: var(--marino);
            background: var(--cielo); text-decoration: none;
            padding: .9rem 1.9rem; border-radius: 12px; min-height: 50px;
            box-shadow: 0 10px 28px rgba(126, 195, 240, .22), inset 0 -2px 0 rgba(11, 26, 44, .18);
            transition: transform .15s ease, background-color .15s ease;
        }
        .boton svg { width: 18px; height: 18px; }
        .boton:hover { background: var(--cielo-claro); transform: translateY(-2px); }
        .boton:active { transform: translateY(0) scale(.98); }
        .boton:focus-visible { outline: 3px solid var(--cielo-claro); outline-offset: 3px; }
        .nota { font-size: .82rem; color: rgba(159, 182, 204, .75); }

        @media (max-height: 640px) { .escena { width: min(70vw, 260px); } }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
            .qr rect { opacity: 1; }
            .pulso { display: none; }
            .check { stroke-dashoffset: 0; }
            .estado .pasos span:not(:first-child) { display: none; }
        }
    </style>
</head>
<body>
    {{-- Pistas de circuito impreso con señales viajando --}}
    <svg class="circuito" viewBox="0 0 1200 800" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        @php
            $pistas = [
                'M-20 120 H220 L280 180 H470',
                'M1220 90 H960 L900 150 H760 L720 190',
                'M-20 640 H180 L250 570 H420 L470 520',
                'M1220 700 H1010 L940 630 H780',
                'M120 820 V700 L190 630 H300',
                'M1080 -20 V160 L1020 220 H900',
            ];
        @endphp
        @foreach ($pistas as $i => $d)
            <path class="pista" d="{{ $d }}"/>
            <path class="pulso p{{ $i + 1 }}" d="{{ $d }}"/>
        @endforeach
        <path class="pista" d="M-20 300 H90 L130 340 V460 L90 500 H-20"/>
        <path class="pista" d="M1220 330 H1120 L1080 370 V430 L1120 470 H1220"/>
        @foreach ([[470, 180], [720, 190], [470, 520], [780, 630], [300, 630], [900, 220], [130, 400], [1080, 400]] as [$cx, $cy])
            <circle class="pad" cx="{{ $cx }}" cy="{{ $cy }}" r="6"/>
        @endforeach
    </svg>

    <main>
        <div class="escena" aria-hidden="true">
            {{-- Monitor con QR que se arma y línea de escaneo --}}
            <svg class="monitor" viewBox="0 0 260 210">
                <defs>
                    <linearGradient id="bisel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2b4a6d"/><stop offset="1" stop-color="#132a45"/></linearGradient>
                    <linearGradient id="vidrio" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#16314f"/><stop offset="1" stop-color="#0a1828"/></linearGradient>
                    <linearGradient id="linea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7ec3f0" stop-opacity="0"/><stop offset=".85" stop-color="#7ec3f0" stop-opacity=".35"/><stop offset="1" stop-color="#c4e4f8"/></linearGradient>
                    <clipPath id="recorte"><rect x="16" y="14" width="228" height="140" rx="6"/></clipPath>
                </defs>
                <path d="M112 168 L104 196 H156 L148 168 Z" fill="#132a45"/>
                <rect x="84" y="194" width="92" height="9" rx="4.5" fill="#23405f"/>
                <rect x="4" y="2" width="252" height="168" rx="14" fill="url(#bisel)"/>
                <rect x="16" y="14" width="228" height="140" rx="6" fill="url(#vidrio)"/>
                <g clip-path="url(#recorte)">
                    <rect class="pantalla-brillo" x="16" y="14" width="228" height="140" fill="rgba(126,195,240,.05)"/>
                    {{-- QR --}}
                    <g class="qr" transform="translate(32 30) scale(5.2)">
                        @foreach ($modulos as $i => [$x, $y, $ojo])
                            <rect x="{{ $x }}" y="{{ $y }}" width=".86" height=".86" rx=".18" @class(['ojo' => $ojo])
                                style="transform-origin: {{ $x + .43 }}px {{ $y + .43 }}px; animation-delay: {{ number_format((($x + $y) * 0.045), 3, '.', '') }}s"/>
                        @endforeach
                    </g>
                    {{-- Datos del activo que se escriben --}}
                    <g fill="#7ec3f0">
                        <rect x="162" y="36" width="60" height="6" rx="3" opacity=".9"/>
                        <rect x="162" y="52" width="44" height="5" rx="2.5" opacity=".45"/>
                        <rect x="162" y="64" width="54" height="5" rx="2.5" opacity=".45"/>
                        <rect x="162" y="76" width="36" height="5" rx="2.5" opacity=".45"/>
                        <rect x="162" y="98" width="62" height="20" rx="5" fill="#5fd3a2" opacity=".18"/>
                        <rect x="170" y="105" width="34" height="6" rx="3" fill="#5fd3a2"/>
                    </g>
                    <rect class="barrido" x="16" y="6" width="150" height="26" fill="url(#linea)"/>
                </g>
                <circle class="led" cx="130" cy="162" r="2.6" fill="#5fd3a2"/>
            </svg>

            {{-- Llave de mantenimiento --}}
            <svg class="herramienta" viewBox="0 0 48 80">
                <path d="M24 4a14 14 0 0 0-9.6 24.2V70a6 6 0 0 0 12 0V31a14 14 0 0 0 8.2-24.4l-7.4 7.4h-6.4V7.6L28.2 4.4A14 14 0 0 0 24 4Z" fill="#c4e4f8" stroke="#0b1a2c" stroke-width="2.4" stroke-linejoin="round"/>
                <circle cx="20.4" cy="68" r="2.4" fill="#23405f"/>
            </svg>

            {{-- Gabinete / CPU con ventilador --}}
            <svg class="cpu" viewBox="0 0 90 120">
                <rect x="4" y="4" width="82" height="112" rx="10" fill="#132a45" stroke="#2b4a6d" stroke-width="2"/>
                <rect x="16" y="16" width="58" height="8" rx="4" fill="#23405f"/>
                <rect x="16" y="30" width="38" height="5" rx="2.5" fill="#23405f"/>
                <circle cx="45" cy="78" r="24" fill="#0b1a2c" stroke="#2b4a6d" stroke-width="2"/>
                <g class="ventilador" fill="#7ec3f0" opacity=".85">
                    <path d="M45 78 C45 64 53 58 58 62 C60 68 52 74 45 78Z"/>
                    <path d="M45 78 C57 85 58 95 52 97 C46 95 45 86 45 78Z"/>
                    <path d="M45 78 C33 85 25 80 26 74 C31 70 39 74 45 78Z"/>
                    <circle cx="45" cy="78" r="4.5" fill="#c4e4f8"/>
                </g>
                <circle class="led" cx="74" cy="20" r="3" fill="#f2b84b"/>
            </svg>

            {{-- Celular escaneando una etiqueta --}}
            <svg class="celular" viewBox="0 0 70 130">
                <rect x="3" y="3" width="64" height="124" rx="12" fill="#132a45" stroke="#2b4a6d" stroke-width="2"/>
                <rect x="9" y="14" width="52" height="100" rx="5" fill="#0a1828"/>
                <rect x="27" y="7" width="16" height="3" rx="1.5" fill="#23405f"/>
                <path class="haz" d="M14 26 H56 L50 84 H20 Z" fill="#7ec3f0" opacity=".3"/>
                <rect x="20" y="40" width="30" height="30" rx="4" fill="none" stroke="#7ec3f0" stroke-width="2" stroke-dasharray="7 9"/>
                <path class="check" d="M25 55 l7 7 l13 -15" fill="none" stroke="#5fd3a2" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="18" y="94" width="34" height="8" rx="4" fill="#5fd3a2" opacity=".25"/>
            </svg>
        </div>

        <span class="marca">
            <svg viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#132a45" stroke="#2b4a6d" stroke-width="2"/><path fill="#7ec3f0" d="M32 12 46.9 20 32 28 17.1 20 32 12Z M13.2 24.7 30.8 34.7 30.8 55.3 13.2 45.3 13.2 24.7Z M50.8 24.7 50.8 45.3 33.2 55.3 33.2 34.7 50.8 24.7Z"/></svg>
            Inventario MR. LANA
        </span>
        <h1>Le estamos dando mantenimiento al sistema</h1>
        <p>Estamos instalando una actualización. Tus activos, etiquetas y rondas quedan tal como los dejaste; vuelve en unos minutos.</p>

        <div class="estado" role="status">
            <span class="punto" aria-hidden="true"></span>
            <span class="pasos">
                <span>Actualizando el sistema</span>
                <span aria-hidden="true">Revisando el inventario</span>
                <span aria-hidden="true">Preparando las etiquetas QR</span>
                <span aria-hidden="true">Casi listo</span>
                <span aria-hidden="true">Actualizando el sistema</span>
            </span>
        </div>
        <div class="barra" aria-hidden="true"><span></span></div>

        <a class="boton" href="{{ url()->current() }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 4v5h-5"/></svg>
            Volver a intentar
        </a>
        <p class="nota">Esta página se recarga sola cada minuto.</p>
    </main>
</body>
</html>
