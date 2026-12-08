<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    @include('pdf.browsershot._styles')
</head>
<body>
    <header class="doc-head">
        @if (!empty($logo))
            <img class="logo" src="{{ $logo }}" alt="">
        @endif
        <div>
            <div class="org">{{ $systemName }}</div>
            <h1>{{ $title }}</h1>
        </div>
        <div class="meta">
            <div><b>Generado</b> {{ $generatedAt }}</div>
            <div><b>Por</b> {{ $generatedBy }}</div>
            <div><b>Registros</b> {{ number_format($total) }}</div>
        </div>
    </header>

    @if ($filtersSummary)
        <p class="filters">Filtros: {{ $filtersSummary }}</p>
    @endif

    @if (!empty($kpis))
        <section class="kpis">
            @foreach ($kpis as $kpi)
                <div class="kpi"><div class="v">{{ $kpi['value'] }}</div><div class="l">{{ $kpi['label'] }}</div></div>
            @endforeach
        </section>
    @endif

    @if (!empty($breakdown) && collect($breakdown['items'])->count() > 0)
        @php($maxTotal = max(1, collect($breakdown['items'])->max('total')))
        <section class="breakdown">
            <h2>{{ $breakdown['title'] }}</h2>
            <div class="bars">
                @foreach ($breakdown['items'] as $item)
                    <div class="lbl">{{ $item['label'] }}</div>
                    <div class="track"><div class="fill" style="width: {{ max(2, round(($item['total'] / $maxTotal) * 100)) }}%"></div></div>
                    <div class="num">{{ $item['total'] }}</div>
                @endforeach
            </div>
        </section>
    @endif

    {!! $content !!}
</body>
</html>
