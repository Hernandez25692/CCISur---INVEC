<?php

namespace App\Http\Controllers;

use App\Exports\MobiliarioExport;
use App\Models\Asignacion;
use App\Models\CatalogoSistema;
use App\Models\DocumentoGarantia;
use App\Models\MantenimientoMobiliario;
use App\Models\Mobiliario;
use App\Services\AsignacionInmediataService;
use App\Support\GarantiaBienService;
use App\Support\SmartBack;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class MobiliarioController extends Controller
{
    // Mostrar listado paginado y filtrado
    public function index(Request $request): View
    {
        $incluirBajas = $request->boolean('incluir_bajas');
        $query = $incluirBajas
            ? Mobiliario::withTrashed()->withCount(['asignacionesActivas', 'asignaciones', 'asignacionDetallesActivos', 'asignacionDetalles'])
            : Mobiliario::query()->withCount(['asignacionesActivas', 'asignaciones', 'asignacionDetallesActivos', 'asignacionDetalles']);

        if ($request->filled('nombre')) {
            $termino = addcslashes(trim((string) $request->input('nombre')), '%_\\');
            $query->where(function (Builder $q) use ($termino): void {
                $q->where('nombre', 'like', "%{$termino}%")
                    ->orWhere('etiqueta', 'like', "%{$termino}%");
            });
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', (string) $request->input('tipo'));
        }

        if ($request->filled('ubicacion')) {
            $ubicacion = addcslashes(trim((string) $request->input('ubicacion')), '%_\\');
            $query->where('ubicacion', 'like', "%{$ubicacion}%");
        }

        if ($request->filled('estado')) {
            $estado = trim((string) $request->input('estado'));
            $estadoCompleto = array_search($estado, Mobiliario::ESTADOS_CORTOS, true) ?: $estado;
            $query->where(function (Builder $q) use ($estado, $estadoCompleto): void {
                $q->where('estado', $estadoCompleto)
                    ->orWhere('estado', $estado)
                    ->orWhere('estado', 'like', "{$estado}%");
            });

            // Si se envió un estado explícito, limpiar en_taller para evitar inconsistencia de badge (🟡-5)
            if ($request->has('en_taller')) {
                $request->offsetUnset('en_taller');
            }
        } elseif ($request->boolean('en_taller')) {
            $query->where('estado', 'En reparación / En revisión');
        }

        if ($request->filled('disponibilidad')) {
            match ((string) $request->input('disponibilidad')) {
                Mobiliario::DISPONIBILIDAD_ASIGNADO => $query->asignados(),
                Mobiliario::DISPONIBILIDAD_SIN_ASIGNAR => $query->disponibles(),
                Mobiliario::DISPONIBILIDAD_NO_APLICA => $query->noAsignables(),
                default => null,
            };
        }

        if ($request->filled('garantia')) {
            $query->conFiltroGarantia((string) $request->input('garantia'));
        }

        $hayFiltrosFormulario = collect($request->only(['nombre', 'tipo', 'ubicacion', 'estado', 'disponibilidad', 'garantia', 'incluir_bajas']))
            ->filter(fn ($valor): bool => filled($valor) && $valor !== '0')
            ->isNotEmpty();
        $hayFiltros = $hayFiltrosFormulario || $request->boolean('en_taller');

        $mobiliarios = $query->with(['mantenimientoActivo', 'documentoGarantia'])->latest('id')->paginate(15)->withQueryString();
        $inactivosCount = Mobiliario::onlyTrashed()->count();
        $enTallerCount = Mobiliario::where('estado', 'En reparación / En revisión')->count();

        return view('mobiliario.index', compact('mobiliarios', 'hayFiltros', 'inactivosCount', 'enTallerCount'));
    }

    // Exportar inventario actual de mobiliario a Excel
    public function exportar(Request $request)
    {
        $nombreArchivo = $request->boolean('incluir_bajas')
            ? 'inventario_historico_mobiliario.xlsx'
            : 'inventario_mobiliario.xlsx';

        return Excel::download(new MobiliarioExport($request), $nombreArchivo);
    }

    // Exportar archivo exclusivo de mobiliario dado de baja
    public function exportarBajas(Request $request)
    {
        $request->merge(['bajas_solamente' => true]);

        return Excel::download(new MobiliarioExport($request), 'mobiliario_dado_de_baja.xlsx');
    }

    // Mostrar formulario de creación (con soporte opcional para duplicar desde un mueble existente)
    public function create(Request $request): View
    {
        Gate::authorize('admin');

        $tipos = Mobiliario::tiposDisponibles();
        $especificacionesPorTipo = CatalogoSistema::especificacionesPorTipo(CatalogoSistema::GRUPO_TIPO_MOBILIARIO);
        $documentosGarantia = DocumentoGarantia::listadoParaSelector();
        $duplicarDe = $request->filled('duplicar')
            ? Mobiliario::withTrashed()->find((int) $request->query('duplicar'))
            : null;
        $datosAsignacion = AsignacionInmediataService::datosParaFormulario();

        return view('mobiliario.create', array_merge(
            compact('tipos', 'especificacionesPorTipo', 'documentosGarantia', 'duplicarDe'),
            $datosAsignacion
        ));
    }

    // Guardar nuevo mobiliario
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        if ($request->filled('duplicar_de')) {
            $origen = Mobiliario::withTrashed()->find((int) $request->input('duplicar_de'));
            if ($origen) {
                $request->merge(['tipo' => $origen->tipo]);
            }
        }

        $tipoNormalizado = Mobiliario::normalizarTipo($request->input('tipo'));
        $request->merge(['tipo' => $tipoNormalizado]);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'tipo' => ['required', 'string', 'max:100'],
            'ubicacion' => ['required', 'string', Rule::in(Mobiliario::UBICACIONES)],
            'estado' => ['required', Rule::in(Mobiliario::ESTADOS_MANUALES)],
            'fecha_registro' => ['required', 'date'],
            'es_area_comun' => ['nullable', 'boolean'],
        ] + GarantiaBienService::reglasValidacion($request) + AsignacionInmediataService::reglasValidacion($request), [
            'tipo.required' => 'Debe seleccionar o indicar un tipo de mobiliario.',
        ] + GarantiaBienService::mensajesValidacion() + AsignacionInmediataService::mensajesValidacion());

        $asignacionPayload = AsignacionInmediataService::resolverYValidarPayload(
            $request,
            (string) $validated['estado'],
            (string) $validated['ubicacion']
        );

        $validated['tipo'] = $tipoNormalizado;
        $validated['especificaciones'] = $this->procesarEspecificaciones($request, $tipoNormalizado);
        $validated['creado_por_user_id'] = Auth::id();

        CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_TIPO_MOBILIARIO, $validated['tipo']);

        $esDefectuoso = $validated['estado'] === Mobiliario::ESTADO_DEFECTUOSO;
        $esAreaComunFlag = $asignacionPayload !== null
            ? $asignacionPayload['es_area_comun']
            : $request->boolean('es_area_comun');

        if ($esDefectuoso) {
            $validated['motivo_baja'] = 'Ingresado al inventario en estado Dañado / Defectuoso';
            $validated['baja_por_user_id'] = Auth::id();
            $validated['disponibilidad'] = Mobiliario::DISPONIBILIDAD_NO_APLICA;
        } else {
            $validated['disponibilidad'] = Mobiliario::calcularDisponibilidad(
                $validated['estado'],
                $esAreaComunFlag,
                false
            );
        }

        unset(
            $validated['es_area_comun'],
            $validated['tiene_garantia'],
            $validated['garantia_modo'],
            $validated['alcance_edicion_garantia'],
            $validated['garantia_proveedor'],
            $validated['garantia_codigo_factura'],
            $validated['garantia_fecha_vencimiento'],
            $validated['garantia_pdf']
        );
        $validated = AsignacionInmediataService::limpiarCamposDeBien($validated);

        $asignacionCreada = null;
        $mobiliario = DB::transaction(function () use ($request, $validated, $esDefectuoso, $asignacionPayload, &$asignacionCreada): Mobiliario {
            $garantiaAttrs = GarantiaBienService::procesarParaCreacion($request, Auth::id());
            $mobiliario = Mobiliario::create(array_merge($validated, $garantiaAttrs));
            $anio = Carbon::parse($validated['fecha_registro'])->format('Y');
            $mobiliario->etiqueta = 'INV-MOB-'.$anio.'-'.str_pad((string) $mobiliario->id, 4, '0', STR_PAD_LEFT);
            $mobiliario->save();

            if ($esDefectuoso) {
                $mobiliario->delete();
            } elseif ($asignacionPayload !== null) {
                $asignacionCreada = AsignacionInmediataService::crearParaBien(
                    $mobiliario,
                    Asignacion::TIPO_MOBILIARIO,
                    $asignacionPayload,
                    (string) Auth::user()->name
                );
            }

            return $mobiliario;
        });

        if ($asignacionCreada !== null) {
            AsignacionInmediataService::registrarEnNotificacionSesion(
                $asignacionCreada,
                $mobiliario,
                Asignacion::TIPO_MOBILIARIO,
                $asignacionPayload['empleado'] ?? null
            );
        }

        if ($request->input('accion_guardar') === 'guardar_y_duplicar') {
            $flashTipo = $esDefectuoso ? 'warning' : 'success';
            $flashMensaje = $esDefectuoso
                ? "Mobiliario {$mobiliario->etiqueta} registrado y trasladado al Archivo de Bajas. Podés registrar la siguiente copia."
                : ($asignacionCreada !== null
                    ? "Mobiliario {$mobiliario->etiqueta} registrado y asignado correctamente. Podés registrar la siguiente copia."
                    : "Mobiliario {$mobiliario->etiqueta} registrado correctamente. Podés registrar la siguiente copia.");

            return redirect()
                ->route('mobiliario.create', ['duplicar' => $mobiliario->id])
                ->with($flashTipo, $flashMensaje);
        }

        if ($esDefectuoso) {
            return redirect()->route('mobiliario.bajas')
                ->with('warning', "Mobiliario {$mobiliario->etiqueta} registrado y trasladado directamente al Archivo de Bajas por haber ingresado en estado Dañado / Defectuoso.");
        }

        $mensajeFinal = $asignacionCreada !== null
            ? "Mobiliario {$mobiliario->etiqueta} registrado y asignado correctamente."
            : "Mobiliario {$mobiliario->etiqueta} registrado correctamente.";

        return redirect()->route('mobiliario.index')->with('success', $mensajeFinal);
    }

    // Mostrar formulario de edición
    public function edit(Mobiliario $mobiliario): View
    {
        Gate::authorize('admin');

        $mobiliario->load(['documentoGarantia']);
        $mobiliario->loadCount(['asignacionesActivas', 'asignacionDetallesActivos']);
        $tipos = Mobiliario::tiposDisponibles();
        $especificacionesPorTipo = CatalogoSistema::especificacionesPorTipo(CatalogoSistema::GRUPO_TIPO_MOBILIARIO);
        $documentosGarantia = DocumentoGarantia::listadoParaSelector();

        return view('mobiliario.edit', compact('mobiliario', 'tipos', 'especificacionesPorTipo', 'documentosGarantia'));
    }

    // Actualizar registro
    public function update(Request $request, Mobiliario $mobiliario): RedirectResponse
    {
        Gate::authorize('admin');

        // El tipo de mobiliario es inmutable tras su registro
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'ubicacion' => ['required', 'string', Rule::in(Mobiliario::UBICACIONES)],
            'estado' => ['nullable', Rule::in(Mobiliario::ESTADOS_MANUALES)],
            'fecha_registro' => ['required', 'date'],
            'es_area_comun' => ['nullable', 'boolean'],
            'especificaciones' => ['nullable', 'array'],
        ] + GarantiaBienService::reglasValidacion($request, $mobiliario), GarantiaBienService::mensajesValidacion());

        $validated['tipo'] = $mobiliario->tipo;
        $specsProcesadas = $this->procesarEspecificaciones($request, $mobiliario->tipo);
        if ($specsProcesadas !== null || $request->has('especificaciones')) {
            $validated['especificaciones'] = $specsProcesadas;
        } else {
            unset($validated['especificaciones']);
        }

        return DB::transaction(function () use ($request, $mobiliario, $validated): RedirectResponse {
            $mobiliarioBloqueado = Mobiliario::lockForUpdate()->findOrFail($mobiliario->id);

            $tieneAsignacionActiva = $mobiliarioBloqueado->estaAsignado();
            $tieneMantenimientoActivo = $mobiliarioBloqueado->mantenimientoActivo()->exists();

            if (! $tieneAsignacionActiva && ! $tieneMantenimientoActivo && empty($validated['estado'])) {
                return redirect()->back()->withErrors(['estado' => 'El estado físico es obligatorio.'])->withInput();
            }

            if ($tieneMantenimientoActivo) {
                $validated['estado'] = 'En reparación / En revisión';
                $validated['disponibilidad'] = $tieneAsignacionActiva
                    ? Mobiliario::DISPONIBILIDAD_ASIGNADO
                    : Mobiliario::DISPONIBILIDAD_NO_APLICA;
            } elseif ($tieneAsignacionActiva) {
                // Mientras el mueble está asignado, su sede, estado físico y disponibilidad están bloqueados
                $validated['ubicacion'] = $mobiliarioBloqueado->ubicacion;
                $validated['estado'] = $mobiliarioBloqueado->estado;
                $validated['disponibilidad'] = Mobiliario::DISPONIBILIDAD_ASIGNADO;
            } else {
                if ($validated['estado'] === Mobiliario::ESTADO_NUEVO) {
                    if ($mobiliarioBloqueado->estado !== Mobiliario::ESTADO_NUEVO) {
                        return redirect()->back()
                            ->withErrors(['estado' => 'Un mueble que no se encuentra en estado nuevo no puede cambiar su condición a nuevo.'])
                            ->withInput();
                    }

                    if ($mobiliarioBloqueado->asignaciones()->exists()) {
                        return redirect()->back()
                            ->withErrors(['estado' => 'Un mueble que ya cuenta con historial de asignaciones no puede volver a registrarse como nuevo.'])
                            ->withInput();
                    }

                    if ($mobiliarioBloqueado->mantenimientos()->exists()) {
                        return redirect()->back()
                            ->withErrors(['estado' => 'Un mueble con historial de taller o mantenimiento no puede registrarse como nuevo.'])
                            ->withInput();
                    }
                }

                $validated['disponibilidad'] = Mobiliario::calcularDisponibilidad(
                    $validated['estado'],
                    $request->boolean('es_area_comun'),
                    false
                );
            }

            unset(
                $validated['es_area_comun'],
                $validated['tiene_garantia'],
                $validated['garantia_modo'],
                $validated['alcance_edicion_garantia'],
                $validated['garantia_proveedor'],
                $validated['garantia_codigo_factura'],
                $validated['garantia_fecha_vencimiento'],
                $validated['garantia_pdf']
            );

            $resGarantia = GarantiaBienService::procesarParaActualizacion($request, $mobiliarioBloqueado, Auth::id());
            $validated = array_merge($validated, $resGarantia['atributos']);

            $mobiliarioBloqueado->update($validated);

            if (! $tieneAsignacionActiva && ! $tieneMantenimientoActivo && $validated['estado'] === Mobiliario::ESTADO_DEFECTUOSO) {
                $mobiliarioBloqueado->update([
                    'motivo_baja' => 'Actualizado a estado Dañado / Defectuoso en edición de ficha',
                    'baja_por_user_id' => Auth::id(),
                    'disponibilidad' => Mobiliario::DISPONIBILIDAD_NO_APLICA,
                ]);
                $mobiliarioBloqueado->delete();

                return redirect()->route('mobiliario.bajas')
                    ->with('warning', "El mobiliario {$mobiliarioBloqueado->etiqueta} fue trasladado al Archivo de Bajas por registrar estado Dañado / Defectuoso.");
            }

            if ($request->input('from') === 'historial') {
                return redirect()->route('mobiliario.historial', $mobiliarioBloqueado->id)->with('success', 'Mobiliario actualizado correctamente.');
            }

            return redirect()->route('mobiliario.index')->with('success', 'Mobiliario actualizado correctamente.');
        });
    }

    public function show(Mobiliario $mobiliario): RedirectResponse
    {
        return redirect()->route('mobiliario.historial', $mobiliario->id);
    }

    // Dar de baja registro (Soft Delete)
    public function destroy(Request $request, Mobiliario $mobiliario): RedirectResponse
    {
        Gate::authorize('admin');

        $request->merge([
            'motivo_baja' => trim((string) $request->input('motivo_baja')),
        ]);

        $request->validate([
            'motivo_baja' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'motivo_baja.required' => 'Debe ingresar o seleccionar el motivo de la baja del mobiliario.',
            'motivo_baja.min' => 'El motivo de la baja debe contener al menos 3 caracteres.',
            'motivo_baja.max' => 'El motivo de la baja no puede exceder los 500 caracteres.',
        ]);

        return DB::transaction(function () use ($mobiliario, $request): RedirectResponse {
            $mobiliarioActualizado = Mobiliario::lockForUpdate()->find($mobiliario->id);

            if (! $mobiliarioActualizado) {
                return redirect()->route('mobiliario.index')->with('error', 'El mobiliario ya no existe.');
            }

            $mobiliarioActualizado->loadCount(['asignacionesActivas', 'asignacionDetallesActivos']);

            if ($mobiliarioActualizado->mantenimientoActivo()->exists()) {
                return redirect()
                    ->route('mobiliario.historial', $mobiliarioActualizado->id)
                    ->with('error', 'No se puede dar de baja un mobiliario que tiene un mantenimiento activo en proceso. Finalice o cancele el mantenimiento primero.');
            }

            if (! $mobiliarioActualizado->puede_darse_de_baja) {
                return redirect()
                    ->route('mobiliario.index')
                    ->with('error', $mobiliarioActualizado->motivo_no_baja ?? 'No se puede dar de baja este mueble.');
            }

            $mobiliarioActualizado->update([
                'motivo_baja' => (string) $request->input('motivo_baja'),
                'baja_por_user_id' => Auth::id(),
            ]);

            $mobiliarioActualizado->delete();

            return redirect()->route('mobiliario.index')->with('success', 'Mobiliario dado de baja correctamente.');
        });
    }

    // Listar mobiliario dado de baja
    public function bajas(Request $request): View
    {
        $query = Mobiliario::onlyTrashed()->with(['dadoDeBajaPor'])->withCount(['asignacionesActivas', 'asignaciones', 'asignacionDetallesActivos', 'asignacionDetalles']);

        if ($request->filled('nombre')) {
            $termino = addcslashes(trim((string) $request->input('nombre')), '%_\\');
            $query->where(function (Builder $q) use ($termino): void {
                $q->where('nombre', 'like', "%{$termino}%")
                    ->orWhere('etiqueta', 'like', "%{$termino}%");
            });
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', (string) $request->input('tipo'));
        }

        if ($request->filled('ubicacion')) {
            $ubicacion = addcslashes(trim((string) $request->input('ubicacion')), '%_\\');
            $query->where('ubicacion', 'like', "%{$ubicacion}%");
        }

        $hayFiltros = collect($request->only(['nombre', 'tipo', 'ubicacion']))
            ->filter(fn ($valor): bool => filled($valor))
            ->isNotEmpty();

        $mobiliarios = $query->with(['actaDescarteDetalles.actaDescarte'])->latest('deleted_at')->orderByDesc('id')->paginate(15)->withQueryString();

        $fallbackUrl = route('mobiliario.index');
        $backUrl = $request->filled('return_to')
            ? SmartBack::url($fallbackUrl, (string) $request->query('return_to'))
            : $fallbackUrl;
        $returnToSeguro = $backUrl !== $fallbackUrl ? $backUrl : null;
        $backLabel = $returnToSeguro === null
            ? 'Volver a Inventario de Mobiliario'
            : SmartBack::label($backUrl, 'Volver a Inventario de Mobiliario');

        return view('mobiliario.bajas', compact('mobiliarios', 'hayFiltros', 'backUrl', 'backLabel', 'returnToSeguro'));
    }

    // Reactivar mobiliario dado de baja
    public function reactivar(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('admin');

        return DB::transaction(function () use ($request, $id): RedirectResponse {
            $mobiliario = Mobiliario::onlyTrashed()->lockForUpdate()->find($id);

            if (! $mobiliario) {
                return redirect()->route('mobiliario.bajas')->with('info', 'El mobiliario ya fue reactivado o no se encuentra en bajas.');
            }

            if ($actaDescarte = $mobiliario->actaDescarteActiva()) {
                $destino = $request->input('from') === 'historial'
                    ? route('mobiliario.historial', $mobiliario->id)
                    : route('mobiliario.bajas');

                return redirect($destino)->with('error', "No se puede reactivar este mueble porque ya cuenta con el Acta de Descarte {$actaDescarte->codigo} vigente.");
            }

            $user = Auth::user();
            if ($mobiliario->plazoReactivacionExpirado($user)) {
                $motivo = $mobiliario->motivoPlazoReactivacionVencido($user);
                $destino = $request->input('from') === 'historial'
                    ? route('mobiliario.historial', $mobiliario->id)
                    : route('mobiliario.bajas');

                return redirect($destino)->with('error', $motivo);
            }

            if ($mobiliario->mantenimientoActivo()->exists()) {
                return redirect()->route('mobiliario.historial', $mobiliario->id)
                    ->with('error', 'Este mobiliario tiene un mantenimiento en proceso en taller. Debe finalizar o cancelar el mantenimiento para reactivarlo.');
            }

            $enviarATaller = $request->boolean('enviar_a_taller');
            $motivoTaller = trim((string) $request->input('motivo_taller'));

            $mobiliario->restore();

            $mobiliario->update([
                'motivo_baja' => null,
                'baja_por_user_id' => null,
                'reactivado_por_user_id' => Auth::id(),
            ]);

            if ($enviarATaller) {
                $estadoPrevio = $mobiliario->estado;
                $mobiliario->estado = 'En reparación / En revisión';
                $mobiliario->disponibilidad = Mobiliario::DISPONIBILIDAD_NO_APLICA;
                $mobiliario->save();

                MantenimientoMobiliario::create([
                    'mobiliario_id' => $mobiliario->id,
                    'user_id' => Auth::id(),
                    'tipo' => MantenimientoMobiliario::TIPO_MECANICA,
                    'motivo_falla' => $motivoTaller !== '' ? $motivoTaller : 'Reingreso a taller por reactivación desde archivo de bajas',
                    'estado' => MantenimientoMobiliario::ESTADO_EN_PROCESO,
                    'fecha_inicio' => now(),
                    'estado_fisico_anterior' => $estadoPrevio ?? Mobiliario::ESTADO_DEFECTUOSO,
                    'es_area_comun' => false,
                ]);

                return redirect()->route('mobiliario.historial', ['mobiliario' => $mobiliario->id, 'tab' => 'bitacora'])
                    ->with('success', "Mobiliario {$mobiliario->etiqueta} reactivado y enviado directamente a taller técnico.");
            }

            // Al restaurar, recalcular disponibilidad según su estado físico actual
            $mobiliario->disponibilidad = Mobiliario::calcularDisponibilidad($mobiliario->estado, false, false);
            $mobiliario->save();

            if ($request->input('from') === 'historial') {
                return redirect()->route('mobiliario.historial', $mobiliario->id)
                    ->with('success', "Mobiliario {$mobiliario->etiqueta} reactivado correctamente.");
            }

            return redirect()->route('mobiliario.bajas')->with('success', "Mobiliario {$mobiliario->etiqueta} reactivado correctamente.");
        });
    }

    // Hoja de Vida / Historial del bien
    public function historial(Request $request, Mobiliario $mobiliario): View
    {
        $mobiliario->load([
            'dadoDeBajaPor',
            'reactivadoPor',
            'creadoPor',
            'documentoGarantia.creadoPor',
            'documentoGarantia.actualizadoPor',
            'garantiaRegistradaPor',
            'garantiaActualizadaPor',
        ]);
        $mobiliario->loadCount(['asignacionesActivas', 'asignaciones', 'asignacionDetallesActivos', 'asignacionDetalles']);

        $query = \App\Models\Asignacion::query()
            ->where(function (Builder $q) use ($mobiliario): void {
                $q->where(function (Builder $u) use ($mobiliario): void {
                    $u->where('tipo', \App\Models\Asignacion::TIPO_MOBILIARIO)
                        ->where('id_referencia', $mobiliario->id);
                })->orWhereHas('detalles', function (Builder $det) use ($mobiliario): void {
                    $det->where('tipo', \App\Models\Asignacion::TIPO_MOBILIARIO)
                        ->where('mobiliario_id', $mobiliario->id);
                });
            })
            ->with(['empleado', 'devolucion', 'devoluciones.detalles', 'detalles']);

        $totalAsignaciones = (clone $query)->count();
        $totalActivas = (clone $query)->where(function (Builder $q) use ($mobiliario): void {
            $q->where(function (Builder $u): void {
                $u->where('tipo', '!=', \App\Models\Asignacion::TIPO_MULTIPLE)
                    ->whereDoesntHave('devolucion');
            })->orWhereHas('detalles', function (Builder $det) use ($mobiliario): void {
                $det->where('tipo', \App\Models\Asignacion::TIPO_MOBILIARIO)
                    ->where('mobiliario_id', $mobiliario->id)
                    ->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
            });
        })->count();
        $totalDevueltos = max(0, $totalAsignaciones - $totalActivas);

        if ($request->filled('buscar')) {
            $termino = addcslashes(trim((string) $request->input('buscar')), '%_\\');
            $query->where(function (Builder $q) use ($termino): void {
                $q->where('area', 'like', "%{$termino}%")
                    ->orWhereHas('empleado', function (Builder $emp) use ($termino): void {
                        $emp->where('nombre_completo', 'like', "%{$termino}%")
                            ->orWhere('codigo', 'like', "%{$termino}%")
                            ->orWhere('identidad', 'like', "%{$termino}%");
                    });
            });
        }

        $hayFiltros = collect($request->only(['buscar']))
            ->filter(fn ($valor): bool => filled($valor))
            ->isNotEmpty();

        $asignaciones = $query->latest('fecha_entrega')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $mantenimientos = $mobiliario->mantenimientos()
            ->with(['user', 'asignacion.empleado'])
            ->get();

        $mantenimientosAsc = $mantenimientos->sortBy('id')->values();
        foreach ($mantenimientosAsc as $index => $mant) {
            $mant->numero_secuencial = $index + 1;
        }

        $totalMantenimientos = $mantenimientos->count();
        $mantenimientoActivo = $mantenimientos->firstWhere('estado', MantenimientoMobiliario::ESTADO_EN_PROCESO);

        return view('mobiliario.historial', compact(
            'mobiliario',
            'asignaciones',
            'totalAsignaciones',
            'totalDevueltos',
            'hayFiltros',
            'mantenimientos',
            'totalMantenimientos',
            'mantenimientoActivo'
        ));
    }

    /**
     * Procesa y filtra las especificaciones dinámicas configuradas en Catálogos para este tipo de mobiliario.
     */
    private function procesarEspecificaciones(Request $request, string $tipo): ?array
    {
        $raw = $request->input('especificaciones', []);
        if (! is_array($raw) || empty($raw)) {
            return null;
        }

        $mapa = CatalogoSistema::especificacionesPorTipo(CatalogoSistema::GRUPO_TIPO_MOBILIARIO);
        $campos = $mapa[$tipo] ?? [];
        if (empty($campos)) {
            return null;
        }

        $limpias = [];
        foreach ($campos as $campo) {
            $clave = (string) ($campo['clave'] ?? '');
            if ($clave === '' || ! array_key_exists($clave, $raw)) {
                continue;
            }
            $val = trim((string) $raw[$clave]);
            if ($val !== '') {
                $limpias[$clave] = mb_substr($val, 0, 255);
            }
        }

        return empty($limpias) ? null : $limpias;
    }
}
