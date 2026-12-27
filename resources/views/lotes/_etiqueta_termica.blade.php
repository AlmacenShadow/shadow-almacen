{{--
  UNA etiqueta termica 4x6 (un <div class="etiqueta">). Autocontenida: calcula
  todo a partir de $lote y recibe $qrDataUri ya generado. La usan el PDF de un
  solo lote y el PDF masivo. Los estilos viven en _etiqueta_termica_estilos.

  Diseno segun el modelo aprobado (2026-12-27): P-xxxx, RAL enorme, nombre,
  tipo, acabado + brillo, origen, linea, LOT, QR, linea, fechas en 2 columnas.
  Sin curado / marca / descripcion / barra de color (quedaron fuera del modelo).

  NO imprime datos privados: nunca las notas del lote ni el nombre del
  propietario externo (solo el triangulo si es ajeno).
--}}
@php
  $p = $lote->producto;

  $codigoP    = \App\Models\Producto::codigoDe($p->id);
  $tipoNombre = \App\Support\Catalogo::nombre('tipo_pintura', $p->tipo_pintura);
  $acabado    = implode(' · ', \App\Models\Producto::acabadoCorto($p));
  $pais       = \App\Support\Catalogo::nombre('origen', $p->origen);
  $externo    = (bool) $lote->propietario_externo;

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
    <div class="et-attr">{{ $tipoNombre }}</div>
  @endif
  @if (!empty($acabadoLine))
    <div class="et-attr">{{ implode(' · ', $acabadoLine) }}</div>
  @endif
  @if ($pais)
    <div class="et-attr">Origen: {{ $pais }}</div>
  @endif

  <div class="et-rule"></div>

  <p class="et-codigo">{{ $lote->codigo_barcode }}</p>

  <div class="et-qr-wrap">
    <img class="et-qr" src="{{ $qrDataUri }}" alt="{{ $lote->codigo_barcode }}">
  </div>

  <div class="et-rule"></div>

  <table class="et-fechas">
    <tr>
      <td @unless ($lote->fecha_vencimiento) style="width: 100%;" @endunless>
        <div class="et-fecha-rotulo">RECIBIDO</div>
        <div class="et-fecha-valor">{{ $lote->fecha_recepcion->format('m/Y') }}</div>
      </td>
      @if ($lote->fecha_vencimiento)
        <td>
          <div class="et-fecha-rotulo">VENCE</div>
          <div class="et-fecha-valor">{{ $lote->fecha_vencimiento->format('m/Y') }}</div>
        </td>
      @endif
    </tr>
  </table>
</div>
