@php
    /** @var \App\Models\Ronda $ronda */
    $fecha = fn ($valor, $formato = 'd/m/Y H:i') => $valor ? \Illuminate\Support\Carbon::parse($valor)->timezone(config('app.timezone'))->format($formato) : '—';
    $total = max(1, $ronda->total_esperados);
    $pct = $ronda->porcentaje();
    $estadoColor = [
        'programada' => ['#f1f5f9', '#334155'],
        'en_curso' => ['#e0f2fe', '#075985'],
        'completada' => ['#dcfce7', '#166534'],
        'vencida' => ['#fef3c7', '#92400e'],
        'cancelada' => ['#f1f5f9', '#475569'],
    ][$ronda->estado->value] ?? ['#f1f5f9', '#334155'];
    $resultadoColor = fn (string $valor) => match ($valor) {
        'verificado' => '#166534',
        'fuera_de_ruta' => '#075985',
        'duplicado', 'ronda_cerrada' => '#64748b',
        'marcado_incidencia' => '#92400e',
        default => '#b91c1c',
    };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de ronda {{ $ronda->folio }}</title>
    <style>
        * { box-sizing: border-box; }
        @page { margin: 12mm 12mm 14mm 12mm; }
        body { font-family: "Instrument Sans", "Segoe UI", "Helvetica Neue", Arial, "DejaVu Sans", sans-serif; color: #0f172a; font-size: 9.5px; line-height: 1.4; margin: 0; }
        .mono { font-family: "JetBrains Mono", Consolas, "DejaVu Sans Mono", monospace; }
        .muted { color: #64748b; }
        table { width: 100%; border-collapse: collapse; }

        .header { border-bottom: 1.5pt solid #1a3f7a; padding-bottom: 4mm; margin-bottom: 4mm; }
        .header td { vertical-align: bottom; }
        .eyebrow { font-size: 8px; letter-spacing: .6px; text-transform: uppercase; color: #64748b; font-weight: 600; }
        .title { font-size: 17px; font-weight: 700; color: #0f2a4a; margin: 1mm 0 0; }
        .subtitle { font-size: 10px; color: #334155; margin-top: .5mm; }
        .folio { font-size: 15px; font-weight: 700; color: #1a3f7a; text-align: right; }
        .badge { display: inline-block; padding: .8mm 2.4mm; border-radius: 2mm; font-size: 8px; font-weight: 600; }

        .meta td { padding: 1.4mm 2mm 1.4mm 0; vertical-align: top; width: 25%; }
        .meta .k { font-size: 7.5px; text-transform: uppercase; letter-spacing: .4px; color: #64748b; }
        .meta .v { font-size: 9.5px; color: #0f172a; font-weight: 600; margin-top: .4mm; }

        .kpis { margin: 4mm 0 2mm; border: .6pt solid #dbe3ee; border-radius: 2mm; }
        .kpis td { width: 20%; padding: 3mm 3mm; border-right: .6pt solid #dbe3ee; vertical-align: top; }
        .kpis td:last-child { border-right: 0; }
        .kpi-v { font-size: 17px; font-weight: 700; color: #0f2a4a; }
        .kpi-k { font-size: 7.5px; text-transform: uppercase; letter-spacing: .4px; color: #64748b; margin-top: .6mm; }
        .bar { height: 2.2mm; background: #e2e8f0; border-radius: 1mm; overflow: hidden; margin: 2mm 0 5mm; }
        .bar span { display: block; height: 2.2mm; background: #1a3f7a; }

        h2 { font-size: 11px; color: #0f2a4a; margin: 5mm 0 1.6mm; font-weight: 700; page-break-after: avoid; break-after: avoid; }
        .data thead { display: table-header-group; }
        h2 .count { color: #64748b; font-weight: 500; }
        .data thead th { text-align: left; font-size: 7.5px; text-transform: uppercase; letter-spacing: .4px; color: #475569; font-weight: 600; padding: 1.6mm 2mm; border-bottom: .8pt solid #94a3b8; background: #f8fafc; }
        .data tbody td { padding: 1.5mm 2mm; border-bottom: .5pt solid #e2e8f0; vertical-align: top; }
        .data tr { page-break-inside: avoid; }
        .nowrap { white-space: nowrap; }
        .empty { padding: 2.5mm 2mm; color: #64748b; border: .5pt dashed #cbd5e1; border-radius: 1.5mm; }
        .note { margin-top: 3mm; padding: 2.5mm 3mm; background: #f8fafc; border-left: 2pt solid #1a3f7a; color: #334155; }
        .signatures { margin-top: 12mm; page-break-inside: avoid; }
        .signatures td { width: 50%; padding: 0 6mm; text-align: center; vertical-align: bottom; }
        .sigline { border-top: .6pt solid #334155; padding-top: 1.5mm; font-size: 8.5px; color: #334155; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="eyebrow">{{ $ronda->company?->name }} · Reporte de ronda de escaneo</div>
                <div class="title">{{ $ronda->nombre }}</div>
                <div class="subtitle">{{ $ronda->branch?->name }}@if($ronda->department) · {{ $ronda->department->name }}@endif</div>
            </td>
            <td style="width: 45mm; text-align: right;">
                <div class="folio mono">{{ $ronda->folio }}</div>
                <span class="badge" style="background: {{ $estadoColor[0] }}; color: {{ $estadoColor[1] }};">{{ $ronda->estado->label() }}</span>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td><div class="k">Responsable</div><div class="v">{{ $ronda->responsable?->name ?? '—' }}</div></td>
            <td><div class="k">Programada</div><div class="v">{{ $ronda->programada_para->format('d/m/Y') }}@if($ronda->hora_inicio_programada) {{ substr($ronda->hora_inicio_programada, 0, 5) }}@endif</div></td>
            <td><div class="k">Fecha límite</div><div class="v">{{ $ronda->fecha_limite?->format('d/m/Y') ?? 'Mismo día' }}</div></td>
            <td><div class="k">Recurrencia</div><div class="v">{{ $ronda->recurrencia->label() }}</div></td>
        </tr>
        <tr>
            <td><div class="k">Inicio</div><div class="v">{{ $fecha($ronda->iniciada_en) }}</div></td>
            <td><div class="k">{{ $ronda->cancelada_en ? 'Cancelación' : 'Cierre' }}</div><div class="v">{{ $fecha($ronda->completada_en ?? $ronda->cancelada_en) }}</div></td>
            <td><div class="k">Duración</div><div class="v">{{ $duracion }}</div></td>
            <td><div class="k">Creada por</div><div class="v">{{ $ronda->creador?->name ?? 'Serie automática' }}</div></td>
        </tr>
    </table>

    <table class="kpis">
        <tr>
            <td><div class="kpi-v">{{ $ronda->total_esperados }}</div><div class="kpi-k">Esperados</div></td>
            <td><div class="kpi-v" style="color:#166534">{{ $ronda->total_escaneados }}</div><div class="kpi-k">Localizados · {{ $pct }}%</div></td>
            <td><div class="kpi-v" style="color:#b91c1c">{{ $ronda->total_no_localizados }}</div><div class="kpi-k">No localizados</div></td>
            <td><div class="kpi-v" style="color:#075985">{{ $ronda->total_fuera_de_ruta }}</div><div class="kpi-k">Fuera de ruta</div></td>
            <td><div class="kpi-v" style="color:#92400e">{{ $incidencias->count() }}</div><div class="kpi-k">Incidencias</div></td>
        </tr>
    </table>
    <div class="bar"><span style="width: {{ min(100, $pct) }}%"></span></div>

    @if($ronda->motivo_cancelacion)
        <div class="note"><strong>Motivo de cancelación:</strong> {{ $ronda->motivo_cancelacion }}</div>
    @endif
    @if($ronda->notas)
        <div class="note"><strong>Notas:</strong> {{ $ronda->notas }}</div>
    @endif

    @php
        $secciones = [
            ['titulo' => 'No localizados', 'filas' => $noLocalizados, 'vacio' => 'Todos los activos esperados fueron localizados.'],
            ['titulo' => 'Incidencias', 'filas' => $incidencias, 'vacio' => 'Sin incidencias registradas.'],
            ['titulo' => 'Fuera de ruta', 'filas' => $fueraDeRuta, 'vacio' => 'No se encontraron activos fuera del alcance.'],
            ['titulo' => 'Pendientes', 'filas' => $pendientes, 'vacio' => null],
            ['titulo' => 'Verificados', 'filas' => $verificados, 'vacio' => 'Ningún activo verificado.'],
        ];
    @endphp

    @foreach($secciones as $seccion)
        @continue($seccion['vacio'] === null && $seccion['filas']->isEmpty())
        <h2>{{ $seccion['titulo'] }} <span class="count">· {{ $seccion['filas']->count() }}</span></h2>
        @if($seccion['filas']->isEmpty())
            <div class="empty">{{ $seccion['vacio'] }}</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 22mm">Código</th>
                        <th>Activo</th>
                        <th style="width: 30mm">Área</th>
                        <th style="width: 18mm">Condición</th>
                        <th style="width: 30mm">Registrado por</th>
                        <th style="width: 27mm">Fecha y hora</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($seccion['filas'] as $fila)
                        <tr>
                            <td class="mono">{{ $fila->asset?->internal_code }}</td>
                            <td>
                                {{ $fila->asset?->name }}
                                @if($fila->comentario)<div class="muted">{{ $fila->comentario }}</div>@endif
                                @if(! $fila->esperado && $fila->asset?->branch)<div class="muted">Asignado a {{ $fila->asset->branch->name }}</div>@endif
                            </td>
                            <td>{{ $fila->asset?->department?->name ?? 'Sin área' }}</td>
                            <td>{{ $fila->condicion?->label() ?? '—' }}</td>
                            <td>{{ $fila->escaneadoPor?->name ?? '—' }}</td>
                            <td class="mono nowrap">{{ $fecha($fila->escaneado_en, 'd/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach

    <h2>Bitácora de lecturas <span class="count">· {{ $escaneos->count() }}</span></h2>
    @if($escaneos->isEmpty())
        <div class="empty">La ronda no tiene lecturas registradas.</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 31mm">Fecha y hora</th>
                    <th style="width: 28mm">Usuario</th>
                    <th style="width: 34mm">Resultado</th>
                    <th>Activo o valor leído</th>
                    <th style="width: 16mm">Origen</th>
                    <th style="width: 38mm">Ubicación</th>
                </tr>
            </thead>
            <tbody>
                @foreach($escaneos as $e)
                    <tr>
                        <td class="mono nowrap">{{ $fecha($e->created_at, 'd/m/Y H:i:s') }}</td>
                        <td>{{ $e->user?->name ?? '—' }}</td>
                        <td style="color: {{ $resultadoColor($e->resultado->value) }}; font-weight: 600">{{ $e->resultado->label() }}</td>
                        <td>
                            @if($e->asset)
                                <span class="mono">{{ $e->asset->internal_code }}</span> {{ $e->asset->name }}
                            @else
                                <span class="mono muted">{{ \Illuminate\Support\Str::limit($e->valor_leido ?? '—', 60) }}</span>
                            @endif
                        </td>
                        <td>{{ $e->origen === 'manual' ? 'Manual' : 'Cámara' }}</td>
                        <td class="mono nowrap">
                            @if($e->lat !== null && $e->lng !== null)
                                {{ number_format($e->lat, 5) }}, {{ number_format($e->lng, 5) }}@if($e->precision_m) <span class="muted">±{{ (int) $e->precision_m }} m</span>@endif
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signatures">
        <tr>
            <td><div class="sigline">{{ $ronda->responsable?->name ?? 'Responsable' }}<br><span class="muted">Responsable de la ronda</span></div></td>
            <td><div class="sigline">&nbsp;<br><span class="muted">Revisó</span></div></td>
        </tr>
    </table>

    <p class="muted" style="margin-top: 6mm; font-size: 7.5px;">
        Generado el {{ $generadoEn->format('d/m/Y H:i') }} por {{ $generadoPor }}. Las horas corresponden a {{ config('app.timezone') }}.
    </p>
</body>
</html>
