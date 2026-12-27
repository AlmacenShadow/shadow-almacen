{{--
  Estilos compartidos de la etiqueta termica 4x6. Lo usan tanto el PDF de un
  solo lote (varias copias) como el PDF masivo (una etiqueta por lote).

  Diseno segun el modelo aprobado por Carlos (2026-12-27): todo en negrita
  fuerte y centrado, con lineas divisorias y las fechas en dos columnas.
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
    font-weight: bold;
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

  /* Codigo interno del producto (P-0099). */
  .et-pcod {
    font-size: 14pt;
    line-height: 1;
    letter-spacing: 1px;
  }

  /* RAL gigante. */
  .et-ral {
    font-size: 46pt;
    line-height: 0.95;
    margin-top: 0.5mm;
    letter-spacing: -1px;
    white-space: nowrap;
    overflow: hidden;
  }
  /* Nombre oficial del color, grande. */
  .et-nombre {
    font-size: 19pt;
    text-transform: uppercase;
    line-height: 1;
    margin-top: 0.5mm;
    white-space: nowrap;
    overflow: hidden;
  }

  /* Atributos del producto, una idea por linea. Si una linea es muy larga
     (varios acabados), baja de renglon en vez de recortarse. */
  .et-attr {
    font-size: 13pt;
    line-height: 1.1;
    margin-top: 0.8mm;
    padding: 0 3mm;
    word-wrap: break-word;
  }

  /* Lineas divisorias arriba y abajo del bloque central. */
  .et-rule {
    border-top: 0.7mm solid #000;
    margin: 2.5mm 1mm 0 1mm;
  }

  /* Codigo de lote grande en negrita, encima del QR. */
  .et-codigo {
    font-size: 32pt;
    line-height: 1;
    margin: 2mm 0 0 0;
    letter-spacing: 1px;
  }

  /* QR grande y centrado de verdad (wrapper + inline-block). */
  .et-qr-wrap {
    text-align: center;
    margin-top: 1.5mm;
  }
  .et-qr {
    display: inline-block;
    width: 54mm;
    height: 54mm;
  }

  /* Fechas en dos columnas (RECIBIDO / VENCE), rotulo arriba y mes/año abajo. */
  .et-fechas {
    width: 100%;
    margin-top: 2.5mm;
    border-collapse: collapse;
  }
  .et-fechas td {
    text-align: center;
    vertical-align: top;
    width: 50%;
  }
  .et-fecha-rotulo {
    font-size: 13pt;
    line-height: 1;
    letter-spacing: 1px;
  }
  .et-fecha-valor {
    font-size: 17pt;
    line-height: 1;
    margin-top: 0.5mm;
  }
</style>
