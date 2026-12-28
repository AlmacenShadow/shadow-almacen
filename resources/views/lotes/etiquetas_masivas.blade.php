@extends('layouts.panel')
@section('title', 'Imprimir etiquetas')

@section('content')
  <div class="flex items-center justify-between mb-5">
    <div>
      <h2 class="text-2xl font-bold text-slate-900">Imprimir etiquetas 4×6</h2>
      <p class="text-sm text-slate-500">
        Marca los lotes y genera una sola impresión con <span class="font-semibold">una etiqueta por caja</span>
        (impresora térmica de rollo). Cambia la cantidad en cada fila si necesitas más o menos.
      </p>
    </div>
    <a href="{{ route('lotes.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← volver a lotes</a>
  </div>

  @if ($errors->has('sel'))
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4 text-sm">{{ $errors->first('sel') }}</div>
  @endif

  <form method="GET" action="{{ route('lotes.etiquetas-masivas.pdf') }}" target="_blank"
        id="form-etiquetas" class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">

    <input type="hidden" name="sel" id="sel">

    {{-- Barra de acciones: buscar + seleccionar + generar --}}
    <div class="flex flex-wrap items-center gap-3 p-4 border-b border-slate-200 bg-slate-50">
      <input type="text" id="buscar-lote" placeholder="Buscar por código, color, producto…"
             class="flex-1 min-w-[220px] px-3 py-2 border border-slate-300 rounded-lg text-sm">
      <select id="filtro-ubicacion"
              class="px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
        <option value="">Todas las ubicaciones</option>
        @foreach ($ubicaciones as $clave => $nombre)
          <option value="{{ $clave }}">{{ $nombre }}</option>
        @endforeach
        <option value="__sin__">Sin ubicación</option>
      </select>
      <div class="flex items-center gap-2 text-sm">
        <button type="button" id="sel-todos" class="px-3 py-2 border border-slate-300 rounded-lg hover:bg-white">Seleccionar todos</button>
        <button type="button" id="sel-ninguno" class="px-3 py-2 border border-slate-300 rounded-lg hover:bg-white">Ninguno</button>
      </div>
      <button type="submit" id="btn-generar"
              class="bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 rounded-lg font-semibold disabled:opacity-40"
              disabled>
        Generar PDF (<span id="cuenta">0 etiquetas</span>)
      </button>
      <p id="aviso-maximo" hidden class="w-full text-sm text-red-700">
        Máximo {{ $maximo }} etiquetas por impresión: desmarca lotes o baja cantidades.
      </p>
    </div>

    @if ($lotes->isEmpty())
      <div class="p-12 text-center text-slate-500">
        <p class="text-lg">Aún no hay lotes registrados.</p>
        <p class="text-sm mt-2">Empieza con una <a href="{{ route('lotes.create') }}" class="text-amber-600 underline">nueva recepción</a>.</p>
      </div>
    @else
      <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
          <tr>
            <th class="px-4 py-3 w-10"></th>
            <th class="px-3 py-3 w-10"></th>
            <th class="text-left px-4 py-3">Código</th>
            <th class="text-left px-4 py-3">Producto</th>
            <th class="text-left px-4 py-3">Ubicación</th>
            <th class="text-right px-4 py-3">Cajas</th>
            <th class="text-center px-4 py-3">Etiquetas</th>
            <th class="text-right px-4 py-3">Recepción</th>
            <th class="text-right px-4 py-3">Vence</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @foreach ($lotes as $l)
            @php
              $ubicNombre = \App\Support\Catalogo::nombre('ubicacion', $l->ubicacion);
              $busca = trim(
                $l->codigo_barcode . ' ' . $l->producto->ral . ' ' .
                ($l->producto->nombre_ral_oficial ?? '') . ' ' .
                ($l->producto->descripcion ?? '') . ' ' .
                ($l->producto->marca ?? '') . ' ' .
                ($ubicNombre ?? '')
              );
            @endphp
            <tr class="fila-lote hover:bg-amber-50"
                data-busca="{{ \Illuminate\Support\Str::lower($busca) }}"
                data-ubic="{{ $l->ubicacion ?: '__sin__' }}">
              <td class="px-4 py-2">
                <input type="checkbox" value="{{ $l->id }}" autocomplete="off" aria-label="Imprimir {{ $l->codigo_barcode }}"
                       class="chk-lote w-4 h-4 align-middle">
              </td>
              <td class="px-3 py-2">
                <span class="block w-7 h-7 rounded border border-slate-300 shadow-sm"
                      style="background-color: {{ $l->producto->hex }}"
                      title="{{ $l->producto->hex }}"></span>
              </td>
              <td class="px-4 py-3 font-mono whitespace-nowrap">
                {{ $l->codigo_barcode }}
                @if ($l->propietario_externo)
                  <x-propietario-alerta :nombre="$l->propietario_nombre" class="w-4 h-4 ml-1" />
                @endif
              </td>
              <td class="px-4 py-3">
                <x-producto-resumen :p="$l->producto" />
                @if ($l->producto->descripcion)
                  <div class="text-xs text-slate-500 mt-0.5">{{ $l->producto->descripcion }}</div>
                @endif
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                @if ($ubicNombre)
                  <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $ubicNombre }}</span>
                @else
                  <span class="text-slate-400">— sin ubicación</span>
                @endif
              </td>
              <td class="px-4 py-3 text-right tabular-nums text-slate-500">{{ $l->cantidad_cajas }}</td>
              <td class="px-4 py-2">
                <div class="mx-auto w-20 flex items-stretch border border-slate-300 rounded-lg bg-white overflow-hidden focus-within:ring-2 focus-within:ring-amber-400">
                  <input type="text" inputmode="numeric" maxlength="3" autocomplete="off"
                         value="{{ max(1, $l->cantidad_cajas) }}" data-defecto="{{ max(1, $l->cantidad_cajas) }}"
                         aria-label="Etiquetas de {{ $l->codigo_barcode }}"
                         class="cant-lote flex-1 min-w-0 py-1.5 text-center font-semibold tabular-nums focus:outline-none">
                  <div class="flex flex-col border-l border-slate-300 w-7 text-[0.6rem] text-slate-600 select-none">
                    <button type="button" tabindex="-1" data-paso="1" aria-label="Una más" class="flex-1 hover:bg-amber-100">▲</button>
                    <button type="button" tabindex="-1" data-paso="-1" aria-label="Una menos" class="flex-1 border-t border-slate-300 hover:bg-amber-100">▼</button>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3 text-right tabular-nums">@fecha($l->fecha_recepcion)</td>
              <td class="px-4 py-3 text-right tabular-nums text-slate-500">
                <x-vencimiento :fecha="$l->fecha_vencimiento" detalle />
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </form>

  <script>
    (function () {
      const form    = document.getElementById('form-etiquetas');
      if (!form) return;
      const chks    = Array.from(form.querySelectorAll('.chk-lote'));
      const cuenta  = document.getElementById('cuenta');
      const btn     = document.getElementById('btn-generar');
      const buscar  = document.getElementById('buscar-lote');
      const filtroU = document.getElementById('filtro-ubicacion');
      const filas   = Array.from(form.querySelectorAll('.fila-lote'));

      function visibles() {
        return chks.filter(c => c.closest('tr').style.display !== 'none');
      }
      const MAXIMO  = {{ $maximo }};
      const sel     = document.getElementById('sel');
      const aviso   = document.getElementById('aviso-maximo');
      const campo   = (c) => c.closest('tr').querySelector('.cant-lote');
      const numero  = (i) => Math.min(999, Math.max(1, parseInt(i.value, 10) || 1));

      function refrescar() {
        const marcados = chks.filter(c => c.checked);
        const total = marcados.reduce((s, c) => s + numero(campo(c)), 0);
        cuenta.textContent = marcados.length
          ? `${total} ${total === 1 ? 'etiqueta' : 'etiquetas'} · ${marcados.length} ${marcados.length === 1 ? 'lote' : 'lotes'}`
          : '0 etiquetas';
        aviso.hidden = total <= MAXIMO;
        btn.disabled = total === 0 || total > MAXIMO;
        sel.value = marcados.map(c => `${c.value}-${numero(campo(c))}`).join('.');
      }
      chks.forEach(c => c.addEventListener('change', refrescar));

      // Cantidad de etiquetas: arranca en las cajas del lote; ▲ ▼ o escribir
      form.querySelectorAll('.cant-lote').forEach(i => {
        i.addEventListener('focus', () => i.select());
        i.addEventListener('input', () => { i.value = i.value.replace(/\D/g, ''); refrescar(); });
        i.addEventListener('blur', () => { if (!parseInt(i.value, 10)) i.value = i.dataset.defecto; refrescar(); });
        i.addEventListener('keydown', (e) => {
          if (e.key === 'Enter') { e.preventDefault(); i.blur(); }
          else if (e.key === 'ArrowUp' || e.key === 'ArrowDown') { e.preventDefault(); paso(i, e.key === 'ArrowUp' ? 1 : -1); }
        });
      });
      function paso(i, d) {
        i.value = Math.min(999, Math.max(1, numero(i) + d));
        refrescar();
      }
      form.querySelectorAll('[data-paso]').forEach(b => b.addEventListener('click', () =>
        paso(b.closest('td').querySelector('.cant-lote'), Number(b.dataset.paso))));

      document.getElementById('sel-todos').addEventListener('click', () => {
        visibles().forEach(c => c.checked = true);
        refrescar();
      });
      document.getElementById('sel-ninguno').addEventListener('click', () => {
        chks.forEach(c => c.checked = false);
        refrescar();
      });

      function aplicarFiltros() {
        const q = buscar.value.trim().toLowerCase();
        const u = filtroU.value;
        filas.forEach(tr => {
          const hitTexto = !q || (tr.dataset.busca || '').includes(q);
          const hitUbic  = !u || tr.dataset.ubic === u;
          tr.style.display = (hitTexto && hitUbic) ? '' : 'none';
        });
        refrescar();
      }
      buscar.addEventListener('input', aplicarFiltros);
      filtroU.addEventListener('change', aplicarFiltros);

      // Evita abrir una pestaña en blanco si no hay nada marcado.
      form.addEventListener('submit', (e) => {
        refrescar();
        if (btn.disabled) e.preventDefault();
      });

      refrescar();
    })();
  </script>
@endsection
