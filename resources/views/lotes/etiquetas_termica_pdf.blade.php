<!DOCTYPE html>
@php
  /*
    ETIQUETA TERMICA 4x6 pulgadas (101.6 x 152.4mm), UNA por pagina.
    Pensada para la impresora termica de rollo (Labeer Y43) que etiqueta las
    cajas de pintura. A diferencia de la hoja carta (Avery, 3x10), aca cada
    caja lleva su propia etiqueta grande y el QR es el elemento dominante para
    que la tablet lo lea sin acercarse.

    No se aplica la correccion de estiramiento horizontal de la version Avery:
    esa salia de una impresora de inyeccion concreta. La termica imprime a
    escala real. Si al medir una impresion al 100% el QR no sale cuadrado o la
    etiqueta no mide 4x6 exactas, ajustar aca y volver a medir.
  */
  // Escala global del contenido (QR + textos). La pagina sigue siendo 4x6;
  // bajar esto achica todo junto. Carlos pidio 90% (2026-12-24, salia enorme).
  $escala   = 0.9;

  $margen   = 6;                      // mm de aire alrededor del contenido
  $qrLado   = round(78 * $escala, 1); // mm — QR grande, el que la tablet tiene que leer
  $pildora  = round(9 * $escala, 1);  // mm de alto de la muestra de color RAL
  $pt       = fn ($base) => round($base * $escala, 1) . 'pt';

  $fechas = 'R' . $lote->fecha_recepcion->format('ym');
  if ($lote->fecha_vencimiento) {
      $fechas .= '  /  V' . $lote->fecha_vencimiento->format('ym');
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
    /* El alto del contenido (140mm) se deja por debajo de la página física
       (152.4mm) a propósito: con un bloque casi tan alto como la página, dompdf
       lo desborda a una hoja en blanco intermedia. A 140mm cada etiqueta cae en
       su propia página (la siguiente ya no cabe y pasa sola a la hoja nueva), sin
       hojas en blanco, y el QR grande sigue entrando de sobra. */
    .etiqueta {
      position: relative;
      width: 101.6mm;
      height: 140mm;
      box-sizing: border-box;
      padding: {{ $margen }}mm;
      text-align: center;
      overflow: hidden;
    }

    /* Bloque producto: RAL + nombre oficial arriba, textura debajo. */
    .et-titulo {
      line-height: 1;
      white-space: nowrap;
      overflow: hidden;
    }
    .et-ral {
      font-size: {{ $pt(40) }};
      font-weight: bold;
    }
    .et-nombre {
      display: block;
      font-size: {{ $pt(13) }};
      font-weight: bold;
      text-transform: uppercase;
      color: #222;
      margin-top: 1.5mm;
      white-space: nowrap;
      overflow: hidden;
    }
    .et-textura {
      font-size: {{ $pt(15) }};
      color: #333;
      line-height: 1;
      margin-top: 2mm;
      white-space: nowrap;
      overflow: hidden;
    }

    /* QR grande, centrado. */
    .et-qr {
      margin-top: 4mm;
      width: {{ $qrLado }}mm;
      height: {{ $qrLado }}mm;
      margin-left: auto;
      margin-right: auto;
      display: block;
    }

    /* Codigo de lote grande en mono: lo que se lee a ojo si el QR falla. */
    .et-codigo {
      font-family: "Courier New", monospace;
      font-size: {{ $pt(26) }};
      font-weight: bold;
      line-height: 1;
      margin: 3mm 0 0 0;
      letter-spacing: 1px;
    }

    /* Muestra del color RAL. El fondo va inline porque sale de la BD. */
    .et-pildora {
      height: {{ $pildora }}mm;
      margin: 3.5mm 4mm 0 4mm;
      border: 0.3mm solid #999;
      border-radius: {{ $pildora / 2 }}mm;
    }

    .et-fechas {
      font-size: {{ $pt(11) }};
      color: #555;
      line-height: 1;
      margin-top: 2.5mm;
    }
  </style>
</head>
<body>
  @for ($i = 0; $i < $cantidad; $i++)
    <div class="etiqueta">
      <div class="et-titulo">
        <span class="et-ral">{{ $lote->producto->ral }}</span>
        @if ($lote->producto->nombre_ral_oficial)
          <span class="et-nombre">{{ $lote->producto->nombre_ral_oficial }}</span>
        @endif
      </div>
      <div class="et-textura">[{{ $lote->producto->textura?->nombre ?? '?' }} · {{ $lote->producto->brillo_pct }}%]</div>

      <img class="et-qr" src="{{ $qrDataUri }}" alt="{{ $lote->codigo_barcode }}">

      <p class="et-codigo">{{ $lote->codigo_barcode }}</p>
      <div class="et-pildora" style="background-color: {{ $lote->producto->hex }};"></div>
      <div class="et-fechas">{{ $fechas }}</div>
    </div>
  @endfor
</body>
</html>
