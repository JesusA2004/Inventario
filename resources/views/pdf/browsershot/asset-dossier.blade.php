<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Expediente {{ $asset->internal_code }}</title>
    @include('pdf.browsershot._styles')
    <style>
        .ident { display: grid; grid-template-columns: 1fr 34mm; gap: 8mm; align-items: start; }
        .code { font-family: "Cascadia Mono", Consolas, monospace; font-size: 11pt; color: var(--navy); font-weight: 600; }
        .qr { width: 34mm; height: 34mm; }
        .qr-url { font-size: 6.5pt; color: var(--muted); word-break: break-all; margin-top: 1mm; text-align: center; }
        .status { display: inline-block; padding: 0.6mm 2.2mm; border: 0.6pt solid var(--rule); border-radius: 1mm; font-size: 8pt; font-weight: 600; }
        .timeline { list-style: none; margin: 0; padding: 0; }
        .timeline li { display: grid; grid-template-columns: 30mm 1fr; gap: 4mm; padding: 2mm 0; border-bottom: 0.5pt solid var(--rule-soft); break-inside: avoid; }
        .timeline .when { color: var(--muted); font-size: 8pt; }
        .timeline .what { font-weight: 600; }
        .timeline .detail { color: var(--ink-2); font-size: 8.3pt; }
    </style>
</head>
<body>
    <header class="doc-head" style="grid-template-columns: 1fr auto">
        <div>
            <div class="org">{{ $systemName }} · Expediente del activo</div>
            <h1>{{ $asset->name }}</h1>
        </div>
        <div class="meta">
            <div><b>Generado</b> {{ $generatedAt }}</div>
            @if ($generatedBy)<div><b>Por</b> {{ $generatedBy }}</div>@endif
        </div>
    </header>

    <section class="ident">
        <div>
            <p style="margin:0 0 3mm"><span class="code">{{ $asset->internal_code }}</span>
                &nbsp; <span class="status">{{ $asset->status->label() }}</span>
                @unless ($asset->in_inventory) &nbsp;<span class="status bad">Fuera de inventario</span>@endunless
            </p>
            <div class="grid-2">
                <dl class="facts">
                    <dt>Tipo</dt><dd>{{ $asset->assetType?->name ?? '—' }}</dd>
                    <dt>Marca / modelo</dt><dd>{{ trim(($asset->brand?->name ?? '').' '.($asset->model ?? '')) ?: '—' }}</dd>
                    <dt>Número de serie</dt><dd class="mono">{{ $asset->serial_number ?: '—' }}</dd>
                    <dt>Fecha de alta</dt><dd>{{ $asset->acquired_at?->format('d/m/Y') ?? '—' }}</dd>
                    <dt>Compra</dt><dd>{{ $asset->purchase_date?->format('d/m/Y') ?? '—' }}</dd>
                    @if ($asset->getAttribute('valor_adquisicion') !== null)
                        <dt>Valor de adquisición</dt><dd>${{ number_format((float) $asset->getAttribute('valor_adquisicion'), 2) }}</dd>
                    @endif
                    @if ($asset->getAttribute('garantia_hasta'))
                        <dt>Garantía hasta</dt><dd>{{ \Illuminate\Support\Carbon::parse($asset->getAttribute('garantia_hasta'))->format('d/m/Y') }}</dd>
                    @endif
                </dl>
                <dl class="facts">
                    <dt>Empresa</dt><dd>{{ $asset->company?->name ?? '—' }}</dd>
                    <dt>Sucursal</dt><dd>{{ $asset->branch?->name ?? '—' }}</dd>
                    <dt>Área</dt><dd>{{ $asset->department?->name ?? '—' }}</dd>
                    <dt>Responsable</dt>
                    <dd>
                        @if ($asset->currentResponsible)
                            {{ $asset->currentResponsible->full_name }}
                            @if ($asset->currentResponsible->numero_empleado)<span class="muted">, núm. {{ $asset->currentResponsible->numero_empleado }}</span>@endif
                            @if ($asset->currentResponsible->position)<div class="muted">{{ $asset->currentResponsible->position }}</div>@endif
                        @else
                            <span class="muted">Stock de la empresa (sin responsable)</span>
                        @endif
                    </dd>
                </dl>
            </div>
            @if ($asset->specifications || $asset->components)
                <div class="section" style="margin-top:5mm">
                    @if ($asset->specifications)<h2>Características</h2><p style="margin:0 0 3mm;white-space:pre-line">{{ $asset->specifications }}</p>@endif
                    @if ($asset->components)<h2>Componentes y accesorios</h2><p style="margin:0;white-space:pre-line">{{ $asset->components }}</p>@endif
                </div>
            @endif
        </div>
        <div>
            <div class="qr">{!! $qrSvg !!}</div>
            <div class="qr-url">{{ $publicUrl }}</div>
        </div>
    </section>

    @if ($asset->responsibilities->isNotEmpty())
        <section class="section">
            <h2>Responsivas</h2>
            <table>
                <thead><tr><th>Folio</th><th>Responsable</th><th>Emitida</th><th>Estatus</th></tr></thead>
                <tbody>
                    @foreach ($asset->responsibilities as $r)
                        <tr>
                            <td class="mono">{{ $r->document_number }}</td>
                            <td>{{ $r->receiver_name }}</td>
                            <td>{{ $r->issued_at?->format('d/m/Y') }}</td>
                            <td>{{ $r->status->label() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @if ($asset->loans->isNotEmpty())
        <section class="section">
            <h2>Préstamos</h2>
            <table>
                <thead><tr><th>Prestado a</th><th>Desde</th><th>Devolución esperada</th><th>Devuelto</th><th>Estatus</th></tr></thead>
                <tbody>
                    @foreach ($asset->loans as $l)
                        <tr>
                            <td>{{ $l->assignedTo?->full_name }}</td>
                            <td>{{ $l->loan_date?->format('d/m/Y') }}</td>
                            <td>{{ $l->expected_return_date?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $l->actual_return_date?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $l->status->label() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    <section class="section">
        <h2>Historial ({{ $asset->movements->count() }} movimientos)</h2>
        <ul class="timeline">
            @forelse ($asset->movements as $m)
                <li>
                    <div class="when">{{ $m->created_at?->format('d/m/Y H:i') }}<br>{{ $m->user?->name ?? 'Sistema' }}</div>
                    <div>
                        <div class="what">{{ $m->type->label() }}</div>
                        @if ($m->old_value || $m->new_value)
                            <div class="detail">{{ $m->old_value ?: '—' }} → {{ $m->new_value ?: '—' }}</div>
                        @endif
                        @if ($m->comment)<div class="detail">{{ $m->comment }}</div>@endif
                    </div>
                </li>
            @empty
                <li><div class="muted">Sin movimientos registrados.</div></li>
            @endforelse
        </ul>
    </section>
</body>
</html>
