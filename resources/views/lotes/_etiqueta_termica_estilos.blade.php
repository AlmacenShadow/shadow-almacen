{{--
  Estilos compartidos de la etiqueta termica 4x6. Lo usan tanto el PDF de un
  solo lote (varias copias) como el PDF masivo (una etiqueta por lote).

  Diseno segun el modelo aprobado por Carlos (2026-12-27): tipografia condensada
  y muy gruesa (Anton), todo centrado y grande, con lineas divisorias y las
  fechas en dos columnas.

  La fuente Anton (OFL) va instalada en storage/fonts (installed-fonts.json), no
  por @font-face, para no depender de la ruta absoluta del servidor. Si algun
  dia falta, el .ttf fuente esta en resources/fonts/Anton-Regular.ttf.
--}}
<style>
  @page {
    size: 101.6mm 152.4mm;   /* 4 x 6 pulgadas, vertical */
    margin: 0;
  }
  body {
    margin: 0;
    padding: 0;
    font-family: "Anton", "Helvetica", sans-serif;
    color: #000;
  }
  /* Alto por debajo de la pagina fisica (152.4mm) + page-break-inside:avoid:
     cada etiqueta cae entera en su propia pagina (la siguiente no cabe en el
     resto y pasa completa a la hoja nueva), sin hojas en blanco.

     Una etiqueta por pagina: altura natural (el contenido cabe de sobra en los
     152.4mm de la hoja) y un salto de pagina ANTES de cada etiqueta menos la
     primera (clase .salto). No se usa alto fijo + overflow:hidden porque dompdf
     no recorta el desbordamiento, lo pagina (dejaba la ultima linea sola). */
  .etiqueta {
    position: relative;
    width: 101.6mm;
    height: auto;
    box-sizing: border-box;
    padding: 3mm 5mm 0 5mm;
    text-align: center;
  }
  .etiqueta.salto {
    page-break-before: always;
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
    font-size: 13pt;
    line-height: 1;
    letter-spacing: 1px;
  }

  /* RAL gigante, casi a todo el ancho. */
  .et-ral {
    font-size: 34pt;
    line-height: 0.92;
    margin-top: 0.5mm;
    white-space: nowrap;
    overflow: hidden;
  }
  /* Nombre oficial del color, grande. */
  .et-nombre {
    font-size: 17pt;
    text-transform: uppercase;
    line-height: 0.95;
    margin-top: 1mm;
    white-space: nowrap;
    overflow: hidden;
  }

  /* Atributos del producto, una idea por linea. Si una linea es muy larga
     (varios acabados), baja de renglon en vez de recortarse. */
  .et-attr {
    font-size: 12.5pt;
    line-height: 1.02;
    margin-top: 0.6mm;
    padding: 0 3mm;
    word-wrap: break-word;
  }

  /* Lineas divisorias arriba y abajo del bloque central (QR + LOT). */
  .et-rule {
    border-top: 0.8mm solid #000;
    margin: 1.3mm 1mm 0 1mm;
  }

  /* Codigo de lote grande, encima del QR. */
  .et-codigo {
    font-size: 28pt;
    line-height: 1;
    margin: 1mm 0 0 0;
    letter-spacing: 1px;
  }

  /* QR grande y centrado de verdad: un <div> con ancho fijo y margin:auto SÍ
     se centra en dompdf (a diferencia de margin:auto en <img>). */
  .et-qr-box {
    width: 40mm;
    margin: 1mm auto 0 auto;
  }
  .et-qr {
    display: inline-block;
    width: 40mm;
    height: 40mm;
  }

  /* Fechas en dos columnas (RECIBIDO / VENCE), rotulo arriba y mes/año abajo.
     Con inline-block (no <table>): asi el overflow:hidden del contenedor las
     recorta en vez de que dompdf las empuje a otra pagina. */
  .et-fechas {
    margin-top: 1.3mm;
    text-align: center;
    font-size: 0;            /* evita el hueco entre inline-blocks */
  }
  .et-fcol {
    display: inline-block;
    vertical-align: top;
    text-align: center;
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
