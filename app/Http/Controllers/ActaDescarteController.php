<?php

namespace App\Http\Controllers;

use App\Models\ActaDescarte;
use App\Models\ActaDescarteDetalle;
use App\Models\Dispositivo;
use App\Models\FirmanteActaDescarte;
use App\Models\Mobiliario;
use App\Support\NumeroALetras;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ActaDescarteController extends Controller
{
    /**
     * Listado e historial de Actas de Descarte (visible para todos los usuarios autenticados).
     */
    public function index(Request $request): View
    {
        $query = ActaDescarte::query()
            ->with([
                'creadoPor:id,name',
                'anuladaPor:id,name',
                'pdfFirmadoSubidoPor:id,name',
                'pdfFirmadoActualizadoPor:id,name',
                'detalles.dispositivo',
                'detalles.mobiliario',
            ]);

        if ($request->filled('buscar')) {
            $termino = addcslashes(trim((string) $request->input('buscar')), '%_\\');
            $query->where(function (Builder $q) use ($termino): void {
                $q->where('codigo', 'like', "%{$termino}%")
                    ->orWhere('motivo', 'like', "%{$termino}%")
                    ->orWhere('firmante_1_nombre', 'like', "%{$termino}%")
                    ->orWhere('firmante_2_nombre', 'like', "%{$termino}%")
                    ->orWhere('firmante_3_nombre', 'like', "%{$termino}%")
                    ->orWhereHas('detalles', function (Builder $dq) use ($termino): void {
                        $dq->whereHas('dispositivo', fn (Builder $sub) => $sub->withTrashed()->where(function (Builder $s) use ($termino): void {
                            $s->where('etiqueta', 'like', "%{$termino}%")
                                ->orWhere('nombre', 'like', "%{$termino}%")
                                ->orWhere('n_serie', 'like', "%{$termino}%");
                        }))->orWhereHas('mobiliario', fn (Builder $sub) => $sub->withTrashed()->where(function (Builder $s) use ($termino): void {
                            $s->where('etiqueta', 'like', "%{$termino}%")
                                ->orWhere('nombre', 'like', "%{$termino}%");
                        }));
                    });
            });
        }

        if ($request->filled('estado') && in_array($request->input('estado'), [ActaDescarte::ESTADO_ACTIVA, ActaDescarte::ESTADO_ANULADA], true)) {
            $query->where('estado', (string) $request->input('estado'));
        }

        if ($request->filled('firma')) {
            if ($request->input('firma') === 'firmada') {
                $query->whereNotNull('ruta_pdf_firmado');
            } elseif ($request->input('firma') === 'pendiente') {
                $query->whereNull('ruta_pdf_firmado')->where('estado', ActaDescarte::ESTADO_ACTIVA);
            }
        }

        if ($request->filled('tipo') && in_array($request->input('tipo'), [ActaDescarte::TIPO_DISPOSITIVOS, ActaDescarte::TIPO_MOBILIARIO, ActaDescarte::TIPO_MIXTO], true)) {
            $query->where('tipo_contenido', (string) $request->input('tipo'));
        }

        $actas = $query->latest('id')->paginate(15)->withQueryString();
        $firmantes = FirmanteActaDescarte::obtenerConfiguracion();

        $pendientesDispositivos = Dispositivo::onlyTrashed()
            ->whereDoesntHave('actaDescarteDetalles', fn (Builder $q) => $q->whereHas('actaDescarte', fn (Builder $aq) => $aq->where('estado', ActaDescarte::ESTADO_ACTIVA)))
            ->count();

        $pendientesMobiliario = Mobiliario::onlyTrashed()
            ->whereDoesntHave('actaDescarteDetalles', fn (Builder $q) => $q->whereHas('actaDescarte', fn (Builder $aq) => $aq->where('estado', ActaDescarte::ESTADO_ACTIVA)))
            ->count();

        $hayFiltros = $request->filled('buscar') || $request->filled('estado') || $request->filled('firma') || $request->filled('tipo');

        return view('actas_descarte.index', compact(
            'actas',
            'firmantes',
            'pendientesDispositivos',
            'pendientesMobiliario',
            'hayFiltros'
        ));
    }

    /**
     * Pantalla de creación de nueva Acta de Descarte con selección reactiva estilo Etiquetas (Admin / Superadmin).
     */
    public function create(Request $request): View
    {
        Gate::authorize('admin');

        $dispositivos = Dispositivo::onlyTrashed()
            ->whereDoesntHave('actaDescarteDetalles', fn (Builder $q) => $q->whereHas('actaDescarte', fn (Builder $aq) => $aq->where('estado', ActaDescarte::ESTADO_ACTIVA)))
            ->latest('deleted_at')
            ->orderByDesc('id')
            ->get(['id', 'etiqueta', 'nombre', 'tipo', 'marca', 'modelo', 'n_serie', 'ubicacion', 'motivo_baja', 'especificaciones', 'deleted_at']);

        $mobiliarios = Mobiliario::onlyTrashed()
            ->whereDoesntHave('actaDescarteDetalles', fn (Builder $q) => $q->whereHas('actaDescarte', fn (Builder $aq) => $aq->where('estado', ActaDescarte::ESTADO_ACTIVA)))
            ->latest('deleted_at')
            ->orderByDesc('id')
            ->get(['id', 'etiqueta', 'nombre', 'tipo', 'ubicacion', 'motivo_baja', 'deleted_at']);

        $bienes = [];
        $tiposDisponibles = [];
        $sedesDisponibles = [];

        foreach ($dispositivos as $d) {
            if ($d->tipo) {
                $tiposDisponibles[$d->tipo] = true;
            }
            if ($d->ubicacion) {
                $sedesDisponibles[$d->ubicacion] = true;
            }

            $bienes[] = [
                'key' => 'dispositivo:'.$d->id,
                'categoria' => 'dispositivo',
                'id' => (int) $d->id,
                'etiqueta' => (string) ($d->etiqueta ?? 'S/E'),
                'nombre' => (string) $d->nombre,
                'tipo' => (string) $d->tipo,
                'marca' => (string) ($d->marca ?? ''),
                'modelo' => (string) ($d->modelo ?? ''),
                'n_serie' => (string) ($d->n_serie ?? 'Sin serie'),
                'ubicacion' => (string) ($d->ubicacion ?? ''),
                'fecha_baja' => $d->deleted_at?->format('d/m/Y') ?? 'N/A',
                'fecha_baja_ts' => $d->deleted_at?->getTimestamp() ?? 0,
                'motivo_baja' => (string) ($d->motivo_baja ?? ''),
                'observacion_default' => '',
            ];
        }

        foreach ($mobiliarios as $m) {
            if ($m->tipo) {
                $tiposDisponibles[$m->tipo] = true;
            }
            if ($m->ubicacion) {
                $sedesDisponibles[$m->ubicacion] = true;
            }

            $bienes[] = [
                'key' => 'mobiliario:'.$m->id,
                'categoria' => 'mobiliario',
                'id' => (int) $m->id,
                'etiqueta' => (string) ($m->etiqueta ?? 'S/E'),
                'nombre' => (string) $m->nombre,
                'tipo' => (string) $m->tipo,
                'marca' => '',
                'modelo' => '',
                'n_serie' => '',
                'ubicacion' => (string) ($m->ubicacion ?? ''),
                'fecha_baja' => $m->deleted_at?->format('d/m/Y') ?? 'N/A',
                'fecha_baja_ts' => $m->deleted_at?->getTimestamp() ?? 0,
                'motivo_baja' => (string) ($m->motivo_baja ?? ''),
                'observacion_default' => '',
            ];
        }

        // Orden global del más reciente al más viejo
        usort($bienes, static fn (array $a, array $b): int => $b['fecha_baja_ts'] <=> $a['fecha_baja_ts']);

        $tipos = array_keys($tiposDisponibles);
        natcasesort($tipos);
        $tipos = array_values($tipos);

        $sedes = array_keys($sedesDisponibles);
        natcasesort($sedes);
        $sedes = array_values($sedes);

        $firmantes = FirmanteActaDescarte::obtenerConfiguracion();
        $categoriaInicial = in_array($request->query('categoria'), ['dispositivo', 'mobiliario'], true)
            ? (string) $request->query('categoria')
            : 'todos';

        return view('actas_descarte.create', compact(
            'bienes',
            'tipos',
            'sedes',
            'firmantes',
            'categoriaInicial'
        ));
    }

    /**
     * Guardar y emitir una nueva Acta de Descarte (Admin / Superadmin).
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        $validated = $request->validate([
            'ciudad' => ['required', 'string', 'max:100'],
            'fecha_acta' => ['required', 'date'],
            'motivo' => ['required', 'string', 'min:5', 'max:2000'],
            'disposiciones' => ['nullable', 'string', 'max:2000'],
            'firmante_1_nombre' => ['required', 'string', 'max:150'],
            'firmante_1_cargo' => ['required', 'string', 'max:150'],
            'firmante_2_nombre' => ['required', 'string', 'max:150'],
            'firmante_2_cargo' => ['required', 'string', 'max:150'],
            'firmante_3_nombre' => ['required', 'string', 'max:150'],
            'firmante_3_cargo' => ['required', 'string', 'max:150'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.categoria' => ['required', 'string', 'in:dispositivo,mobiliario'],
            'items.*.id' => ['required', 'integer', 'min:1'],
            'items.*.observacion' => ['nullable', 'string', 'max:255'],
        ], [
            'items.required' => 'Debés seleccionar al menos un bien dado de baja para generar el acta.',
            'items.min' => 'Debés seleccionar al menos un bien dado de baja para generar el acta.',
            'motivo.required' => 'El motivo de la descarga es obligatorio.',
            'firmante_1_nombre.required' => 'El nombre del primer firmante es obligatorio.',
            'firmante_2_nombre.required' => 'El nombre del segundo firmante es obligatorio.',
            'firmante_3_nombre.required' => 'El nombre del tercer firmante es obligatorio.',
        ]);

        // Deduplicar selección por categoria:id preservando orden
        $itemsLimpios = [];
        $dispIds = [];
        $mobIds = [];

        foreach ($validated['items'] as $fila) {
            $cat = (string) $fila['categoria'];
            $id = (int) $fila['id'];
            $clave = "{$cat}:{$id}";
            if (isset($itemsLimpios[$clave])) {
                continue;
            }
            $itemsLimpios[$clave] = [
                'categoria' => $cat,
                'id' => $id,
                'observacion' => trim((string) ($fila['observacion'] ?? '')) ?: null,
            ];
            if ($cat === 'dispositivo') {
                $dispIds[] = $id;
            } else {
                $mobIds[] = $id;
            }
        }

        return DB::transaction(function () use ($validated, $itemsLimpios, $dispIds, $mobIds): RedirectResponse {
            // Bloquear y verificar que todos estén en bajas y sin otra acta activa
            if (! empty($dispIds)) {
                $encontrados = Dispositivo::onlyTrashed()->whereIn('id', $dispIds)->lockForUpdate()->pluck('id')->all();
                if (count($encontrados) !== count($dispIds)) {
                    return redirect()->back()->withInput()
                        ->with('error', 'Uno o más dispositivos seleccionados ya no se encuentran en el Archivo de Bajas.');
                }

                $yaEnActa = ActaDescarteDetalle::query()
                    ->whereIn('dispositivo_id', $dispIds)
                    ->whereHas('actaDescarte', fn (Builder $q) => $q->where('estado', ActaDescarte::ESTADO_ACTIVA))
                    ->exists();
                if ($yaEnActa) {
                    return redirect()->back()->withInput()
                        ->with('error', 'Uno o más dispositivos seleccionados ya pertenecen a otra Acta de Descarte activa.');
                }
            }

            if (! empty($mobIds)) {
                $encontrados = Mobiliario::onlyTrashed()->whereIn('id', $mobIds)->lockForUpdate()->pluck('id')->all();
                if (count($encontrados) !== count($mobIds)) {
                    return redirect()->back()->withInput()
                        ->with('error', 'Uno o más muebles seleccionados ya no se encuentran en el Archivo de Bajas.');
                }

                $yaEnActa = ActaDescarteDetalle::query()
                    ->whereIn('mobiliario_id', $mobIds)
                    ->whereHas('actaDescarte', fn (Builder $q) => $q->where('estado', ActaDescarte::ESTADO_ACTIVA))
                    ->exists();
                if ($yaEnActa) {
                    return redirect()->back()->withInput()
                        ->with('error', 'Uno o más muebles seleccionados ya pertenecen a otra Acta de Descarte activa.');
                }
            }

            $tipoContenido = (! empty($dispIds) && ! empty($mobIds))
                ? ActaDescarte::TIPO_MIXTO
                : (! empty($dispIds) ? ActaDescarte::TIPO_DISPOSITIVOS : ActaDescarte::TIPO_MOBILIARIO);

            $anio = (int) Carbon::parse($validated['fecha_acta'])->format('Y');
            $codigo = ActaDescarte::generarSiguienteCodigo($anio);

            $acta = ActaDescarte::create([
                'codigo' => $codigo,
                'ciudad' => trim((string) $validated['ciudad']),
                'fecha_acta' => $validated['fecha_acta'],
                'tipo_contenido' => $tipoContenido,
                'motivo' => trim((string) $validated['motivo']),
                'disposiciones' => trim((string) ($validated['disposiciones'] ?? '')) ?: ActaDescarte::DISPOSICIONES_DEFAULT,
                'firmante_1_nombre' => trim((string) $validated['firmante_1_nombre']),
                'firmante_1_cargo' => trim((string) $validated['firmante_1_cargo']),
                'firmante_2_nombre' => trim((string) $validated['firmante_2_nombre']),
                'firmante_2_cargo' => trim((string) $validated['firmante_2_cargo']),
                'firmante_3_nombre' => trim((string) $validated['firmante_3_nombre']),
                'firmante_3_cargo' => trim((string) $validated['firmante_3_cargo']),
                'estado' => ActaDescarte::ESTADO_ACTIVA,
                'user_id' => Auth::id(),
            ]);

            foreach ($itemsLimpios as $item) {
                ActaDescarteDetalle::create([
                    'acta_descarte_id' => $acta->id,
                    'dispositivo_id' => $item['categoria'] === 'dispositivo' ? $item['id'] : null,
                    'mobiliario_id' => $item['categoria'] === 'mobiliario' ? $item['id'] : null,
                    'observacion' => $item['observacion'],
                ]);
            }

            return redirect()->route('actas-descarte.index')
                ->with('success', "Acta de Descarte {$acta->codigo} generada correctamente con ".count($itemsLimpios).' bien(es).')
                ->with('acta_recien_creada_id', $acta->id);
        });
    }

    /**
     * Ver PDF del Acta de Descarte.
     * Si ya cuenta con copia escaneada firmada y no se solicita ?generado=1, sirve directo la copia firmada.
     */
    public function pdf(Request $request, ActaDescarte $acta): Response
    {
        if (! $request->boolean('generado') && $acta->tienePdfFirmado()) {
            $ruta = (string) $acta->ruta_pdf_firmado;
            if (! str_contains($ruta, '..') && Storage::disk('local')->exists($ruta)) {
                $nombreSeguro = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($acta->nombre_original_pdf_firmado ?: "{$acta->codigo}_firmada.pdf"));
                $contenido = Storage::disk('local')->get($ruta);

                return response($contenido, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$nombreSeguro.'"',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        $acta->load(['detalles.dispositivo', 'detalles.mobiliario', 'creadoPor:id,name']);

        $detallesDispositivos = $acta->detalles->filter(fn (ActaDescarteDetalle $d): bool => $d->dispositivo !== null)->values();
        $detallesMobiliario = $acta->detalles->filter(fn (ActaDescarteDetalle $d): bool => $d->mobiliario !== null)->values();

        $totalGeneral = $detallesDispositivos->count() + $detallesMobiliario->count();
        $totalEnLetras = NumeroALetras::convertir($totalGeneral, true);

        // Resumen agrupado por marca/modelo (dispositivos) y por tipo (mobiliario)
        $partesResumen = [];
        $gruposDisp = [];
        foreach ($detallesDispositivos as $det) {
            $d = $det->dispositivo;
            $marca = trim((string) ($d->marca ?: 'Sin marca'));
            $modelo = trim((string) ($d->modelo ?: $d->tipo ?: 'Sin modelo'));
            $clave = mb_strtolower($marca.'|'.$modelo, 'UTF-8');
            if (! isset($gruposDisp[$clave])) {
                $gruposDisp[$clave] = ['marca' => $marca, 'modelo' => $modelo, 'cantidad' => 0];
            }
            $gruposDisp[$clave]['cantidad']++;
        }
        foreach ($gruposDisp as $g) {
            $u = $g['cantidad'] === 1 ? 'unidad' : 'unidades';
            $partesResumen[] = "{$g['cantidad']} {$u} marca {$g['marca']}, modelo {$g['modelo']}";
        }

        $gruposMob = [];
        foreach ($detallesMobiliario as $det) {
            $m = $det->mobiliario;
            $tipo = trim((string) ($m->tipo ?: 'Mobiliario'));
            $clave = mb_strtolower($tipo, 'UTF-8');
            if (! isset($gruposMob[$clave])) {
                $gruposMob[$clave] = ['tipo' => $tipo, 'cantidad' => 0];
            }
            $gruposMob[$clave]['cantidad']++;
        }
        foreach ($gruposMob as $g) {
            $u = $g['cantidad'] === 1 ? 'unidad' : 'unidades';
            $partesResumen[] = "{$g['cantidad']} {$u} de mobiliario ({$g['tipo']})";
        }

        $resumenAgrupado = implode('; ', $partesResumen);

        $pdf = Pdf::loadView('actas_descarte.pdf', compact(
            'acta',
            'detallesDispositivos',
            'detallesMobiliario',
            'totalGeneral',
            'totalEnLetras',
            'resumenAgrupado'
        ))->setPaper('letter', 'portrait');

        return $pdf->stream("{$acta->codigo}.pdf");
    }

    /**
     * Subir o reemplazar la copia escaneada firmada del Acta de Descarte (Admin / Superadmin).
     */
    public function subirPdfFirmado(Request $request, ActaDescarte $acta): RedirectResponse
    {
        Gate::authorize('admin');

        if ($acta->estaAnulada()) {
            return redirect()->route('actas-descarte.index')
                ->with('error', "No se puede subir copia firmada a la acta anulada {$acta->codigo}.");
        }

        $esReemplazo = $acta->tienePdfFirmado();

        $reglas = [
            'pdf_firmado' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:25600'],
        ];
        if ($esReemplazo) {
            $reglas['motivo_cambio'] = ['required', 'string', 'min:5', 'max:500'];
        }

        $validated = $request->validate($reglas, [
            'pdf_firmado.required' => 'Debés seleccionar el archivo PDF escaneado firmado.',
            'pdf_firmado.uploaded' => 'No se pudo subir el PDF porque excede el límite configurado en el servidor (máximo 25 MB).',
            'pdf_firmado.mimes' => 'El archivo debe ser únicamente un PDF.',
            'pdf_firmado.mimetypes' => 'El archivo adjunto debe ser un PDF válido.',
            'pdf_firmado.max' => 'El archivo PDF no puede superar los 25 MB.',
            'motivo_cambio.required' => 'Debés indicar el motivo por el cual estás reemplazando la copia firmada.',
            'motivo_cambio.min' => 'El motivo del cambio debe tener al menos 5 caracteres.',
        ]);

        /** @var UploadedFile $archivo */
        $archivo = $request->file('pdf_firmado');

        DB::transaction(function () use ($acta, $archivo, $esReemplazo, $validated): void {
            $doc = ActaDescarte::lockForUpdate()->findOrFail($acta->id);
            $rutaAnterior = $doc->ruta_pdf_firmado;

            $carpeta = 'actas_descarte/'.now()->format('Y/m');
            $nuevaRuta = (string) $archivo->storeAs($carpeta, Str::uuid()->toString().'.pdf', 'local');
            $ahora = now();

            $doc->ruta_pdf_firmado = $nuevaRuta;
            $doc->nombre_original_pdf_firmado = Str::limit($archivo->getClientOriginalName(), 240, '');

            if (! $esReemplazo) {
                $doc->pdf_firmado_subido_por_user_id = Auth::id();
                $doc->pdf_firmado_subido_at = $ahora;
            } else {
                $doc->pdf_firmado_actualizado_por_user_id = Auth::id();
                $doc->pdf_firmado_actualizado_at = $ahora;
                $doc->pdf_firmado_motivo_cambio = trim((string) $validated['motivo_cambio']);
            }

            $doc->save();

            if ($esReemplazo && $rutaAnterior && $rutaAnterior !== $nuevaRuta) {
                DB::afterCommit(static function () use ($rutaAnterior): void {
                    if (Storage::disk('local')->exists($rutaAnterior)) {
                        Storage::disk('local')->delete($rutaAnterior);
                    }
                });
            }
        });

        $accion = $esReemplazo ? 'reemplazada' : 'subida';

        return redirect()->route('actas-descarte.index')
            ->with('success', "Copia firmada del acta {$acta->codigo} {$accion} correctamente.");
    }

    /**
     * Anular un Acta de Descarte dentro del plazo permitido (1 día hábil Admin / 3 días hábiles Superadmin).
     * Las actas anuladas no se reactivan nunca; sus bienes quedan disponibles para emitir una nueva acta.
     */
    public function anular(Request $request, ActaDescarte $acta): RedirectResponse
    {
        Gate::authorize('admin');

        $validated = $request->validate([
            'motivo_anulacion' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'motivo_anulacion.required' => 'Debés especificar el motivo de anulación del acta.',
            'motivo_anulacion.min' => 'El motivo de anulación debe tener al menos 5 caracteres.',
        ]);

        return DB::transaction(function () use ($acta, $validated): RedirectResponse {
            $doc = ActaDescarte::lockForUpdate()->findOrFail($acta->id);
            $user = Auth::user();

            if (! $doc->puedeAnularsePor($user)) {
                return redirect()->route('actas-descarte.index')
                    ->with('error', $doc->motivoBloqueoAnulacion($user) ?? 'No se puede anular esta acta.');
            }

            $doc->estado = ActaDescarte::ESTADO_ANULADA;
            $doc->anulada_por_user_id = Auth::id();
            $doc->anulada_at = now();
            $doc->motivo_anulacion = trim((string) $validated['motivo_anulacion']);
            $doc->save();

            return redirect()->route('actas-descarte.index')
                ->with('success', "Acta {$doc->codigo} anulada correctamente. Sus bienes volvieron a quedar disponibles para emitir una nueva acta.");
        });
    }

    /**
     * Actualizar los 3 firmantes predeterminados para nuevas Actas de Descarte (Admin / Superadmin).
     */
    public function actualizarFirmantes(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        $validated = $request->validate([
            'firmantes' => ['required', 'array'],
            'firmantes.1.nombre' => ['required', 'string', 'max:150'],
            'firmantes.1.cargo' => ['required', 'string', 'max:150'],
            'firmantes.2.nombre' => ['required', 'string', 'max:150'],
            'firmantes.2.cargo' => ['required', 'string', 'max:150'],
            'firmantes.3.nombre' => ['required', 'string', 'max:150'],
            'firmantes.3.cargo' => ['required', 'string', 'max:150'],
        ], [
            'firmantes.1.nombre.required' => 'El nombre del firmante 1 es obligatorio.',
            'firmantes.2.nombre.required' => 'El nombre del firmante 2 es obligatorio.',
            'firmantes.3.nombre.required' => 'El nombre del firmante 3 es obligatorio.',
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ([1, 2, 3] as $orden) {
                FirmanteActaDescarte::updateOrCreate(
                    ['orden' => $orden],
                    [
                        'nombre' => trim((string) $validated['firmantes'][$orden]['nombre']),
                        'cargo' => trim((string) $validated['firmantes'][$orden]['cargo']),
                        'actualizado_por_user_id' => Auth::id(),
                    ]
                );
            }
        });

        return redirect()->route('actas-descarte.index')
            ->with('success', 'Firmantes predeterminados actualizados correctamente (aplica a las nuevas actas sin modificar actas anteriores).');
    }
}
