<?php

/*
| Generación de PDF (reportes, etiquetas, expedientes).
|
| Motor principal: Browsershot (Chromium headless vía Puppeteer), que respeta
| CSS moderno y medidas en mm exactas. Si Chromium no está disponible, se usa
| dompdf como respaldo para no dejar al usuario sin documento.
*/

return [
    // browsershot | dompdf
    'engine' => env('PDF_ENGINE', 'browsershot'),

    // Ruta al ejecutable de Chrome/Chromium/Edge. Vacío = el que instale Puppeteer.
    // Windows (WAMP): C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe
    // Linux (VPS):    /usr/bin/chromium-browser
    'chrome_path' => env('BROWSERSHOT_CHROME_PATH'),

    'node_binary' => env('BROWSERSHOT_NODE_BINARY'),
    'npm_binary' => env('BROWSERSHOT_NPM_BINARY'),
    'node_modules_path' => env('BROWSERSHOT_NODE_MODULES', base_path('node_modules')),

    // Necesario al correr como root o dentro de contenedores.
    'no_sandbox' => (bool) env('BROWSERSHOT_NO_SANDBOX', true),

    'timeout' => (int) env('BROWSERSHOT_TIMEOUT', 90),

    // Si Browsershot falla, intentar con dompdf en lugar de lanzar error.
    'fallback_to_dompdf' => (bool) env('PDF_FALLBACK_DOMPDF', true),
];
