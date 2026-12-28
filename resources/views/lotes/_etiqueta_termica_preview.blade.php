<!DOCTYPE html>
{{--
  Vista previa en pantalla de UNA etiqueta termica 4x6. Va dentro de un iframe
  (srcdoc) en la ficha del lote para que sus estilos no se mezclen con el panel.
  Usa el mismo parcial y estilos que el PDF: si cambia la etiqueta, cambia aqui.
  La fuente se carga de public/fonts porque el navegador no ve storage/fonts.
--}}
<html>
<head>
  <meta charset="UTF-8">
  @include('lotes._etiqueta_termica_estilos')
  <style>
    @@font-face { font-family: "Anton"; src: url("{{ asset('fonts/Anton-Regular.ttf') }}") format("truetype"); }
    html, body { width: 101.6mm; height: 152.4mm; overflow: hidden; background: #fff; }
    /* dompdf multiplica line-height por la altura de la fuente (Anton: 1.505) y
       el navegador no: aqui van los mismos valores del PDF x 1.505. */
    .et-pcod, .et-codigo, .et-fecha-rotulo, .et-fecha-valor { line-height: 1.505; }
    .et-ral    { line-height: 1.264; }
    .et-nombre { line-height: 1.354; }
    .et-attr   { line-height: 1.475; }
  </style>
</head>
<body>
  @include('lotes._etiqueta_termica', ['lote' => $lote, 'qrDataUri' => $qrDataUri])
</body>
</html>
