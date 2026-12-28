@extends('layouts.panel')
@section('title', $lote->codigo_barcode)

@section('content')
  <div class="flex items-center justify-between mb-5">
    <div class="flex items-center gap-4">
      <span class="block w-12 h-12 rounded border border-slate-300 shadow-sm flex-shrink-0"
            style="background-color: {{ $lote->producto->hex }}"
            title="{{ $lote->producto->hex }}"></span>
      <div>
        <h2 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
          {{ $lote->codigo_barcode }}
          @if ($lote->propietario_externo)
            <x-propietario-alerta :nombre="$lote->propietario_nombre" class="w-6 h-6" />
          @endif
        </h2>
        <p class="text-sm text-slate-500 flex items-center gap-1.5 flex-wrap">
          <x-producto-resumen :p="$lote->producto" small />
          @if ($lote->producto->nombre_ral_oficial)
            <span class="text-slate-400">· {{ $lote->producto->nombre_ral_oficial }}</span>
          @endif
        </p>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <a href="{{ route('lotes.edit', $lote) }}"
         class="text-sm bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-3 py-1.5 rounded">
        Editar lote
      </a>
      <a href="{{ route('lotes.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← volver</a>
    </div>
  </div>

  <div class="grid grid-cols-3 gap-6">
    <!-- Datos del lote -->
    <div class="col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 p-6">
      <h3 class="font-semibold text-slate-800 mb-4">Datos del lote</h3>
      <dl class="grid grid-cols-2 gap-y-3 text-sm">
        <dt class="text-slate-500">Producto</dt>
        <dd><x-producto-resumen :p="$lote->producto" /></dd>

        @if ($lote->propietario_externo)
          <dt class="text-slate-500">Propietario externo</dt>
          <dd class="font-semibold flex items-center gap-1.5">
            <x-propietario-alerta :nombre="$lote->propietario_nombre" class="w-4 h-4" />
            {{ $lote->propietario_nombre }}
          </dd>
        @endif

        <dt class="text-slate-500">Ubicación</dt>
        <dd>
          @if ($lote->ubicacion)
            <span class="inline-block font-mono font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-800">{{ \App\Support\Catalogo::nombre('ubicacion', $lote->ubicacion) }}</span>
          @else
            <span class="text-amber-700">sin ubicación</span> · <a href="{{ route('lotes.edit', $lote) }}" class="text-amber-600 hover:underline text-sm">asignar</a>
          @endif
        </dd>

        <dt class="text-slate-500">Fecha de recepción</dt>
        <dd>@fecha($lote->fecha_recepcion)</dd>

        <dt class="text-slate-500">Fecha de vencimiento</dt>
        <dd class="text-left [&>span]:items-start"><x-vencimiento :fecha="$lote->fecha_vencimiento" detalle /></dd>

        <dt class="text-slate-500">Cantidad de cajas</dt>
        <dd class="tabular-nums">{{ $lote->cantidad_cajas }}</dd>

        <dt class="text-slate-500">Peso total recepcionado</dt>
        <dd class="tabular-nums font-semibold">@kg($lote->peso_total_recepcionado_kg) kg</dd>

        <dt class="text-slate-500">Tara por caja</dt>
        <dd class="tabular-nums">@kg($lote->peso_tara_unitario_kg) kg</dd>

        <dt class="text-slate-500">Stock actual</dt>
        <dd class="tabular-nums font-bold text-emerald-700">@kg($lote->stock_kg) kg</dd>

        <dt class="text-slate-500">Proveedor (empresa)</dt>
        <dd>{{ $lote->proveedor ?: '—' }}</dd>

        <dt class="text-slate-500">Factura</dt>
        <dd>{{ $lote->factura ?: '—' }}</dd>

        <dt class="text-slate-500">Recepcionado por</dt>
        <dd>{{ $lote->recepcionadoPor->nombre }}</dd>
      </dl>
      @if (count($cajas['fuera']) || $cajas['caja_abierta'] !== null)
        <div class="mt-5 pt-4 border-t border-slate-100">
          <div class="text-xs uppercase tracking-wider text-slate-500 font-semibold mb-2">Cajas</div>
          @if ($errors->has('cajas'))
            <p class="text-sm text-red-700 mb-2">{{ $errors->first('cajas') }}</p>
          @endif
          @if ($cajas['caja_abierta'] !== null && count($cajas['fuera']) === 0 && ! $cajas['desactivado'])
            <p class="text-sm text-sky-800 mb-2">📦 Caja abierta en el estante: ~@kg($cajas['caja_abierta']) kg</p>
          @endif
          @if ($cajas['desactivado'])
            <p class="text-xs text-slate-500 mb-2">Hay dos cajas fuera a la vez: el seguimiento de caja abierta está en pausa hasta que vuelvan.</p>
          @endif
          <ul class="space-y-2">
            @foreach ($cajas['fuera'] as $f)
              <li class="flex flex-wrap items-center gap-3 text-sm bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                <span>📤 Fuera: <b>{{ $f['usuario_nombre'] }}</b> · ~@kg($f['peso_kg']) kg · desde @fechaHora($f['at'])</span>
                <form method="POST" action="{{ route('lotes.cerrar-caja', $lote) }}" class="ml-auto"
                      onsubmit="return confirm('¿Cerrar la caja de {{ $f['usuario_nombre'] }}? Se registrará un retorno de 0 kg (la caja se terminó).');">
                  @csrf
                  <input type="hidden" name="usuario_codigo" value="{{ $f['usuario_codigo'] }}">
                  <button class="text-xs bg-white border border-amber-300 hover:bg-amber-100 text-amber-900 font-semibold px-2.5 py-1 rounded">Cerrar: se terminó</button>
                </form>
              </li>
            @endforeach
          </ul>
        </div>
      @endif

      @if ($ubicaciones->isNotEmpty())
        <div class="mt-5 pt-4 border-t border-slate-100">
          <div class="text-xs uppercase tracking-wider text-slate-500 font-semibold mb-1">Historial de ubicación</div>
          <ul class="text-sm text-slate-600 space-y-0.5">
            @foreach ($ubicaciones as $h)
              <li>
                @fechaHora($h->created_at) ·
                {{ $h->desde ? \App\Support\Catalogo::nombre('ubicacion', $h->desde) : '—' }} →
                <b>{{ $h->hasta ? \App\Support\Catalogo::nombre('ubicacion', $h->hasta) : '—' }}</b>
                · {{ $h->usuario_nombre ?? 'sistema' }}@if ($h->nota) · <span class="text-slate-400">{{ $h->nota }}</span>@endif
              </li>
            @endforeach
          </ul>
        </div>
      @endif

      @if ($lote->notas)
        <div class="mt-5 pt-4 border-t border-slate-100">
          <div class="text-xs uppercase tracking-wider text-slate-500 font-semibold mb-1">Notas</div>
          <p class="text-sm text-slate-700 whitespace-pre-line">{{ $lote->notas }}</p>
        </div>
      @endif
    </div>

    <!-- Etiqueta para imprimir / recortar -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
      <h3 class="font-semibold text-slate-800 mb-2">Etiquetas a imprimir</h3>
      <p class="text-xs text-slate-500 mb-4">
        Por defecto <span class="font-bold">{{ $lote->cantidad_cajas * \App\Support\Parametros::etiquetasPorCaja() }}</span> etiquetas
        ({{ $lote->cantidad_cajas }} {{ $lote->cantidad_cajas === 1 ? 'caja' : 'cajas' }} × {{ \App\Support\Parametros::etiquetasPorCaja() }}).
        Formato recomendado: <span class="font-bold">térmica 4 × 6″</span>, una etiqueta por página con QR grande.
      </p>

      {{-- Preview de UNA etiqueta: la del formato elegido abajo --}}
      @php
        $fechasEtiqueta = 'R' . $lote->fecha_recepcion->format('ym');
        if ($lote->fecha_vencimiento) {
            $fechasEtiqueta .= ' / V' . $lote->fecha_vencimiento->format('ym');
        }
      @endphp
      {{-- Térmica 4×6 (384 × 576 px) al 60%: misma plantilla que el PDF --}}
      <div id="preview_termica" class="border-2 border-dashed border-slate-300 rounded-lg p-4 mb-4">
        <div class="mx-auto border border-slate-800 bg-white overflow-hidden" style="width: 232px; height: 347px;">
          <iframe title="Vista previa de la etiqueta" scrolling="no" tabindex="-1"
                  style="width: 384px; height: 576px; border: 0; transform: scale(0.6); transform-origin: 0 0; pointer-events: none;"
                  srcdoc="{{ view('lotes._etiqueta_termica_preview', ['lote' => $lote, 'qrDataUri' => $qrDataUri])->render() }}"></iframe>
        </div>
      </div>
      <div id="preview_avery" class="border-2 border-dashed border-slate-300 rounded-lg p-4 mb-4" style="display:none">
        {{-- Replica a escala 3px = 1mm sobre la etiqueta de 67 x 25.39mm, para
             que las proporciones de tipografía y QR sean las del PDF y no las
             del ancho del panel. Sin truncate: si el nombre no cabe baja de
             línea, igual que dompdf. --}}
        <div class="mx-auto border border-slate-800 bg-white flex items-center overflow-hidden"
             style="width: 201px; height: 76px; padding: 4.5px 6px; gap: 6px;">
          <div class="shrink-0" style="width: 45px;">
            <img src="{{ $qrDataUri }}" alt="{{ $lote->codigo_barcode }}"
                 class="w-full aspect-square" style="image-rendering: pixelated;">
            <div class="rounded-full border border-slate-400"
                 style="height: 10px; margin-top: 3.5px; background-color: {{ $lote->producto->hex }};"></div>
          </div>
          <div class="flex-1 min-w-0">
            {{-- Bloque producto --}}
            <p class="leading-none">
              <span class="font-bold text-slate-900" style="font-size: 14px;">{{ $lote->producto->ral }}</span>
              @if ($lote->producto->nombre_ral_oficial)
                <span class="font-bold uppercase text-slate-800" style="font-size: 7px; margin-left: 4px;">{{ $lote->producto->nombre_ral_oficial }}</span>
              @endif
            </p>
            <p class="text-slate-700 leading-none" style="font-size: 12px; margin-top: 1px;">
              [{{ $lote->producto->textura?->nombre ?? '?' }} · {{ $lote->producto->brillo_pct }}%]
            </p>
            {{-- Bloque almacén, separado del de producto --}}
            <p class="font-mono font-bold leading-none" style="font-size: 12px; margin-top: 6px;">{{ $lote->codigo_barcode }}</p>
            <p class="text-slate-500 leading-none" style="font-size: 7px; margin-top: 2px;">{{ $fechasEtiqueta }}</p>
          </div>
        </div>
      </div>

      {{-- Form de generación del PDF --}}
      <form method="GET" action="{{ route('lotes.etiquetas', $lote) }}" target="_blank" class="space-y-3">
        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-500 font-semibold mb-1">
            Formato
          </label>
          <select name="formato" id="formato_etiqueta" autocomplete="off" class="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  onchange="document.getElementById('preview_termica').style.display = this.value === 'avery' ? 'none' : 'block'; document.getElementById('preview_avery').style.display = this.value === 'avery' ? 'block' : 'none'; document.getElementById('hoja_parcial_wrap').style.display = this.value === 'avery' ? 'block' : 'none'; if (this.value !== 'avery') { document.getElementById('hoja_parcial').checked = false; document.getElementById('desde_fila_wrap').style.display = 'none'; }">
            <option value="termica">Térmica 4 × 6″ (impresora de rollo, QR grande)</option>
            <option value="avery">Hoja carta 3 × 10 (etiquetas de 67 × 25 mm)</option>
          </select>
        </div>

        <div>
          <label class="block text-xs uppercase tracking-wider text-slate-500 font-semibold mb-1">
            ¿Cuántas etiquetas?
          </label>
          <input type="number" name="cantidad" min="1" max="300"
                 value="{{ $lote->cantidad_cajas * \App\Support\Parametros::etiquetasPorCaja() }}"
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg tabular-nums">
        </div>

        <div id="hoja_parcial_wrap" style="display:none">
          <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" id="hoja_parcial" onchange="document.getElementById('desde_fila_wrap').style.display = this.checked ? 'block' : 'none'">
            La hoja está parcialmente usada
          </label>
        </div>

        <div id="desde_fila_wrap" style="display:none">
          <label class="block text-xs uppercase tracking-wider text-slate-500 font-semibold mb-1">
            Empezar en la fila #
          </label>
          <select name="desde_fila" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            @for ($i = 1; $i <= 10; $i++)
              <option value="{{ $i }}">Fila {{ $i }} {{ $i === 1 ? '(hoja completa nueva)' : '' }}</option>
            @endfor
          </select>
          <p class="text-[11px] text-slate-400 mt-1">
            Mira la hoja: la primera fila vacía es donde empieza. La hoja tiene 10 filas, cada fila lleva 3 etiquetas.
          </p>
        </div>

        <button type="submit"
                class="w-full bg-slate-900 hover:bg-slate-800 text-white py-2.5 rounded-lg font-semibold">
          Generar PDF de etiquetas
        </button>
      </form>
    </div>
  </div>

  {{-- Historial de movimientos del lote --}}
  <div class="mt-6 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
      <div>
        <h3 class="font-semibold text-slate-800">Historial de movimientos</h3>
        <p class="text-xs text-slate-500 mt-0.5">Trazabilidad completa desde la recepción</p>
      </div>
      <span class="text-xs text-slate-500 tabular-nums">
        recepción + {{ $movimientos->count() }}
        {{ $movimientos->count() === 1 ? 'movimiento' : 'movimientos' }}
      </span>
    </div>

    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
        <tr>
          <th class="text-left px-5 py-3">Cuándo</th>
          <th class="text-left px-5 py-3">Evento</th>
          <th class="text-left px-5 py-3">Quién</th>
          <th class="text-right px-5 py-3">Δ Peso</th>
          <th class="text-right px-5 py-3">Stock resultante</th>
          <th class="text-left px-5 py-3">Detalle</th>
          <th class="text-right px-5 py-3"></th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        {{-- Fila 0: la recepción (origen del lote) --}}
        <tr class="bg-blue-50/50">
          <td class="px-5 py-3 text-slate-700 tabular-nums whitespace-nowrap">
            @fecha($lote->fecha_recepcion)
          </td>
          <td class="px-5 py-3 whitespace-nowrap">
            <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">
              📦 Recepción
            </span>
          </td>
          <td class="px-5 py-3">
            <div class="font-medium">{{ $lote->recepcionadoPor->nombre }}</div>
            <div class="text-xs text-slate-500">{{ ucfirst($lote->recepcionadoPor->rol) }}</div>
          </td>
          <td class="px-5 py-3 text-right whitespace-nowrap">
            <span class="font-semibold tabular-nums text-blue-700">
              +@kg($lote->peso_total_recepcionado_kg) kg
            </span>
          </td>
          <td class="px-5 py-3 text-right tabular-nums font-semibold text-slate-700">
            @kg($lote->peso_total_recepcionado_kg) kg
          </td>
          <td class="px-5 py-3 text-slate-600">
            {{ $lote->cantidad_cajas }} {{ $lote->cantidad_cajas === 1 ? 'caja' : 'cajas' }}
            @if ($lote->proveedor) · {{ $lote->proveedor }} @endif
            @if ($lote->factura) · Fact. {{ $lote->factura }} @endif
          </td>
          <td></td>
        </tr>

        {{-- Filas siguientes: movimientos en orden cronológico ASC --}}
        @php
          $stockAcumulado = (float) $lote->peso_total_recepcionado_kg;
        @endphp
        @foreach ($movimientos as $m)
          @php
            $delta = match ($m->tipo) {
              'salida'  => -1 * (float) $m->peso_kg,
              'retorno' => +1 * (float) $m->peso_kg,
              'ajuste'  => ((int) ($m->motivo_signo ?? -1)) * (float) $m->peso_kg,
              default   => 0.0,
            };

            // Un movimiento corregido no cuenta (misma regla que v_stock_lote);
            // cuenta el que lo reemplaza. Si lo sumáramos, el acumulado no cuadraría.
            $anulado    = $m->corregido_por_id !== null;
            $fueAnulado = $anulado
              && $m->correccion_tipo === 'ajuste'
              && abs((float) $m->correccion_peso) < 0.0005;
            $esAnulacion = $m->corrige_movimiento_id
              && $m->tipo === 'ajuste'
              && abs((float) $m->peso_kg) < 0.0005;

            if (! $anulado) {
              $stockAcumulado += $delta;
            }

            $tipoBadge = match ($m->tipo) {
              'salida'  => ['bg-red-100 text-red-800',       '↗ Salida'],
              'retorno' => ['bg-emerald-100 text-emerald-800','↘ Retorno'],
              'ajuste'  => ['bg-amber-100 text-amber-800',   '⚙ Ajuste'],
              default   => ['bg-slate-100 text-slate-600',   $m->tipo],
            };
            $signo = $delta < 0 ? '−' : '+';
            $pesoClase = $delta < 0 ? 'text-red-700' : 'text-emerald-700';
          @endphp
          <tr id="mov-{{ $m->id }}" class="{{ $m->anomalia ? 'bg-amber-50' : '' }} {{ $m->corregido_por_id ? 'opacity-60' : '' }}">
            <td class="px-5 py-3 text-slate-600 tabular-nums whitespace-nowrap">
              @fechaHora($m->created_at)
            </td>
            <td class="px-5 py-3 whitespace-nowrap">
              <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold {{ $tipoBadge[0] }}">
                {{ $tipoBadge[1] }}
              </span>
              @if ($m->corrige_movimiento_id)
                <a href="#mov-{{ $m->corrige_movimiento_id }}"
                   class="ml-1 inline-block px-2 py-0.5 rounded text-xs font-semibold bg-violet-100 text-violet-800 hover:bg-violet-200"
                   title="{{ $esAnulacion
                      ? "Anula el movimiento #{$m->corrige_movimiento_id}"
                      : "Reemplaza al movimiento #{$m->corrige_movimiento_id} con el peso verdadero" }}">{{ $esAnulacion ? '⊘ anula' : '↺ corrige' }} #{{ $m->corrige_movimiento_id }}</a>
              @endif
              @if ($anulado)
                <a href="#mov-{{ $m->corregido_por_id }}"
                   class="ml-1 inline-block px-2 py-0.5 rounded text-xs font-semibold bg-slate-200 text-slate-700 hover:bg-slate-300"
                   title="{{ $fueAnulado
                      ? "Anulado por el registro #{$m->corregido_por_id}: ya no cuenta"
                      : "Reemplazado por el registro #{$m->corregido_por_id}: ya no cuenta" }}">{{ $fueAnulado ? 'anulado' : 'reemplazado' }}</a>
              @endif
              @if ($m->anomalia)
                <span class="ml-1 inline-block px-2 py-0.5 rounded text-xs font-semibold bg-amber-200 text-amber-900"
                      title="Anomalía: {{ implode(' · ', \App\Support\Anomalias::etiquetas($m->tipo_anomalia)) ?: 'sin detalle' }}">⚠</span>
              @endif
            </td>
            <td class="px-5 py-3">
              @if ($m->usuario_nombre)
                <div class="font-medium">{{ $m->usuario_nombre }}</div>
                <div class="text-xs text-slate-500">{{ ucfirst($m->usuario_rol) }}</div>
              @else
                <span class="text-slate-400 italic">—</span>
              @endif
            </td>
            <td class="px-5 py-3 text-right whitespace-nowrap">
              <span class="font-semibold tabular-nums {{ $pesoClase }}">
                {{ $signo }}@kg(abs($delta)) kg
              </span>
              @if ($m->peso_manual)
                <div class="text-xs text-slate-400 italic">manual</div>
              @endif
            </td>
            <td class="px-5 py-3 text-right tabular-nums {{ $stockAcumulado < -0.001 ? 'text-red-700 font-bold' : 'text-slate-700' }}">
              @kg($stockAcumulado) kg
            </td>
            <td class="px-5 py-3 text-slate-600">
              @if ($m->motivo_descripcion)
                <div class="font-medium">{{ $m->motivo_descripcion }}</div>
              @endif
              @if ($m->nota_texto)
                <div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($m->nota_texto, 100) }}</div>
              @endif
              <x-movimiento-anomalias :m="$m" />
              @if (!$m->motivo_descripcion && !$m->nota_texto && !$m->tipo_anomalia && !$m->autorizacion_motivo)
                <span class="text-slate-300">—</span>
              @endif
            </td>
            <td class="px-5 py-3 text-right whitespace-nowrap">
              @if (!$m->corregido_por_id && !$m->corrige_movimiento_id)
                <a href="{{ route('movimientos.corregir', $m->id) }}"
                   class="text-amber-600 hover:underline text-xs">corregir</a>
              @endif
              @if (auth()->user()->esAdmin() && !$m->corregido_por_id)
                <form method="POST" action="{{ route('movimientos.destroy', $m->id) }}" class="inline ml-2"
                      onsubmit="var r=prompt('Razón del borrado de mov #{{ $m->id }} (min 10 caracteres):'); if(!r||r.length<10){alert('Razón muy corta.');return false;} this.querySelector('input[name=razon]').value=r; return confirm('¿Borrar definitivamente el movimiento #{{ $m->id }}?');">
                  @csrf @method('DELETE')
                  <input type="hidden" name="razon" value="">
                  <button type="submit" class="text-red-600 hover:underline text-xs">borrar</button>
                </form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>

      {{-- Pie con el stock actual --}}
      <tfoot class="bg-slate-50 border-t-2 border-slate-200">
        <tr>
          <td colspan="4" class="px-5 py-3 text-right text-xs uppercase tracking-wider text-slate-500 font-semibold">
            Stock actual (según vista v_stock_lote)
          </td>
          <td class="px-5 py-3 text-right tabular-nums font-bold text-emerald-700">
            @kg($lote->stock_kg) kg
          </td>
          <td colspan="2" class="px-5 py-3 text-xs text-slate-500">
            @php
              $diff = abs($lote->stock_kg - $stockAcumulado);
            @endphp
            @if ($diff > 0.001)
              <span class="text-amber-700" title="El stock calculado y el de la vista difieren — puede ser por movimientos pendientes de sync">
                ⚠ diff @kg($diff) kg
              </span>
            @else
              <span class="text-emerald-600">✓ cuadra</span>
            @endif
          </td>
        </tr>
      </tfoot>
    </table>
  </div>
@endsection
