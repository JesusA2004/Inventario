# Inventario MR. LANA — guía de diseño

Referencia única del rediseño (diciembre 2026). Todo componente nuevo o
rediseñado la sigue. El login (`pages/auth/Login.vue`) es el ejemplo vivo.

## Idea

**Menos botones, menos texto, más visual.** La persona usuaria es el equipo de
sistemas: en escritorio administra; en el celular (PWA) escanea QR, toma fotos
y hace rondas. Cada pantalla tiene **una acción principal** visible; lo demás
va en un menú "⋯" o aparece al seleccionar.

## Reglas

1. **Una acción principal por pantalla**, botón azul. Las secundarias son
   botones fantasma o van en el menú "⋯". Máximo 2 botones visibles juntos.
2. **Ver antes que leer**: foto del activo, estado con color, iconos lucide,
   números grandes. Sin párrafos de ayuda en pantalla; si hace falta, un
   tooltip o una línea corta en gris.
3. **Textos cortos en español MX**, verbos simples ("Tomar fotos", "Asignar",
   "Guardar"). Nada de jerga técnica, IDs internos ni "Status/Online".
4. **Tablas solo en escritorio**; en celular se convierten en tarjetas con foto
   a la izquierda, nombre, código y estado.
5. **Celular primero en lo de campo**: objetivos táctiles ≥ 44 px, barra
   inferior de navegación, acciones al alcance del pulgar, cámara directa
   (`capture="environment"`).
6. **Sin ruido de IA**: nada de gradientes morados, puntos de estado
   parpadeando, etiquetas en MAYÚSCULAS con tracking, emojis, ni tarjetas
   idénticas con la misma sombra en todo.
7. Claro por defecto, oscuro bien resuelto, `prefers-reduced-motion`
   respetado, foco visible, contraste AA.

## Tokens (claro / oscuro)

| Rol | Claro | Oscuro |
|---|---|---|
| Fondo de página | `#F3F7FD` | `#0B1428` |
| Superficie (tarjetas, paneles) | `#FFFFFF` | `#13203B` |
| Línea / borde | `#DFE6F0` | `#22324F` |
| Texto | `#0F1B33` | `#ECF2FF` |
| Texto secundario | `#46536A` | `#B3C2DE` |
| Texto terciario | `#7A879C` | `#8A9BBB` |
| Acento (acción principal) | `#2563EB` | `#5B8EFF` (botón `#2F6DF2`) |
| Marino de marca | `#132A45` | `#132A45` |
| Cielo de marca | `#7EC3F0` | `#7EC3F0` |

Estados del activo (fondo suave + texto): activo/asignado azul, almacenado
gris azulado, en revisión ámbar `#C98306`, dañado coral `#DB3F67`, baja gris.

- Tipografía: Instrument Sans (la de la app). Titulares 600, tracking
  negativo (-0.03em). Cuerpo 15–16 px. Números en `tabular-nums`.
- Radios: campos y botones 12–14 px, tarjetas 16–20 px, chips 999 px.
- Sombra solo en elementos que flotan (menús, hojas, barra inferior).
  Tarjetas: borde de 1 px, sin sombra.
- Movimiento: entradas cortas (200–300 ms, `cubic-bezier(.16,1,.3,1)`),
  sólo para mostrar qué cambió.

## Navegación

- Escritorio: barra lateral corta.
  - **Inicio**
  - **Activos**: Activos, Piezas, Mantenimiento
  - **Control**: Escanear, Rondas, Etiquetas, Auditorías, Movimientos, Reportes
  - **Organización** (solo consulta, viene de People)
  - **Catálogos**: Tipos de activo, Marcas
  - **Administración**
- Celular: barra inferior fija con 4 destinos + "Más":
  Inicio · Escanear · Activos · Rondas · Más.
- Fuera del menú: Responsivas (se hacen en People), Préstamos y Consumibles.
  Sus datos se conservan.

## Color por módulo (pastel)

Cada módulo tiene un tono pastel (`resources/js/lib/tones.ts`, tokens `--p-*` en `app.css`). El mismo tono se ve en el menú, en el ícono del encabezado (`PageHeader` lo toma solo del menú con `usePageMeta`) y en sus tarjetas, para ubicarse sin leer.

| Tono | Módulos |
|---|---|
| sky | Inicio, Activos, Usuarios |
| lilac | Piezas, Movimientos, Tipos de activo, Roles |
| peach | Mantenimiento, Organización |
| mint | Escanear, Reportes |
| lemon | Rondas |
| rose | Etiquetas, Marcas |
| aqua | Auditorías, People |
| slate | Configuración |

Piezas del kit: `IconTile`, `StatCard` (`interactive` sólo si lleva a otra pantalla), `EmptyState` ilustrado, `StatusBadge` pastel, `PersonAvatar`. Clases: `.lift` (tarjeta que se levanta al pasar el cursor), `.tile-pop`, `.float-y`. Las páginas ocupan todo el ancho; sólo diálogos y párrafos llevan ancho máximo.
