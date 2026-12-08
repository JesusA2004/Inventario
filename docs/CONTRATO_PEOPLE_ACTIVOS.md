# Contrato Inventario ⇄ People (`people-activos/1`)

Fuente de verdad:

| Dato | Sistema dueño |
|---|---|
| Colaboradores, puestos, departamentos, empresas, sucursales, altas y bajas | **People** |
| Responsivas (documento, firma, PDF) | **People** |
| Activos, consumibles, existencias, asignaciones, movimientos, QR, mantenimiento, rondas | **Inventario** |

No se conectan bases de datos. Todo va por HTTP autenticado.

## 1. Inventario lee de People (ya existe en People: `people-integracion/1`)

Token de cliente de integración `inventario` con habilidades `catalogos:leer`, `colaboradores:leer`, `movimientos:leer` y **`activos:escribir`** (nueva).

| Uso | Endpoint |
|---|---|
| Empresas | `GET /empresas` |
| Sucursales (con `empresa_id`, `clave`) | `GET /sucursales` |
| Colaboradores (incremental) | `GET /colaboradores?estatus=todos&actualizado_desde=…&cursor=…` |
| Un colaborador (tras un webhook) | `GET /colaboradores/{id}` |
| Bajas de un periodo (conciliación) | `GET /movimientos/bajas?desde=&hasta=` |

Un colaborador con `activo=false` se considera **baja**: Inventario devuelve sus activos al stock de la empresa (sin responsable) y deja la devolución pendiente de recepción física.

## 2. Inventario escribe en People (NUEVO en People)

### `POST /api/integracion/v1/activos/eventos`

Habilidad `activos:escribir`. Lote de hasta 500 eventos. **Idempotente** por `(origen, id_evento)`; `origen` es siempre la `clave` del cliente autenticado.

```json
{
  "eventos": [
    {
      "id_evento": "01JF3W7M6Q9C2A1B0XYZ123456",
      "tipo": "asignacion",
      "ocurrido_en": "2026-12-08T10:15:00-06:00",
      "colaborador_id": 123,
      "colaborador_anterior_id": null,
      "activo": {
        "id": "01JEXAMPLEULID000000000000",
        "codigo": "CML-EC-007",
        "nombre": "Laptop Dell Latitude 5450",
        "tipo": "Equipo de cómputo",
        "perfil": "computer",
        "marca": "Dell",
        "modelo": "Latitude 5450",
        "numero_serie": "DELL-984561",
        "estado_fisico": "activo",
        "caracteristicas": "Intel Core i7, 16 GB RAM, SSD 512 GB",
        "accesorios": "Cargador",
        "valor_adquisicion": 24500.00,
        "empresa": { "people_id": 1, "nombre": "Corporativo Mr. Lana" },
        "sucursal": { "people_id": 3, "clave": "COR01", "nombre": "Corporativo" },
        "url": "https://inventario.mr-lana.com/a/01JEXAMPLEULID000000000000"
      },
      "observaciones": "Entrega inicial"
    }
  ]
}
```

`tipo`:

| tipo | Significado | `colaborador_id` |
|---|---|---|
| `asignacion` | El activo queda a cargo del colaborador | nuevo responsable |
| `transferencia` | Cambia de un colaborador a otro | nuevo responsable (`colaborador_anterior_id` = anterior) |
| `devolucion` | El colaborador lo entrega; vuelve al stock | el que devuelve |
| `actualizacion` | Cambian datos del activo, sigue con el mismo responsable | responsable actual |
| `baja` | El activo se da de baja definitiva | último responsable (o `null`) |

Reglas del lado de People:

- Ordenar por `ocurrido_en`: un evento más viejo que el último aplicado a ese activo se guarda como `obsoleto` y no cambia el estado.
- Un mismo `id_evento` con el mismo contenido → `sin_cambios`.
- Colaborador inexistente o de empresa no permitida → `sin_colaborador` (no falla el lote).
- Cada evento se valida por separado; uno inválido → `rechazado` con `errores`.

Respuesta `200`:

```json
{
  "contrato": "people-activos/1",
  "generado_en": "…",
  "data": {
    "resumen": { "aplicados": 1, "sin_cambios": 0, "obsoletos": 0, "sin_colaborador": 0, "rechazados": 0 },
    "resultados": [ { "id_evento": "…", "resultado": "aplicado" } ]
  }
}
```

Inventario reintenta (cola con backoff) todo lo que no sea `aplicado`, `sin_cambios` u `obsoleto`; `sin_colaborador` y `rechazado` quedan visibles en el monitor de integración para revisión.

### `GET /api/integracion/v1/activos/estado`

Ping autenticado (habilidad `activos:escribir`). Responde `{contrato, generado_en, data:{ok:true, cliente}}`.

### Qué hace People con los eventos

1. Guarda el estado vigente por activo (`activos_inventario`) y la bitácora (`eventos_activos_inventario`).
2. Muestra en el expediente del colaborador (pestaña Responsivas) los **equipos asignados desde Inventario**, con botón para **generar la responsiva** precargada con los datos del activo.
3. Al registrar la devolución de activos de una baja, incluye los activos de Inventario como renglones.
4. Las responsivas ya firmadas son documentos inmutables: un evento posterior nunca las modifica.

## 3. People avisa a Inventario (NUEVO en People, opcional pero recomendado)

Cuando se aplica una baja, se reactiva un colaborador o cambia su sucursal, People envía (cola con 3 reintentos, después del commit, sin deshacer nunca la acción principal):

```
POST {INVENTARIO_WEBHOOK_URL}            (p. ej. https://inventario.mr-lana.com/api/integraciones/people/webhook)
Content-Type: application/json
X-People-Evento: colaborador.baja
X-People-Timestamp: 1765210000
X-People-Firma: sha256=<hex HMAC-SHA256 de "{timestamp}.{cuerpo}" con INVENTARIO_WEBHOOK_SECRET>

{ "evento": "colaborador.baja", "id_evento": "<uuid>", "colaborador_id": 123, "ocurrido_en": "…" }
```

Eventos: `colaborador.baja`, `colaborador.reactivado`, `colaborador.actualizado`.

Inventario rechaza firmas inválidas o con más de 5 minutos de diferencia (401), responde `202` y consulta `GET /colaboradores/{id}` para obtener el estado real: **el webhook es sólo un aviso, nunca la fuente de los datos**. Si el webhook no está configurado, la sincronización programada (cada 15 min) detecta la baja igualmente.
