<!DOCTYPE html>
{{--
  Etiquetas termicas 4x6 de UN lote: $cantidad copias de la misma etiqueta
  (una por caja). El diseño de cada etiqueta vive en el parcial
  _etiqueta_termica; los estilos en _etiqueta_termica_estilos.
--}}
<html>
<head>
  <meta charset="UTF-8">
  <title>Etiquetas {{ $lote->codigo_barcode }}</title>
  @include('lotes._etiqueta_termica_estilos')
</head>
<body>
  @for ($i = 0; $i < $cantidad; $i++)
    @include('lotes._etiqueta_termica', ['lote' => $lote, 'qrDataUri' => $qrDataUri, 'saltoAntes' => $i > 0])
  @endfor
</body>
</html>
