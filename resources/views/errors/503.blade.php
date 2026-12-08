{{--
    Pantalla de mantenimiento (503). Se muestra con `php artisan down` en la web
    y en la PWA instalada. Es autocontenida: sin Vite, sin fuentes externas ni
    JavaScript, para que funcione aunque el build esté a medio desplegar.
    Recomendado: `php artisan down --render="errors::503" --retry=60`
    (pre-renderiza esta vista y no toca la base de datos mientras dure).
--}}
@php
    // Etiqueta QR decorativa (21×21) que se vuelve a acomodar bloque por bloque,
    // igual que los bloques de la pantalla de inicio de sesión.
    $n = 21;
    $ojo = function (int $x, int $y): ?bool {
        foreach ([[0, 0], [14, 0], [0, 14]] as [$ox, $oy]) {
            $dx = $x - $ox;
            $dy = $y - $oy;
            if ($dx >= 0 && $dx < 7 && $dy >= 0 && $dy < 7) {
                return $dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4);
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
            $o = $ojo($x, $y);
            if ($o ?? (crc32("mrlana-{$x}-{$y}") % 100) < 46) {
                $modulos[] = [$x, $y, $o !== null];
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
    <meta name="theme-color" content="#f5f8fd" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0b1428" media="(prefers-color-scheme: dark)">
    <meta http-equiv="refresh" content="60">
    <title>En mantenimiento · Inventario MR. LANA</title>
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
    <style>
        :root {
            --fondo: #f3f7fd;
            --papel: #ffffff;
            --tinta: #0f1b33;
            --tinta-suave: #5b6880;
            --linea: #dfe6f0;
            --bloque: #132a45;
            --ojo: #1d4f9c;
            --boton: #132a45;
            --boton-texto: #ffffff;
            --suave: cubic-bezier(.16, 1, .3, 1);
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --fondo: #0b1428;
                --papel: #13203b;
                --tinta: #ecf2ff;
                --tinta-suave: #9fb0cc;
                --linea: #22324f;
                --bloque: #e8f1f9;
                --ojo: #7ec3f0;
                --boton: #2f6df2;
            }
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            font-family: "Segoe UI Variable Text", "Segoe UI", system-ui, -apple-system, Roboto, "Helvetica Neue", Arial, sans-serif;
            color: var(--tinta);
            background: var(--fondo);
            display: grid;
            place-items: center;
            padding: max(28px, env(safe-area-inset-top)) 24px max(28px, env(safe-area-inset-bottom));
        }

        main {
            width: 100%;
            max-width: 56rem;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: clamp(2rem, 6vw, 5rem);
        }

        .marca { display: inline-flex; align-items: center; gap: .6rem; font-size: .95rem; color: var(--tinta-suave); }
        .marca svg { width: 30px; height: 30px; }
        h1 {
            margin: 1.6rem 0 0;
            font-size: clamp(2rem, 1.2rem + 3vw, 3.2rem);
            line-height: 1.04;
            letter-spacing: -.035em;
            font-weight: 650;
            text-wrap: balance;
        }
        p { margin: 1rem 0 0; max-width: 30rem; font-size: 1.08rem; line-height: 1.6; color: var(--tinta-suave); text-wrap: pretty; }

        .acciones { margin-top: 2rem; display: flex; flex-wrap: wrap; align-items: center; gap: 1rem 1.4rem; }
        .boton {
            display: inline-flex; align-items: center; gap: .6rem;
            height: 48px; padding: 0 1.5rem;
            border-radius: 999px;
            background: var(--boton); color: var(--boton-texto);
            font: inherit; font-weight: 600; text-decoration: none;
            transition: transform .15s ease, opacity .15s ease;
        }
        .boton svg { width: 17px; height: 17px; }
        .boton:hover { opacity: .9; }
        .boton:active { transform: scale(.98); }
        .boton:focus-visible { outline: 3px solid var(--ojo); outline-offset: 3px; }
        .nota { margin: 0; font-size: .9rem; }

        /* Etiqueta impresa con su QR */
        .etiqueta {
            width: clamp(220px, 30vw, 300px);
            background: var(--papel);
            border: 1px solid var(--linea);
            border-radius: 18px;
            padding: 22px 22px 18px;
            box-shadow: 0 1px 0 var(--linea), 0 24px 48px -28px rgba(19, 42, 69, .35);
            transform: rotate(-2.5deg);
        }
        .qr { display: block; width: 100%; height: auto; }
        .qr rect { fill: var(--bloque); animation: acomodar 9s var(--suave) infinite; animation-delay: var(--d); }
        .qr rect.ojo { fill: var(--ojo); }
        @keyframes acomodar {
            0% { opacity: 0; transform: translateY(-1.6px); }
            7%, 82% { opacity: 1; transform: none; }
            92%, 100% { opacity: 0; transform: none; }
        }
        .pie { margin-top: 14px; display: flex; justify-content: space-between; gap: 1rem; font-size: .78rem; color: var(--tinta-suave); }
        .pie b { color: var(--tinta); font-weight: 600; }

        @media (max-width: 720px) {
            main { grid-template-columns: 1fr; }
            .etiqueta { order: -1; width: min(62vw, 240px); justify-self: center; }
            .texto { text-align: center; }
            .marca { justify-content: center; }
            p { margin-inline: auto; }
            .acciones { justify-content: center; }
        }
        @media (prefers-reduced-motion: reduce) {
            .qr rect { animation: none; }
        }
    </style>
</head>
<body>
    <main>
        <div class="texto">
            <span class="marca">
                <svg viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#132a45"/><path fill="#7ec3f0" d="M32 12 46.9 20 32 28 17.1 20 32 12Z M13.2 24.7 30.8 34.7 30.8 55.3 13.2 45.3 13.2 24.7Z M50.8 24.7 50.8 45.3 33.2 55.3 33.2 34.7 50.8 24.7Z"/></svg>
                Inventario MR. LANA
            </span>
            <h1>Estamos haciendo mejoras en el sistema</h1>
            <p>Regresamos en unos minutos. Todo lo que registraste sigue guardado: activos, etiquetas, rondas y responsivas.</p>
            <div class="acciones">
                <a class="boton" href="{{ url()->current() }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 4v5h-5"/></svg>
                    Volver a intentar
                </a>
                <p class="nota">La página se recarga sola cada minuto.</p>
            </div>
        </div>

        <div class="etiqueta" aria-hidden="true">
            <svg class="qr" viewBox="-.5 -.5 22 22">
                @foreach ($modulos as [$x, $y, $esOjo])
                    <rect x="{{ $x }}" y="{{ $y }}" width=".9" height=".9" rx=".2" @class(['ojo' => $esOjo])
                        style="--d: {{ number_format(($y * 0.07) + (($x * 7 + $y * 3) % 11) * 0.02, 2, '.', '') }}s"/>
                @endforeach
            </svg>
            <div class="pie"><b>MR. LANA</b><span>Inventario</span></div>
        </div>
    </main>
</body>
</html>
