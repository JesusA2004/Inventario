# Integración con Mr. Lana People

Contrato técnico (formato de eventos y webhooks): [`CONTRATO_PEOPLE_ACTIVOS.md`](CONTRATO_PEOPLE_ACTIVOS.md).

## Qué hace

| Dirección | Qué viaja | Cuándo |
|---|---|---|
| People → Inventario | Empresas, sucursales, áreas y colaboradores (con número de empleado, puesto, estatus y fecha de baja) | Cada 15 min (cambios) y diario 03:10 (completa); también con «Sincronizar ahora» |
| People → Inventario | Aviso de baja / reactivación de un colaborador (webhook firmado) | Al instante, si está configurado |
| Inventario → People | Asignación, transferencia, devolución, actualización y baja de cada activo | Al instante (cola con reintentos) |

- Los colaboradores de People se guardan como **responsables** de Inventario vinculados por `people_colaborador_id`. No se duplican: si ya existía un responsable capturado a mano con el mismo nombre (y uno solo), se vincula.
- Empresas y sucursales se vinculan por su ID de People (`companies.people_empresa_id`, `branches.people_sucursal_id`), primero buscando pareja por clave o nombre. Si no hay pareja se crean (`PEOPLE_CREAR_CATALOGOS=true`). Así cada activo indica de qué empresa y sucursal de People proviene.
- Nombre, empresa, sucursal, área, puesto y estatus de un colaborador de People **no se editan en Inventario**; sólo teléfono y correo.
- Las responsivas las genera People con los datos del activo que Inventario le envió.

## Baja de un colaborador

Cuando People reporta a un colaborador con `activo=false` (por sincronización o webhook):

1. El responsable se desactiva en Inventario (nunca se borra).
2. Cada activo a su cargo regresa al **stock de la empresa sin responsable**, con estatus `almacenado` (configurable con `PEOPLE_ESTATUS_AL_DEVOLVER`) y un movimiento «Devolución» en su historial.
3. Se abre una **devolución por baja** (`DVB-000001`) pendiente de recepción física en *Administración → Integración People → Devoluciones por baja*. Ahí se marca qué equipo llegó y en qué condición; lo que no llegue queda «con faltantes».
4. People recibe un evento `devolucion` por cada activo, de modo que el expediente del colaborador también lo refleja.
5. Si tenía préstamos abiertos, se listan en la devolución para cerrarlos en *Préstamos*.

El proceso es idempotente: sincronizaciones o avisos repetidos no duplican devoluciones.

## Instalación

### 1. People (desplegar primero)

La rama `integracion-inventario` del repositorio de People agrega la habilidad `activos:escribir`, el endpoint `POST /api/integracion/v1/activos/eventos`, la vista de equipos asignados en el expediente y el webhook de bajas. Ver `docs/integraciones/INVENTARIO.md` en People.

```bash
php artisan migrate --force
php artisan integraciones:clientes emitir inventario --nombre="Inventario MR LANA" --perfil=inventario --todas-las-empresas
php artisan config:cache
```

Copia el token que se imprime (sólo se muestra una vez).

En el `.env` de People, para los avisos de baja:

```
INVENTARIO_WEBHOOK_ACTIVO=true
INVENTARIO_WEBHOOK_URL=https://inventario.mr-lana.com/api/integraciones/people/webhook
INVENTARIO_WEBHOOK_SECRET=<cadena aleatoria larga, la misma en ambos sistemas>
```

### 2. Inventario

```
PEOPLE_INTEGRACION_ACTIVA=true
PEOPLE_API_URL=https://people.mr-lana.com/api/integracion/v1
PEOPLE_API_TOKEN=ppl_int_...
PEOPLE_WEBHOOK_SECRET=<el mismo secreto>
```

En local (WAMP) la URL de People es la de tu virtual host, p. ej. `http://capacitaciones.test/api/integracion/v1`.

```bash
php artisan migrate --force
php artisan config:cache
php artisan people:probar              # verifica URL, token y habilidades
php artisan people:sincronizar --completa
```

### 3. Procesos en segundo plano (obligatorios en producción)

```bash
# cron, cada minuto
* * * * * cd /ruta/inventario && php artisan schedule:run >> /dev/null 2>&1
# worker de colas (supervisor/systemd)
php artisan queue:work --tries=3 --max-time=3600
```

Sin scheduler no hay sincronización periódica; sin worker, los eventos se quedan en cola (el scheduler también los envía cada minuto con `people:enviar-eventos`).

## Comandos

| Comando | Para qué |
|---|---|
| `people:probar` | Diagnóstico de conexión, token y habilidades |
| `people:sincronizar [--completa]` | Trae empresas, sucursales y colaboradores |
| `people:enviar-eventos` | Envía la bandeja de salida |

## Monitor

*Administración → Integración People* (permiso `ver-integraciones`; acciones con `gestionar-integraciones`):

- Estado de la conexión y conteos de vínculos.
- Devoluciones por baja con registro de recepción física.
- Eventos enviados: en cola, por revisar (colaborador no encontrado / rechazado), reintentar o descartar.
- Historial de sincronizaciones con resumen y avisos.
- Pasos de configuración con la URL exacta del webhook.

## Seguridad

- El token de People vive sólo en el `.env` del servidor; nunca llega al navegador.
- Los webhooks se validan con HMAC-SHA256 sobre `"{timestamp}.{cuerpo}"` y se rechazan con más de 5 minutos de diferencia. El cuerpo nunca se usa como fuente de datos: Inventario vuelve a consultar a People.
- Inventario no se conecta a la base de datos de People ni viceversa.
- Todos los cambios quedan en el historial del activo, la bitácora de eventos y la bitácora de sincronizaciones.
