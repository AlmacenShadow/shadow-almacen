{{--
  Resumen compacto de un producto para listados: [SIGLA] RAL · Acabado 🏳
  $p puede ser un Producto o una fila de DB::table con: ral, tipo_pintura,
  acabado, superficie, textura_tipo, metalizado, origen.
  Sin brillo %: en los listados importa RAL, acabado y origen.
--}}
@props(['p', 'small' => false])
@php
  $sigla   = \App\Models\Producto::sigla($p->tipo_pintura ?? null);
  $tipo    = \App\Support\Catalogo::nombre('tipo_pintura', $p->tipo_pintura ?? null);
  $acabado = \App\Models\Producto::acabadoCorto($p);
  $bandera = \App\Support\Catalogo::banderaHtml($p->origen ?? null);
  // Un Producto trae su id; una fila de DB::table (lote, movimiento) trae producto_id
  $pid     = $p->producto_id ?? ($p instanceof \App\Models\Producto ? $p->id : null);
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 flex-wrap ' . ($small ? 'text-xs text-slate-500' : 'font-medium')]) }}>
  @if ($pid)
    <span class="font-mono font-semibold text-[0.7rem] text-slate-700 bg-slate-100 border border-slate-300 px-1.5 py-0.5 rounded"
          title="ID del producto">{{ \App\Models\Producto::codigoDe((int) $pid) }}</span>
  @endif
  @if ($sigla)
    <span class="font-mono font-bold text-[0.65rem] tracking-wide bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded"
          title="{{ $tipo }}">{{ $sigla }}</span>
  @endif
  <span class="font-mono">{{ $p->ral }}</span>
  @if ($acabado)<span>· {{ implode(' · ', $acabado) }}</span>@endif
  {!! $bandera !!}
</span>
