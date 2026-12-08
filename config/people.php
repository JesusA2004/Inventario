<?php

/*
| Integración con Mr. Lana People (docs/INTEGRACION_PEOPLE.md).
|
| People es la fuente oficial de empresas, sucursales y colaboradores.
| Inventario lee por API (/api/integracion/v1) y publica las asignaciones
| de activos para que People genere las responsivas.
*/

return [
    'activa' => (bool) env('PEOPLE_INTEGRACION_ACTIVA', false),

    // Base de la API de integración, sin diagonal final.
    'api_url' => rtrim((string) env('PEOPLE_API_URL', ''), '/'),

    // Token «ppl_int_…» emitido en People con:
    // php artisan integraciones:clientes emitir inventario --perfil=inventario …
    'api_token' => env('PEOPLE_API_TOKEN'),

    // Secreto compartido para validar los webhooks que People envía.
    'webhook_secret' => env('PEOPLE_WEBHOOK_SECRET'),
    'webhook_tolerancia_segundos' => (int) env('PEOPLE_WEBHOOK_TOLERANCIA', 300),

    'timeout' => (int) env('PEOPLE_API_TIMEOUT', 20),
    'por_pagina' => (int) env('PEOPLE_API_POR_PAGINA', 500),

    // Lote máximo de eventos por envío (People acepta hasta 500).
    'eventos_por_lote' => (int) env('PEOPLE_EVENTOS_POR_LOTE', 100),
    'max_intentos' => (int) env('PEOPLE_EVENTOS_MAX_INTENTOS', 12),

    // Crear en Inventario las empresas y sucursales de People que no
    // tengan pareja. Si es false, sólo se vinculan las existentes.
    'crear_catalogos' => (bool) env('PEOPLE_CREAR_CATALOGOS', true),

    // Estatus de activo al regresar a stock por baja del colaborador.
    'estatus_al_devolver' => env('PEOPLE_ESTATUS_AL_DEVOLVER', 'almacenado'),
];
