<!DOCTYPE html>
@php
  /*
    ETIQUETA TERMICA 4x6 pulgadas (101.6 x 152.4mm), UNA por pagina.
    Impresora termica de rollo (Labeer Y43) que etiqueta las cajas de pintura.
    Como hay espacio, la etiqueta lleva toda la info util de planta; el QR sigue
    siendo grande para que la tablet lo lea sin acercarse.

    NO se ponen datos privados: nunca las notas del lote ni el nombre del
    propietario externo. Si el lote es de un tercero se marca SOLO con el
    triangulo en la esquina (sin decir de quien es).

    Todo se centra con wrappers (text-align:center + inline-block): dompdf
    ignora margin:auto en <img>, por eso el QR salia corrido.

    El alto del contenido se deja por debajo de la pagina fisica (152.4mm) a
    proposito: con un bloque casi tan alto como la pagina, dompdf mete una hoja
    en blanco entre etiquetas.

    La termica imprime a escala real (no se aplica la correccion de inyeccion de
    la version Avery). Si al imprimir al 100% el QR no sale cuadrado o la
    etiqueta no mide 4x6, ajustar aca y volver a medir.
  */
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
@endphp
<html>
<head>
  <meta charset="UTF-8">
  <title>Etiqueta {{ $lote->codigo_barcode }}</title>
  <style>
    @page {
      size: 101.6mm 152.4mm;   /* 4 x 6 pulgadas, vertical */
      margin: 0;
    }
    body {
      margin: 0;
      padding: 0;
      font-family: "Helvetica", "Arial", sans-serif;
      color: #000;
    }
    /* Alto por debajo de la pagina fisica (152.4mm) + page-break-inside:avoid:
       cada etiqueta cae entera en su propia pagina (la siguiente no cabe en el
       resto y pasa completa a la hoja nueva), sin hojas en blanco y sin que el
       triangulo absoluto de la siguiente se asome al pie de la anterior. */
    .etiqueta {
      position: relative;
      width: 101.6mm;
      height: 144mm;
      box-sizing: border-box;
      padding: 4mm 5mm 0 5mm;
      text-align: center;
      overflow: hidden;
      page-break-inside: avoid;
    }

    /* Marca de propietario externo: triangulo lleno en la esquina superior
       derecha. Solo señala que la caja es ajena; no dice de quien. */
    .et-externo {
      position: absolute;
      top: 0;
      right: 0;
      width: 0;
      height: 0;
      border-top: 16mm solid #000;
      border-left: 16mm solid transparent;
    }

    /* Codigo interno del producto (P-0042). */
    .et-pcod {
      font-family: "Courier New", monospace;
      font-size: 12pt;
      font-weight: bold;
      color: #333;
      line-height: 1;
    }

    /* RAL grande + nombre oficial. */
    .et-ral {
      font-size: 34pt;
      font-weight: bold;
      line-height: 1;
      margin-top: 1mm;
      white-space: nowrap;
      overflow: hidden;
    }
    .et-nombre {
      font-size: 12pt;
      font-weight: bold;
      text-transform: uppercase;
      color: #222;
      line-height: 1.05;
      margin-top: 1mm;
      white-space: nowrap;
      overflow: hidden;
    }

    /* Atributos del producto, una idea por linea, compactas. */
    .et-attr {
      font-size: 11pt;
      color: #222;
      line-height: 1.15;
      margin-top: 1mm;
      padding: 0 2mm;
    }
    .et-attr .k {
      color: #666;
      font-weight: normal;
    }
    .et-attr b {
      font-weight: bold;
    }

    /* QR grande y centrado de verdad (wrapper + inline-block). */
    .et-qr-wrap {
      text-align: center;
      margin-top: 1.5mm;
    }
    .et-qr {
      display: inline-block;
      width: 52mm;
      height: 52mm;
    }

    /* Codigo de lote grande en mono: lo que se lee a ojo si el QR falla. */
    .et-codigo {
      font-family: "Courier New", monospace;
      font-size: 24pt;
      font-weight: bold;
      line-height: 1;
      margin: 1.5mm 0 0 0;
      letter-spacing: 1px;
    }

    /* Muestra del color RAL, centrada. Ancho fijo e inline-block para que
       quede centrada aunque dompdf no respete margin:auto. */
    .et-pildora-wrap {
      text-align: center;
      margin-top: 2mm;
    }
    .et-pildora {
      display: inline-block;
      width: 70mm;
      height: 7mm;
      border: 0.3mm solid #999;
      border-radius: 3.5mm;
    }

    .et-fechas {
      font-size: 10pt;
      color: #555;
      line-height: 1;
      margin-top: 2mm;
    }
  </style>
</head>
<body>
  @for ($i = 0; $i < $cantidad; $i++)
    <div class="etiqueta">
      @if ($externo)
        <div class="et-externo"></div>
      @endif

      <div class="et-pcod">{{ $codigoP }}</div>

      <div class="et-ral">{{ $p->ral }}</div>
      @if ($p->nombre_ral_oficial)
        <div class="et-nombre">{{ $p->nombre_ral_oficial }}</div>
      @endif

      @php
        $acabadoLine = array_filter([
          $acabado !== '' ? $acabado : null,
          $p->brillo_pct !== null ? $p->brillo_pct . '% brillo' : null,
        ]);
      @endphp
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
  @endfor
</body>
</html>
