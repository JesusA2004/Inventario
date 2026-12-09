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

## Sistema "Operativo" (vigente — sustituye al pastel por módulo)

La interfaz es **neutra y sobria**: blanco, gris frío y **un solo azul**. Referencias de tono: Linear (precisión), Shelf (activos), Apple (móvil), Raycast (rapidez). Lo anterior sobre "color por módulo" ya no aplica.

### Color
- Superficies: `bg-background` (gris frío), `bg-card` (blanco), `bg-muted`/`bg-accent` (hover y rellenos).
- Texto: `text-foreground`, `text-muted-foreground`, `text-ink-3` (terciario).
- Azul (`primary`, `bg-primary-soft`): sólo acción principal, selección, foco y enlaces. Nunca decorativo.
- Estados: `success` (verde), `warning` (ámbar), `destructive` (rojo), `primary` (info). Se muestran con **punto de color + etiqueta neutra** (`StatusBadge`), no con filas ni tarjetas teñidas.
- Los tokens `p-*` siguen existiendo por compatibilidad, pero `p-slate` es neutro y es el tono por omisión. No uses `bg-p-lilac/peach/aqua/rose/lemon/mint` como decoración; sólo para un estado real.
- Prohibido: degradados decorativos, manchas difuminadas, glassmorphism, neón, emojis como íconos.

### Forma
- Radios: controles `rounded-md` (8px), tarjetas y paneles `rounded-lg`/`rounded-xl` (10–14px). Nada de `rounded-2xl`/`3xl` salvo hojas inferiores y el botón central de escanear.
- Bordes de 1px `border-border`. Sombras: `shadow-[var(--shadow-soft)]` en reposo, `--shadow-lift` al pasar el cursor, `--shadow-overlay` en menús, diálogos y hojas.
- Densidad: filas de 44–56px, texto base 14px (13px en metadatos), títulos de página 20–22px semibold. Cifras con `tabular-nums`.
- Íconos lucide con `stroke-width="1.75"`, 16–18px, color `text-ink-3` o `text-muted-foreground`; sin cuadro de color detrás salvo `IconTile` neutro.
- Fotos de equipos: miniaturas de 40–56px con `rounded-md` y `object-cover`; sin foto, ícono de la categoría en un cuadro `bg-muted`.

### Movimiento
- Tokens: `--dur-micro` 140ms, `--dur-control` 180ms, `--dur-panel` 260ms, `--dur-nav` 220ms; curvas `--ease-out` y `--ease-spring` (hojas y paneles).
- Sólo `transform` y `opacity`. Hover dentro de `@media (hover: hover)` (o variantes `hover:` de Tailwind, que ya lo respetan). Nada de rotaciones, rebotes ni animaciones en bucle. `prefers-reduced-motion` ya se respeta globalmente.
- Listas que cambian: `<TransitionGroup>`; paneles y hojas: `<Transition>` con las duraciones de arriba.

### Móvil primero
- Se diseña para 360–430px y luego se amplía. Objetivos táctiles ≥ 44px. Sin tablas en móvil: listas enriquecidas.
- Filtros y acciones en hoja inferior (`Sheet side="bottom"`, con asa y `pb-safe`). Barras fijas respetan `env(safe-area-inset-bottom)`.
- Barra inferior: Inicio · Inventario · Escanear (central, destacada) · Movimientos · Más.

### Escritorio
- Espacio de trabajo: barra lateral compacta, encabezado contextual, lista + panel lateral de detalle. No se navega a otra página para consultar.
