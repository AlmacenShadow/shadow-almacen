<!DOCTYPE html>
{{--
  Etiquetas termicas 4x6 de VARIOS lotes: UNA etiqueta por lote (no por caja).
  $etiquetas es una lista de ['lote' => Lote, 'qr' => dataUri], en el orden
  elegido. Reutiliza el mismo parcial y estilos que el PDF de un solo lote.
--}}
<html>
<head>
  <meta charset="UTF-8">
  <title>Etiquetas de {{ count($etiquetas) }} lotes</title>
  @include('lotes._etiqueta_termica_estilos')
</head>
<body>
  @foreach ($etiquetas as $et)
    @include('lotes._etiqueta_termica', ['lote' => $et['lote'], 'qrDataUri' => $et['qr'], 'saltoAntes' => ! $loop->first])
  @endforeach
</body>
</html>
