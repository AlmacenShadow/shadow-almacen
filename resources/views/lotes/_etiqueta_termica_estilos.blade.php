{{--
  Estilos compartidos de la etiqueta termica 4x6. Lo usan tanto el PDF de un
  solo lote (varias copias) como el PDF masivo (una etiqueta por lote).
--}}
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
