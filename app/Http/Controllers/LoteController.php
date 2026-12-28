<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LoteController extends Controller
{
    /** Tope de etiquetas térmicas por PDF en la impresión de varios lotes. */
    private const MAX_ETIQUETAS_MASIVAS = 500;

    /** Encargado y admin pueden editar/borrar lotes. */
    private function autorizar(): void
    {
        if (! Auth::user()->puedeUsarPanel()) {
            abort(403, 'No tienes acceso.');
        }
    }

    /** Lista de lotes con su stock actual desde la vista. */
    public function index(): View
    {
        $lotes = DB::table('lotes')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')
            ->leftJoin('texturas', 'texturas.id', '=', 'productos.textura_id')
            ->leftJoin('ral_catalogo', 'ral_catalogo.codigo', '=', 'productos.ral')
            ->leftJoin('v_stock_lote', 'v_stock_lote.lote_id', '=', 'lotes.id')
            ->select(
                'lotes.id',
                'lotes.producto_id',
                'lotes.codigo_barcode',
                'lotes.fecha_recepcion',
                'lotes.fecha_vencimiento',
                'lotes.peso_total_recepcionado_kg',
                'lotes.cantidad_cajas',
                'lotes.proveedor',
                'lotes.propietario_externo',
                'lotes.propietario_nombre',
                'lotes.notas',
                'lotes.ubicacion',
                'productos.ral',
                DB::raw('texturas.nombre as textura'),
                'productos.brillo_pct',
                'productos.tipo_pintura', 'productos.acabado', 'productos.superficie',
                'productos.textura_tipo', 'productos.metalizado', 'productos.origen', 'productos.descripcion',
                'productos.hex_override',
                'ral_catalogo.hex as ral_hex',
                DB::raw('COALESCE(v_stock_lote.stock_kg, 0) as stock_kg'),
            )
            ->orderByDesc('lotes.fecha_recepcion')
            ->orderByDesc('lotes.id')
            ->get()
            ->map(function ($l) {
                $l->hex_resuelto = $l->hex_override ?: ($l->ral_hex ?: \App\Models\Producto::HEX_FALLBACK);
                return $l;
            });

        return view('lotes.index', compact('lotes'));
    }

    /** Formulario de recepción. */
    public function create(): View
    {
        $productos = Producto::with('textura', 'ralCatalogo')
            ->where('activo', true)
            ->orderBy('ral')
            ->get();

        return view('lotes.create', compact('productos'));
    }

    /** Notas y propietario externo: editables siempre, haya o no movimientos. */
    private const REGLAS_EXTRA = [
        'notas'               => ['nullable', 'string', 'max:2000'],
        'propietario_externo' => ['nullable'],
        'propietario_nombre'  => ['nullable', 'required_if_accepted:propietario_externo', 'string', 'max:120'],
    ];

    private const MENSAJES_EXTRA = [
        'propietario_nombre.required_if_accepted' => 'Si el lote es de un propietario externo, escribe su nombre.',
    ];

    /**
     * Cierra una caja que quedó "afuera" y nadie devolvió (p. ej. la última del lote, que se tiró
     * con sus etiquetas). Registra un retorno de 0 kg a nombre de quien la sacó, con la anomalía
     * caja_no_cerrada y una nota con quién la cerró desde el panel.
     */
    public function cerrarCaja(Request $request, Lote $lote): RedirectResponse
    {
        $this->autorizar();
        $codigo = (string) $request->input('usuario_codigo');
        $e = \App\Support\Cajas::estadoDeLote($lote->id);
        $caja = collect($e['fuera'])->firstWhere('usuario_codigo', $codigo);
        if (! $caja) {
            return back()->withErrors(['cajas' => 'Esa caja ya no figura como fuera (puede que ya se haya cerrado).']);
        }
        $duenio = \App\Models\Usuario::where('codigo_barcode', $codigo)->firstOrFail();

        \App\Models\Movimiento::create([
            'lote_id'       => $lote->id,
            'usuario_id'    => $duenio->id,
            'tipo'          => 'retorno',
            'peso_kg'       => 0,
            'peso_manual'   => true,
            'anomalia'      => true,
            'tipo_anomalia' => 'caja_no_cerrada',
            'nota_texto'    => 'Cerrada desde el panel por ' . Auth::user()->nombre . ': la caja se terminó y no se devolvió en la tablet.',
            'sync_uuid'     => (string) \Illuminate\Support\Str::uuid(),
            'device_id'     => 'panel-web',
        ]);

        return redirect()->route('lotes.show', $lote)
            ->with('flash', "Caja de {$duenio->nombre} cerrada (retorno de 0 kg).");
    }

    /** Deja constancia de un cambio de ubicación (de dónde, a dónde, quién). */
    public static function registrarUbicacion(int $loteId, ?string $desde, ?string $hasta, ?string $nota = null): void
    {
        DB::table('lote_ubicaciones')->insert([
            'lote_id' => $loteId, 'desde' => $desde, 'hasta' => $hasta,
            'usuario_id' => Auth::id(), 'nota' => $nota, 'created_at' => now(),
        ]);
    }

    private static function normalizarExtra(Request $request, array $data): array
    {
        $data['propietario_externo'] = $request->boolean('propietario_externo');
        if (! $data['propietario_externo']) $data['propietario_nombre'] = null;
        return $data;
    }

    /** Persiste el lote nuevo y genera su codigo_barcode definitivo. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'producto_id'                => ['required', 'exists:productos,id'],
            'fecha_recepcion'            => ['required', 'date'],
            'fecha_vencimiento'          => ['nullable', 'date'], // puede ser anterior a hoy o a la recepción (pintura ya vencida)
            'peso_total_recepcionado_kg' => ['required', 'numeric', 'min:0.001'],
            'peso_tara_unitario_kg'      => ['required', 'numeric', 'min:0'],
            'cantidad_cajas'             => ['required', 'integer', 'min:1'],
            'proveedor'                  => ['nullable', 'string', 'max:120'],
            'factura'                    => ['nullable', 'string', 'max:60'],
            'ubicacion'                  => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Support\Catalogo::opciones('ubicacion')))],
            ...self::REGLAS_EXTRA,
        ], self::MENSAJES_EXTRA + ['ubicacion.required' => 'Elige en qué estante y cara queda el lote.']);
        $data = self::normalizarExtra($request, $data);

        $lote = DB::transaction(function () use ($data) {
            $lote = Lote::create([
                ...$data,
                'origen'              => 'recepcion',
                'recepcionado_por_id' => Auth::id(),
                // placeholder único; se reemplaza con LOT-{id} apenas tengamos el id
                'codigo_barcode'      => 'TMP-' . uniqid(),
            ]);
            $lote->codigo_barcode = sprintf('LOT-%05d', $lote->id);
            $lote->save();
            self::registrarUbicacion($lote->id, null, $lote->ubicacion, 'Recepción');
            return $lote;
        });

        return redirect()
            ->route('lotes.show', $lote)
            ->with('flash', 'Lote registrado. Imprime las etiquetas y pégalas a las cajas.');
    }

    /** Detalle del lote + previsualización de etiqueta + historial de movimientos. */
    public function show(Lote $lote): View
    {
        $lote->load('producto.textura', 'producto.ralCatalogo', 'recepcionadoPor');

        $movimientos = DB::table('movimientos as m')
            ->leftJoin('usuarios', 'usuarios.id', '=', 'm.usuario_id')
            ->leftJoin('motivos_ajuste as ma', 'ma.id', '=', 'm.motivo_ajuste_id')
            ->leftJoin('usuarios as aut', 'aut.id', '=', 'm.autorizado_por_id')
            // existe otro movimiento que corrige a este?
            ->leftJoin('movimientos as corr', 'corr.corrige_movimiento_id', '=', 'm.id')
            ->where('m.lote_id', $lote->id)
            ->orderBy('m.id', 'asc') // cronológico ASC: recepción primero, último al final
            ->select(
                'm.id',
                'm.created_at',
                'm.tipo',
                'm.peso_kg',
                'm.peso_manual',
                'm.anomalia',
                'm.tipo_anomalia',
                'm.autorizacion_motivo',
                'aut.nombre as autorizador_nombre',
                'm.nota_texto',
                'm.corrige_movimiento_id',
                'usuarios.nombre as usuario_nombre',
                'usuarios.rol as usuario_rol',
                'ma.descripcion as motivo_descripcion',
                'ma.signo as motivo_signo',
                'corr.id as corregido_por_id',
                'corr.tipo as correccion_tipo',
                'corr.peso_kg as correccion_peso',
            )
            ->get();

        $ubicaciones = DB::table('lote_ubicaciones as h')
            ->leftJoin('usuarios as u', 'u.id', '=', 'h.usuario_id')
            ->where('h.lote_id', $lote->id)->orderByDesc('h.id')
            ->select('h.*', 'u.nombre as usuario_nombre')->get();

        return view('lotes.show', [
            'cajas'       => \App\Support\Cajas::estadoDeLote($lote->id),
            'ubicaciones' => $ubicaciones,
            'lote'        => $lote,
            'movimientos' => $movimientos,
            'qrDataUri'   => $this->qrDataUri($lote),
        ]);
    }

    /**
     * QR del lote como data URI. Vive acá y no inline en cada sitio para que la
     * muestra de la pantalla del lote y el PDF real no se desincronicen: si el
     * nivel de corrección o el tamaño de módulo cambian, cambian en los dos.
     *
     * Corrección H (30% de tolerancia a daño) porque las cajas viven en planta
     * con polvo. Con un payload corto como "LOT-00001" el QR sigue siendo
     * versión 1 (21x21 módulos) incluso con H.
     */
    private function qrDataUri(Lote $lote, int $pxModulo = 12): string
    {
        $b64 = (new \Milon\Barcode\DNS2D())->getBarcodePNG(
            $lote->codigo_barcode,
            'QRCODE,H',
            $pxModulo,    // px por módulo
            $pxModulo,
            [0, 0, 0]
        );

        return 'data:image/png;base64,' . $b64;
    }

    /**
     * Formulario de edición. Algunos campos quedan read-only si el lote
     * ya tiene movimientos asociados (no se puede cambiar el peso recibido
     * sin romper el cálculo de stock — para eso están los ajustes).
     */
    public function edit(Lote $lote): View
    {
        $this->autorizar();

        $productos = Producto::with('textura', 'ralCatalogo')->where('activo', true)->orderBy('ral')->get();
        $cantMovimientos = $lote->movimientos()->count();
        $sinMovimientos = $cantMovimientos === 0;

        return view('lotes.edit', compact('lote', 'productos', 'cantMovimientos', 'sinMovimientos'));
    }

    /**
     * Actualiza un lote. Si tiene movimientos, solo permite modificar
     * los campos "blandos" (proveedor, factura, fecha_vencimiento).
     * Si no tiene movimientos, permite editar todo excepto codigo_barcode.
     */
    public function update(Request $request, Lote $lote): RedirectResponse
    {
        $this->autorizar();

        $tieneMovimientos = $lote->movimientos()->exists();

        $rules = [
            'proveedor'         => ['nullable', 'string', 'max:120'],
            'factura'           => ['nullable', 'string', 'max:60'],
            'fecha_vencimiento' => ['nullable', 'date'],
            'ubicacion'         => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Support\Catalogo::opciones('ubicacion')))],
            ...self::REGLAS_EXTRA,
        ];

        if (! $tieneMovimientos) {
            $rules = array_merge($rules, [
                'producto_id'                => ['required', 'exists:productos,id'],
                'fecha_recepcion'            => ['required', 'date'],
                'peso_total_recepcionado_kg' => ['required', 'numeric', 'min:0.001'],
                'peso_tara_unitario_kg'      => ['required', 'numeric', 'min:0'],
                'cantidad_cajas'             => ['required', 'integer', 'min:1'],
            ]);
        }

        $data = self::normalizarExtra($request, $request->validate($rules, self::MENSAJES_EXTRA));
        $ubicAntes = $lote->ubicacion;
        $lote->update($data);
        if (array_key_exists('ubicacion', $data) && $data['ubicacion'] !== $ubicAntes) {
            self::registrarUbicacion($lote->id, $ubicAntes, $data['ubicacion'], 'Editar lote');
        }

        return redirect()
            ->route('lotes.show', $lote)
            ->with('flash', 'Lote actualizado.');
    }

    /**
     * Genera un PDF con las etiquetas del lote.
     *
     * Dos formatos:
     *   - termica (default): una etiqueta grande por página en rollo térmico
     *                        de 4×6 pulgadas (Labeer Y43). QR grande.
     *   - avery            : hoja carta 3×10, etiquetas chicas de 67×25 mm.
     *
     * Parámetros de query:
     *   - formato    (string, opcional): "termica" | "avery". Default: termica.
     *   - cantidad   (int, opcional): total de etiquetas a imprimir.
     *                Default: cantidad_cajas * parámetro etiquetas.por_caja (3).
     *   - desde_fila (int 1-10, opcional): SOLO formato avery. Si la hoja física
     *                tiene las primeras N-1 filas ya usadas, empezamos a pintar
     *                en la fila N. Default: 1.
     */
    public function etiquetasPdf(Request $request, Lote $lote)
    {
        $this->autorizar();

        $defaultCantidad = $lote->cantidad_cajas * \App\Support\Parametros::etiquetasPorCaja();
        $params = $request->validate([
            'formato'    => ['nullable', \Illuminate\Validation\Rule::in(['termica', 'avery'])],
            'cantidad'   => ['nullable', 'integer', 'min:1', 'max:300'],
            'desde_fila' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $formato    = $params['formato']    ?? 'termica';
        $cantidad   = $params['cantidad']   ?? $defaultCantidad;
        $desdeFila  = $params['desde_fila'] ?? 1;

        $lote->load('producto.textura', 'producto.ralCatalogo');

        // Formato térmico 4×6: una etiqueta grande por página, QR dominante.
        // El QR se genera con más px por módulo para que salga nítido al
        // imprimirlo a ~78 mm en la impresora térmica.
        if ($formato === 'termica') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('lotes.etiquetas_termica_pdf', [
                'lote'      => $lote,
                'cantidad'  => $cantidad,
                'qrDataUri' => $this->qrDataUri($lote, 30),
            ])->setPaper([0, 0, 288, 432]);   // 4×6 pulgadas = 288×432 pt

            return $pdf->stream("etiquetas-{$lote->codigo_barcode}.pdf");
        }

        // Construimos las posiciones (offset_top, offset_left, en mm) de cada
        // etiqueta en la página. Cada hoja: 3 cols x 10 rows. Primera hoja
        // empieza en la fila $desdeFila; las siguientes en fila 1.
        $hojas       = [];
        $pintadas    = 0;
        $primeraHoja = true;

        while ($pintadas < $cantidad) {
            $startRow = $primeraHoja ? $desdeFila : 1;
            $hojaActual = [];
            for ($row = $startRow; $row <= 10 && $pintadas < $cantidad; $row++) {
                for ($col = 1; $col <= 3 && $pintadas < $cantidad; $col++) {
                    $hojaActual[] = ['row' => $row, 'col' => $col];
                    $pintadas++;
                }
            }
            $hojas[] = $hojaActual;
            $primeraHoja = false;
        }

        // El QR lleva dentro el mismo codigo_barcode de siempre: la tablet lo
        // recibe como texto del escáner y detecta el prefijo "LOT-".
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('lotes.etiquetas_pdf', [
            'lote'      => $lote,
            'hojas'     => $hojas,
            'qrDataUri' => $this->qrDataUri($lote),
        ])->setPaper('letter', 'portrait');

        return $pdf->stream("etiquetas-{$lote->codigo_barcode}.pdf");
    }

    /**
     * Pantalla para generar etiquetas térmicas 4×6 de VARIOS lotes a la vez:
     * se marcan los lotes y sale una sola impresión, con una etiqueta por caja
     * (la cantidad se puede cambiar en cada fila).
     */
    public function etiquetasMasivas(Request $request): View
    {
        $this->autorizar();

        // Agrupados por ubicación (sin ubicación al final) para poder marcar e
        // imprimir de una vez todos los lotes de un mismo estante.
        $lotes = Lote::query()
            ->with('producto.textura', 'producto.ralCatalogo')
            ->orderByRaw("(ubicacion is null or ubicacion = '') asc")
            ->orderBy('ubicacion')
            ->orderByDesc('fecha_recepcion')
            ->orderByDesc('id')
            ->get();

        $ubicaciones = \App\Support\Catalogo::opciones('ubicacion');

        return view('lotes.etiquetas_masivas', [
            'lotes'       => $lotes,
            'ubicaciones' => $ubicaciones,
            'maximo'      => self::MAX_ETIQUETAS_MASIVAS,
        ]);
    }

    /**
     * PDF térmico 4×6 de varios lotes, con las copias pedidas de cada uno
     * (la pantalla propone una por caja).
     *
     * Recibe ?sel=12-3.45-1 (idLote-cantidad separados por punto), en el orden
     * de la pantalla. Va compacto para que quepan cientos de lotes en la URL.
     */
    public function etiquetasMasivasPdf(Request $request)
    {
        $this->autorizar();

        $params = $request->validate([
            'sel' => ['required', 'string', 'regex:/^\d{1,9}-\d{1,3}(\.\d{1,9}-\d{1,3})*$/'],
        ], [
            'sel.required' => 'Selecciona al menos un lote.',
            'sel.regex'    => 'La selección de etiquetas no es válida.',
        ]);

        $cantidades = [];
        foreach (explode('.', $params['sel']) as $par) {
            [$id, $n] = array_map('intval', explode('-', $par));
            if ($n > 0) {
                $cantidades[$id] = $n;
            }
        }

        $total = array_sum($cantidades);
        if ($total < 1 || $total > self::MAX_ETIQUETAS_MASIVAS) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'sel' => 'Se pueden imprimir entre 1 y ' . self::MAX_ETIQUETAS_MASIVAS . " etiquetas por vez (pediste {$total}).",
            ]);
        }

        // Cargamos en bloque y luego reordenamos según el orden de selección.
        $porId = Lote::query()
            ->with('producto.textura', 'producto.ralCatalogo')
            ->whereIn('id', array_keys($cantidades))
            ->get()
            ->keyBy('id');

        abort_if($porId->isEmpty(), 404);

        $etiquetas = [];
        foreach ($cantidades as $id => $n) {
            $lote = $porId->get($id);
            if (! $lote) {
                continue;
            }
            $etiqueta = ['lote' => $lote, 'qr' => $this->qrDataUri($lote, 30)];
            array_push($etiquetas, ...array_fill(0, $n, $etiqueta));
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('lotes.etiquetas_termica_masivo_pdf', [
            'etiquetas' => $etiquetas,
        ])->setPaper([0, 0, 288, 432]);   // 4×6 pulgadas = 288×432 pt

        $nombre = $porId->count() === 1
            ? "etiquetas-{$etiquetas[0]['lote']->codigo_barcode}.pdf"
            : "etiquetas-{$porId->count()}-lotes.pdf";

        return $pdf->stream($nombre);
    }

    /**
     * Solo permite borrar si el lote NO tiene movimientos asociados.
     * Si los tiene, hay que corregir con ajustes en lugar de borrar
     * para no romper el historial de auditoría.
     */
    public function destroy(Lote $lote): RedirectResponse
    {
        $this->autorizar();

        $cant = $lote->movimientos()->count();
        if ($cant > 0) {
            return back()->withErrors([
                'destroy' => "No puedo borrar el lote {$lote->codigo_barcode}: tiene {$cant} movimiento(s). "
                    . "Para corregir errores, usa ajustes compensatorios o borra primero los movimientos."
            ]);
        }

        $codigo = $lote->codigo_barcode;
        $lote->delete();

        return redirect()
            ->route('lotes.index')
            ->with('flash', "Lote {$codigo} eliminado.");
    }
}
