@php
    /** @var array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>} $tpl */
    /** @var array{elements: list<array<string, mixed>>} $label */
    $mm = static fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.').'mm';
    $diseno = $tpl['diseno'];
    $valign = ['top' => 'flex-start', 'middle' => 'center', 'bottom' => 'flex-end'];
@endphp
<div class="label" style="left:{{ $mm($x) }};top:{{ $mm($y) }};width:{{ $mm($tpl['ancho_mm']) }};height:{{ $mm($tpl['alto_mm']) }};border-radius:{{ $mm($tpl['radio_mm']) }};background:{{ $diseno['fondo'] }}">
    @foreach ($label['elements'] as $el)
        @php
            $rot = (int) $el['rotacion'];
            $swap = in_array($rot, [90, 270], true);
            $innerStyle = $swap
                ? 'width:'.$mm($el['h']).';height:'.$mm($el['w']).';left:'.$mm(($el['w'] - $el['h']) / 2).';top:'.$mm(($el['h'] - $el['w']) / 2).';transform:rotate('.$rot.'deg)'
                : 'left:0;top:0;width:100%;height:100%'.($rot ? ';transform:rotate('.$rot.'deg)' : '');
        @endphp
        <div class="el el-{{ $el['tipo'] }}" style="left:{{ $mm($el['x']) }};top:{{ $mm($el['y']) }};width:{{ $mm($el['w']) }};height:{{ $mm($el['h']) }}">
            <div class="rot" style="{{ $innerStyle }}">
                @switch($el['tipo'])
                    @case('texto')
                        <div class="txt" style="justify-content:{{ $valign[$el['alineacion_v']] ?? 'center' }};@if($el['fondo'])background:{{ $el['fondo'] }};@endif">
                            <div class="t{{ (int) $el['max_lineas'] === 1 ? ' one' : '' }}"
                                 @if($el['ajustar']) data-fit="{{ $el['tamano_pt'] }}" @endif
                                 data-lines="{{ (int) $el['max_lineas'] }}"
                                 style="font-family:{{ $fonts[$el['familia']]['stack'] ?? 'sans-serif' }};font-weight:{{ (int) $el['peso'] }};font-size:{{ $el['pt_fit'] }}pt;line-height:{{ $el['interlineado'] }};letter-spacing:{{ $el['espaciado'] }}em;color:{{ $el['color'] }};text-align:{{ $el['alineacion'] }};-webkit-line-clamp:{{ (int) $el['max_lineas'] }}">{{ $el['texto'] }}</div>
                        </div>
                        @break
                    @case('qr')
                        <img class="img" alt="" src="data:image/svg+xml;base64,{{ base64_encode($el['svg']) }}">
                        @break
                    @case('logo')
                        @if ($el['img'])
                            <img class="img contain" alt="" src="{{ $el['img'] }}">
                        @endif
                        @break
                    @case('rect')
                        <div class="box" style="border:{{ $mm($el['grosor_mm']) }} solid {{ $el['grosor_mm'] > 0 ? $el['color'] : 'transparent' }};border-radius:{{ $mm($el['radio_mm']) }};background:{{ $el['relleno'] ?? 'transparent' }}"></div>
                        @break
                    @case('linea')
                        @if ($el['w'] >= $el['h'])
                            <div class="ln" style="left:0;right:0;top:calc(50% - {{ $mm($el['grosor_mm'] / 2) }});height:{{ $mm($el['grosor_mm']) }};background:{{ $el['color'] }}"></div>
                        @else
                            <div class="ln" style="top:0;bottom:0;left:calc(50% - {{ $mm($el['grosor_mm'] / 2) }});width:{{ $mm($el['grosor_mm']) }};background:{{ $el['color'] }}"></div>
                        @endif
                        @break
                @endswitch
            </div>
        </div>
    @endforeach
    @if ($diseno['borde']['visible'])
        <div class="frame" style="border:{{ $mm($diseno['borde']['grosor_mm']) }} solid {{ $diseno['borde']['color'] }};border-radius:{{ $mm($tpl['radio_mm']) }}"></div>
    @endif
</div>
