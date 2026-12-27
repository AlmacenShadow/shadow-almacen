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
    width: 91.6mm;          /* 101.6 - 5mm a cada lado; se centra con margin:auto
                               (dompdf lo respeta en un <div>). Sin box-sizing +
                               padding lateral porque eso corria el bloque 5mm a
                               la derecha y lo recortaba contra el borde. */
    height: auto;
    margin: 0 auto;
    padding: 2mm 0 0 0;
    text-align: center;
    page-break-inside: avoid;   /* la etiqueta entera cae en una sola pagina;
                                   sin esto dompdf parte las fechas al final y
                                   las duplica en una pagina fantasma. */
  }
  .etiqueta.salto {
    page-break-before: always;
  }

  /* Marca de propietario externo: triangulo lleno en la esquina superior
     derecha. Solo señala que la caja es ajena; no dice de quien. */
  .et-externo {
    position: absolute;
    top: -2mm;
    right: -5mm;        /* .etiqueta va 5mm adentro (margin:auto) y 2mm
                           abajo (padding-top); con esto el triangulo llega a
                           la esquina real de la hoja. */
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

  /* RAL gigante, casi a todo el ancho. */
  .et-ral {
    font-size: 56pt;
    line-height: 0.84;
    margin-top: 0.2mm;
    white-space: nowrap;
    overflow: hidden;
  }
  /* Nombre oficial del color, grande. */
  .et-nombre {
    font-size: 18pt;
    text-transform: uppercase;
    line-height: 0.9;
    margin-top: 0.3mm;
    white-space: nowrap;
    overflow: hidden;
  }

  /* Atributos del producto, una idea por linea. Si una linea es muy larga
     (varios acabados), baja de renglon en vez de recortarse. */
  .et-attr {
    font-size: 12.5pt;
    line-height: 0.95;
    margin-top: 0.15mm;
    padding: 0 3mm;
    word-wrap: break-word;
  }

  /* Lineas divisorias arriba y abajo del bloque central (QR + LOT). */
  .et-rule {
    border-top: 0.8mm solid #000;
    margin: 1.4mm 1mm 0 1mm;
  }

  /* Codigo de lote grande, encima del QR. */
  .et-codigo {
    font-size: 31pt;
    line-height: 1;
    margin: 0.5mm 0 0 0;
    letter-spacing: 1px;
  }

  /* QR grande y centrado de verdad: un <div> con ancho fijo y margin:auto SÍ
     se centra en dompdf (a diferencia de margin:auto en <img>). */
  .et-qr-box {
    width: 40mm;
    margin: 1.2mm auto 0 auto;
  }
  .et-qr {
    display: inline-block;
    width: 34mm;
    height: 34mm;
    /* 3mm de borde BLANCO = zona de silencio del QR por los 4 lados, horneada
       en la caja (no es margen de bloque, que disparaba la pagina fantasma).
       Footprint 34+3+3 = 40mm. */
    border: 3mm solid #fff;
  }

  /* Fechas en dos columnas (RECIBIDO / VENCE), rotulo arriba y mes/año abajo.
     Con inline-block (no <table>): asi el overflow:hidden del contenedor las
     recorta en vez de que dompdf las empuje a otra pagina. */
  .et-fechas {
    margin-top: 0.9mm;
    text-align: center;
    font-size: 0;            /* evita el hueco entre inline-blocks */
  }
  .et-fcol {
    display: inline-block;
    vertical-align: top;
    text-align: center;
  }
  .et-fecha-rotulo {
    font-size: 12pt;
    line-height: 1;
    letter-spacing: 1px;
  }
  .et-fecha-valor {
    font-size: 16pt;
    line-height: 1;
    margin-top: 0.5mm;
  }
</style>
