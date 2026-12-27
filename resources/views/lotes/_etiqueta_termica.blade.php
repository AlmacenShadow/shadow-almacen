{{--
  UNA etiqueta termica 4x6 (un <div class="etiqueta">). Autocontenida: calcula
  todo a partir de $lote y recibe $qrDataUri ya generado. La usan el PDF de un
  solo lote y el PDF masivo. Los estilos viven en _etiqueta_termica_estilos.

  NO imprime datos privados: nunca las notas del lote ni el nombre del
  propietario externo (solo el triangulo si es ajeno).
--}}
@php
  $p = $lote->producto;

  $codigoP    = \App\Models\Producto::codigoDe($p->id);
  $tipoNombre = \App\Support\Catalogo::nombre('tipo_pintura', $p->tipo_pintura);
  $acabado    = implode(' · ', \App\Models\Producto::acabadoCorto($p));
  $pais       = \App\Support\Catalogo::nombre('origen', $p->origen);

  $curado = [];
  if (!empty($p->curado_temp_c))     $curado[] = $p->curado_temp_c . '°C';
  if (!empty($p->curado_tiempo_min)) $curado[] = $p->curado_tiempo_min . ' min';
  $curado = implode(' · ', $curado);

  $marcaRef = implode(' · ', array_filter([$p->marca, $p->referencia]));
  $externo  = (bool) $lote->propietario_externo;

  $fechas = 'Recibido ' . $lote->fecha_recepcion->format('m/Y');
  if ($lote->fecha_vencimiento) {
      $fechas .= '   ·   Vence ' . $lote->fecha_vencimiento->format('m/Y');
  }

  $acabadoLine = array_filter([
    $acabado !== '' ? $acabado : null,
    $p->brillo_pct !== null ? $p->brillo_pct . '% brillo' : null,
  ]);
@endphp
<div class="etiqueta">
  @if ($externo)
    <div class="et-externo"></div>
  @endif

  <div class="et-pcod">{{ $codigoP }}</div>

  <div class="et-ral">{{ $p->ral }}</div>
  @if ($p->nombre_ral_oficial)
    <div class="et-nombre">{{ $p->nombre_ral_oficial }}</div>
  @endif

  @if ($tipoNombre)
    <div class="et-attr"><b>{{ $tipoNombre }}</b></div>
  @endif
  @if (!empty($acabadoLine))
    <div class="et-attr"><b>{{ implode(' · ', $acabadoLine) }}</b></div>
  @endif
  @if ($curado !== '')
    <div class="et-attr"><span class="k">Curado</span> {{ $curado }}</div>
  @endif
  @if ($marcaRef !== '')
    <div class="et-attr">{{ $marcaRef }}</div>
  @endif
  @if ($pais)
    <div class="et-attr"><span class="k">País</span> {{ $pais }}</div>
  @endif
  @if (!empty($p->descripcion))
    <div class="et-attr">{{ $p->descripcion }}</div>
  @endif

  <div class="et-qr-wrap">
    <img class="et-qr" src="{{ $qrDataUri }}" alt="{{ $lote->codigo_barcode }}">
  </div>

  <p class="et-codigo">{{ $lote->codigo_barcode }}</p>

  <div class="et-pildora-wrap">
    <div class="et-pildora" style="background-color: {{ $p->hex }};"></div>
  </div>

  <div class="et-fechas">{{ $fechas }}</div>
</div>
