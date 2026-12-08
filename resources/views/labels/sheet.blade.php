@php
    /** @var array<string, mixed> $sheet */
    $mm = static fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.').'mm';
    $tpl = $sheet['tpl'];
    $toolbar = $toolbar ?? null;
    $autoPrint = $autoPrint ?? false;
    $pageCount = count($sheet['pages']);
@endphp
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($toolbar)
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @endif
    <title>{{ $toolbar['title'] ?? 'Etiquetas' }}</title>
    <style>
        @page { size: {{ $mm($sheet['page_w']) }} {{ $mm($sheet['page_h']) }}; margin: 0; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        html, body { margin: 0; padding: 0; }
        body { background: #fff; }
        .page { position: relative; width: {{ $mm($sheet['page_w']) }}; height: {{ $mm($sheet['page_h']) }}; overflow: hidden; background: #fff; page-break-after: always; break-after: page; }
        .page:last-child { page-break-after: auto; break-after: auto; }
        .label { position: absolute; overflow: hidden; }
        .el { position: absolute; }
        .rot { position: absolute; transform-origin: center center; }
        .txt { position: absolute; inset: 0; display: flex; flex-direction: column; overflow: hidden; }
        .t { width: 100%; max-height: 100%; overflow: hidden; display: -webkit-box; -webkit-box-orient: vertical; overflow-wrap: break-word; font-kerning: normal; text-rendering: geometricPrecision; }
        .t.one { white-space: nowrap; display: block; text-overflow: clip; }
        .img { position: absolute; inset: 0; width: 100%; height: 100%; display: block; }
        .img.contain { object-fit: contain; }
        .box { position: absolute; inset: 0; }
        .ln { position: absolute; }
        .frame { position: absolute; inset: 0; pointer-events: none; }
        .mark { position: absolute; background: #0f172a; }
        .slot { position: absolute; display: none; }

        @media screen {
            body { background: #e7e9ee; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #0f172a; }
            .pages { display: flex; flex-direction: column; align-items: center; gap: 24px; padding: {{ $toolbar ? '88px' : '24px' }} 24px 48px; }
            .page { box-shadow: 0 1px 2px rgba(15, 23, 42, .08), 0 8px 24px rgba(15, 23, 42, .10); }
            @if ($sheet['outline'])
            .label { outline: 0.2mm dashed rgba(100, 116, 139, .55); outline-offset: 0; }
            .slot { display: block; border: 0.2mm dashed rgba(100, 116, 139, .45); background: repeating-linear-gradient(135deg, rgba(100,116,139,.07) 0 1.5mm, transparent 1.5mm 3mm); }
            .slot span { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font: 500 7pt system-ui, sans-serif; color: #64748b; }
            @endif
            .toolbar { position: fixed; inset: 0 0 auto 0; z-index: 10; display: flex; align-items: center; gap: 16px; padding: 12px 20px; background: #fff; border-bottom: 1px solid #dfe3ea; }
            .toolbar .meta { display: flex; flex-direction: column; min-width: 0; }
            .toolbar .meta strong { font-size: 14px; font-weight: 600; letter-spacing: -.01em; }
            .toolbar .meta span { font-size: 12px; color: #64748b; }
            .toolbar .hint { margin-left: auto; font-size: 12px; color: #64748b; max-width: 340px; line-height: 1.35; text-align: right; }
            .toolbar .actions { display: flex; gap: 8px; }
            .btn { display: inline-flex; align-items: center; height: 34px; padding: 0 14px; border-radius: 8px; font: 500 13px system-ui, sans-serif; border: 1px solid #d5dae2; background: #fff; color: #0f172a; text-decoration: none; cursor: pointer; }
            .btn:hover { background: #f3f5f8; }
            .btn.primary { background: hsl(217 68% 33%); border-color: hsl(217 68% 33%); color: #fff; }
            .btn.primary:hover { background: hsl(217 68% 28%); }
            .btn:focus-visible { outline: 2px solid hsl(217 68% 45%); outline-offset: 2px; }
            .empty { padding: 120px 24px; text-align: center; color: #475569; font-size: 14px; }
        }
        @media print {
            .toolbar, .empty { display: none !important; }
            .pages { display: block; padding: 0; }
        }
    </style>
</head>
<body>
@if ($toolbar)
    <div class="toolbar" role="toolbar" aria-label="Opciones de impresión">
        <div class="meta">
            <strong>{{ $tpl['nombre'] }} · {{ $mm($tpl['ancho_mm']) }} × {{ $mm($tpl['alto_mm']) }}</strong>
            <span>
                {{ $sheet['total_labels'] }} {{ $sheet['total_labels'] === 1 ? 'etiqueta' : 'etiquetas' }}
                · {{ $pageCount }} {{ $sheet['mode'] === 'etiqueta' ? ($pageCount === 1 ? 'página' : 'páginas') : ($pageCount === 1 ? 'hoja' : 'hojas') }}
                @if ($sheet['layout'])
                    · {{ $sheet['layout']['columns'] }} × {{ $sheet['layout']['rows'] }} por hoja
                @endif
            </span>
        </div>
        <p class="hint">En el cuadro de impresión elige escala 100 % (tamaño real) y márgenes «Ninguno»; activa «Gráficos de fondo».</p>
        <div class="actions">
            @if (! empty($toolbar['back_url']))
                <a class="btn" href="{{ $toolbar['back_url'] }}">Volver</a>
            @endif
            @if (! empty($toolbar['pdf_url']))
                <a class="btn" href="{{ $toolbar['pdf_url'] }}">Descargar PDF</a>
            @endif
            <button type="button" class="btn primary" id="print-btn">Imprimir</button>
        </div>
    </div>
@endif

<div class="pages">
    @forelse ($sheet['pages'] as $page)
        <section class="page" aria-label="Hoja {{ $loop->iteration }}">
            @foreach ($page as $slot)
                @if ($slot['label'])
                    @include('labels.partials.label', ['tpl' => $tpl, 'label' => $slot['label'], 'x' => $slot['x'], 'y' => $slot['y'], 'fonts' => $sheet['fonts']])
                @else
                    <div class="slot" style="left:{{ $mm($slot['x']) }};top:{{ $mm($slot['y']) }};width:{{ $mm($tpl['ancho_mm']) }};height:{{ $mm($tpl['alto_mm']) }};border-radius:{{ $mm($tpl['radio_mm']) }}"><span>{{ $loop->parent->first && $loop->index < ($skipped ?? 0) ? 'Ya usada' : '' }}</span></div>
                @endif
            @endforeach
            @foreach ($sheet['guides'] as $g)
                <div class="mark" style="left:{{ $mm($g['x']) }};top:{{ $mm($g['y']) }};width:{{ $mm($g['w']) }};height:{{ $mm($g['h']) }}"></div>
            @endforeach
        </section>
    @empty
        <p class="empty">La etiqueta no cabe en el papel con los márgenes actuales. Reduce los márgenes o el tamaño de la etiqueta.</p>
    @endforelse
</div>

<script>
(function () {
    // Ajusta cada texto marcado con data-fit: parte del tamaño de diseño y lo
    // reduce de 0.25 pt en 0.25 pt hasta que cabe en su caja y en su número
    // máximo de líneas. Corre antes de imprimir y dentro de Browsershot.
    function fit() {
        document.querySelectorAll('.t[data-fit]').forEach(function (t) {
            var box = t.parentElement;
            var max = parseFloat(t.getAttribute('data-fit'));
            var lines = parseInt(t.getAttribute('data-lines') || '1', 10);
            var clamp = t.style.webkitLineClamp;
            t.style.webkitLineClamp = 'unset';
            t.style.display = 'block';
            var pt = max;
            t.style.fontSize = pt + 'pt';
            for (var i = 0; i < 200 && pt > 3; i++) {
                var lh = parseFloat(getComputedStyle(t).lineHeight) || 1;
                var tooTall = t.scrollHeight > box.clientHeight + 0.5;
                var tooWide = t.scrollWidth > t.clientWidth + 0.5;
                var tooMany = Math.round(t.scrollHeight / lh) > lines;
                if (!tooTall && !tooWide && !tooMany) break;
                pt -= 0.25;
                t.style.fontSize = pt + 'pt';
            }
            t.style.display = '';
            t.style.webkitLineClamp = clamp;
        });
    }
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); } else { fit(); }
    window.addEventListener('beforeprint', fit);
    fit();

    @if ($toolbar)
    var log = @json($toolbar['log'] ?? null);
    function register(formato) {
        if (!log) return Promise.resolve();
        var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        var body = Object.assign({}, log.payload, { formato: formato });
        return fetch(log.url, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(body), keepalive: true
        }).catch(function () {});
    }
    var printed = false;
    function doPrint() {
        if (!printed) { printed = true; register('html'); }
        window.print();
    }
    document.getElementById('print-btn').addEventListener('click', doPrint);
    @if ($autoPrint)
    window.addEventListener('load', function () { setTimeout(function () { fit(); doPrint(); }, 250); });
    @endif
    @endif
})();
</script>
</body>
</html>
