<?php

namespace App\Http\Controllers;

use App\Exports\DispositivosExport;
use App\Models\Asignacion;
use App\Models\CatalogoSistema;
use App\Models\Dispositivo;
use App\Models\DocumentoGarantia;
use App\Models\HistorialCambioHardware;
use App\Models\MantenimientoDispositivo;
use App\Services\AsignacionInmediataService;
use App\Support\GarantiaBienService;
use App\Support\SmartBack;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class DispositivoController extends Controller
{
    // Mostrar listado paginado y filtrado
    public function index(Request $request): View
    {
        $incluirBajas = $request->boolean('incluir_bajas');
        $query = $incluirBajas
            ? Dispositivo::withTrashed()->withCount(['asignacionesActivas', 'asignaciones', 'asignacionDetallesActivos', 'asignacionDetalles'])
            : Dispositivo::query()->withCount(['asignacionesActivas', 'asignaciones', 'asignacionDetallesActivos', 'asignacionDetalles']);

        if ($request->filled('nombre')) {
            $termino = addcslashes(trim((string) $request->input('nombre')), '%_\\');
            $query->where(function (Builder $q) use ($termino): void {
                $q->where('nombre', 'like', "%{$termino}%")
                    ->orWhere('etiqueta', 'like', "%{$termino}%")
                    ->orWhere('n_serie', 'like', "%{$termino}%");
            });
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', (string) $request->input('tipo'));
        }

        if ($request->filled('marca')) {
            $marca = addcslashes(trim((string) $request->input('marca')), '%_\\');
            $query->where(function (Builder $q) use ($marca): void {
                $q->where('marca', 'like', "%{$marca}%")
                    ->orWhere('modelo', 'like', "%{$marca}%");
            });
        }

        if ($request->filled('ubicacion')) {
            $ubicacion = addcslashes(trim((string) $request->input('ubicacion')), '%_\\');
            $query->where('ubicacion', 'like', "%{$ubicacion}%");
        }

        if ($request->filled('estado')) {
            $estado = trim((string) $request->input('estado'));
            $estadoCompleto = array_search($estado, Dispositivo::ESTADOS_CORTOS, true) ?: $estado;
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
                Dispositivo::DISPONIBILIDAD_ASIGNADO => $query->asignados(),
                Dispositivo::DISPONIBILIDAD_SIN_ASIGNAR => $query->disponibles(),
                Dispositivo::DISPONIBILIDAD_NO_APLICA => $query->noAsignables(),
                default => null,
            };
        }

        if ($request->filled('garantia')) {
            $query->conFiltroGarantia((string) $request->input('garantia'));
        }

        $hayFiltrosFormulario = collect($request->only(['nombre', 'tipo', 'marca', 'ubicacion', 'estado', 'disponibilidad', 'garantia', 'incluir_bajas']))
            ->filter(fn ($valor): bool => filled($valor) && $valor !== '0')
            ->isNotEmpty();

        $hayFiltros = $hayFiltrosFormulario || $request->boolean('en_taller');

        $dispositivos = $query->with(['mantenimientoActivo', 'documentoGarantia'])->latest('id')->paginate(15)->withQueryString();
        $inactivosCount = Dispositivo::onlyTrashed()->count();
        $enTallerCount = Dispositivo::where('estado', 'En reparación / En revisión')->count();

        return view('dispositivos.index', compact('dispositivos', 'hayFiltros', 'hayFiltrosFormulario', 'inactivosCount', 'enTallerCount'));
    }

    // Exportar inventario actual de dispositivos a Excel
    public function exportar(Request $request)
    {
        $nombreArchivo = $request->boolean('incluir_bajas')
            ? 'inventario_historico_dispositivos.xlsx'
            : 'inventario_dispositivos.xlsx';

        return Excel::download(new DispositivosExport($request), $nombreArchivo);
    }

    // Exportar archivo exclusivo de dispositivos dados de baja
    public function exportarBajas(Request $request)
    {
        $request->merge(['bajas_solamente' => true]);

        return Excel::download(new DispositivosExport($request), 'dispositivos_dados_de_baja.xlsx');
    }

    // Mostrar formulario de creación
    // Mostrar formulario de creación (con soporte opcional para duplicar desde un bien existente)
    public function create(Request $request): View
    {
        Gate::authorize('admin');

        $tipos = Dispositivo::tiposDisponibles();
        $marcas = Dispositivo::marcasDisponibles();
        $marcasPorTipo = Dispositivo::MARCAS_POR_TIPO;
        $especificacionesPorTipo = CatalogoSistema::especificacionesPorTipo(CatalogoSistema::GRUPO_TIPO_DISPOSITIVO);
        $tiposSerieOpcional = CatalogoSistema::tiposSerieOpcional();
        $documentosGarantia = DocumentoGarantia::listadoParaSelector();
        $duplicarDe = $request->filled('duplicar')
            ? Dispositivo::withTrashed()->find((int) $request->query('duplicar'))
            : null;
        $datosAsignacion = AsignacionInmediataService::datosParaFormulario();

        return view('dispositivos.create', array_merge(
            compact('tipos', 'marcas', 'marcasPorTipo', 'especificacionesPorTipo', 'tiposSerieOpcional', 'documentosGarantia', 'duplicarDe'),
            $datosAsignacion
        ));
    }

    // Guardar nuevo dispositivo
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        if ($request->filled('duplicar_de')) {
            $origen = Dispositivo::withTrashed()->find((int) $request->input('duplicar_de'));
            if ($origen) {
                $request->merge(['tipo' => $origen->tipo]);
            }
        }

        $tipoNormalizado = Dispositivo::normalizarTipo($request->input('tipo'));

        $request->merge([
            'tipo' => $tipoNormalizado,
            'n_serie' => Dispositivo::normalizarSerie($request->input('n_serie')),
        ]);

        $requiereSerie = Dispositivo::requiereSerie($tipoNormalizado);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'tipo' => ['required', 'string', 'max:100'],
            'marca' => ['required', 'string', 'max:255'],
            'modelo' => ['required', 'string', 'max:255'],
            'n_serie' => [
                $requiereSerie ? 'required' : 'nullable',
                'string',
                'max:255',
                Rule::unique('dispositivos', 'n_serie'),
            ],
            'ubicacion' => ['required', 'string', Rule::in(Dispositivo::UBICACIONES)],
            'estado' => ['required', Rule::in(Dispositivo::ESTADOS_MANUALES)],
            'fecha_registro' => ['required', 'date'],
            'es_area_comun' => ['nullable', 'boolean'],
            'especificaciones' => ['nullable', 'array'],
            'especificaciones.procesador' => ['nullable', 'string', 'max:255'],
            'especificaciones.ram' => ['nullable', 'string', 'max:50'],
            'especificaciones.almacenamiento' => ['nullable', 'string', 'max:100'],
            'especificaciones.sistema_operativo' => ['nullable', 'string', 'max:100'],
            'especificaciones.puertos_red' => ['nullable', 'string', 'max:50'],
            'especificaciones.velocidad_red' => ['nullable', 'string', 'max:100'],
            'especificaciones.poe' => ['nullable', 'string', 'max:50'],
            'especificaciones.gestion_red' => ['nullable', 'string', 'max:50'],
            'especificaciones.tamano_pantalla' => ['nullable', 'string', 'max:50'],
            'especificaciones.conectores_pantalla' => ['nullable', 'string', 'max:100'],
            'especificaciones.tecnologia_impresion' => ['nullable', 'string', 'max:100'],
            'especificaciones.conectividad_impresion' => ['nullable', 'string', 'max:100'],
            'especificaciones.capacidad_ups' => ['nullable', 'string', 'max:50'],
            'especificaciones.notas_tecnicas' => ['nullable', 'string', 'max:500'],
        ] + GarantiaBienService::reglasValidacion($request) + AsignacionInmediataService::reglasValidacion($request), [
            'n_serie.required' => 'El número de serie es obligatorio para este tipo de equipo.',
            'n_serie.unique' => 'El número de serie ingresado ya está registrado en el inventario (verifique si se encuentra en el archivo de bajas para reactivarlo).',
            'tipo.required' => 'Debe seleccionar un tipo de dispositivo.',
        ] + GarantiaBienService::mensajesValidacion() + AsignacionInmediataService::mensajesValidacion());

        $asignacionPayload = AsignacionInmediataService::resolverYValidarPayload(
            $request,
            (string) $validated['estado'],
            (string) $validated['ubicacion']
        );

        $validated['tipo'] = $tipoNormalizado;
        $validated['marca'] = Dispositivo::normalizarMarca($validated['marca']);
        $validated['especificaciones'] = $this->procesarEspecificaciones($request);
        $validated['creado_por_user_id'] = Auth::id();

        CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_TIPO_DISPOSITIVO, $validated['tipo']);
        CatalogoSistema::registrarSiNoExiste(CatalogoSistema::GRUPO_MARCA, $validated['marca']);

        $esDefectuoso = $validated['estado'] === Dispositivo::ESTADO_DEFECTUOSO;
        $esAreaComunFlag = $asignacionPayload !== null
            ? $asignacionPayload['es_area_comun']
            : $request->boolean('es_area_comun');

        if ($esDefectuoso) {
            $validated['motivo_baja'] = 'Ingresado al inventario en estado Dañado / Defectuoso';
            $validated['baja_por_user_id'] = Auth::id();
            $validated['disponibilidad'] = Dispositivo::DISPONIBILIDAD_NO_APLICA;
        } else {
            $validated['disponibilidad'] = Dispositivo::calcularDisponibilidad(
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
        $dispositivo = DB::transaction(function () use ($request, $validated, $esDefectuoso, $asignacionPayload, &$asignacionCreada): Dispositivo {
            $garantiaAttrs = GarantiaBienService::procesarParaCreacion($request, Auth::id());
            $dispositivo = Dispositivo::create(array_merge($validated, $garantiaAttrs));
            $anio = Carbon::parse($validated['fecha_registro'])->format('Y');
            $dispositivo->etiqueta = 'INV-DIS-'.$anio.'-'.str_pad((string) $dispositivo->id, 4, '0', STR_PAD_LEFT);
            $dispositivo->save();

            if ($esDefectuoso) {
                $dispositivo->delete();
            } elseif ($asignacionPayload !== null) {
                $asignacionCreada = AsignacionInmediataService::crearParaBien(
                    $dispositivo,
                    Asignacion::TIPO_DISPOSITIVO,
                    $asignacionPayload,
                    (string) Auth::user()->name
                );
            }

            return $dispositivo;
        });

        if ($asignacionCreada !== null) {
            AsignacionInmediataService::registrarEnNotificacionSesion(
                $asignacionCreada,
                $dispositivo,
                Asignacion::TIPO_DISPOSITIVO,
                $asignacionPayload['empleado'] ?? null
            );
        }

        if ($request->input('accion_guardar') === 'guardar_y_duplicar') {
            $flashTipo = $esDefectuoso ? 'warning' : 'success';
            $flashMensaje = $esDefectuoso
                ? "Dispositivo {$dispositivo->etiqueta} registrado y trasladado al Archivo de Bajas. Podés registrar la siguiente copia."
                : ($asignacionCreada !== null
                    ? "Dispositivo {$dispositivo->etiqueta} registrado y asignado correctamente. Podés registrar la siguiente copia."
                    : "Dispositivo {$dispositivo->etiqueta} registrado correctamente. Podés registrar la siguiente copia.");

            return redirect()
                ->route('dispositivos.create', ['duplicar' => $dispositivo->id])
                ->with($flashTipo, $flashMensaje);
        }

        if ($esDefectuoso) {
            return redirect()->route('dispositivos.bajas')
                ->with('warning', "Dispositivo {$dispositivo->etiqueta} registrado y trasladado directamente al Archivo de Bajas por haber ingresado en estado Dañado / Defectuoso.");
        }

        $mensajeFinal = $asignacionCreada !== null
            ? "Dispositivo {$dispositivo->etiqueta} registrado y asignado correctamente."
            : "Dispositivo {$dispositivo->etiqueta} registrado correctamente.";

        return redirect()->route('dispositivos.index')->with('success', $mensajeFinal);
    }

    // Mostrar formulario de edición
    public function edit(Dispositivo $dispositivo): View
    {
        Gate::authorize('admin');

        $dispositivo->load(['documentoGarantia']);
        $dispositivo->loadCount(['asignacionesActivas', 'asignacionDetallesActivos']);
        $marcas = Dispositivo::marcasDisponibles();
        $marcasPorTipo = Dispositivo::MARCAS_POR_TIPO;
        $especificacionesPorTipo = CatalogoSistema::especificacionesPorTipo(CatalogoSistema::GRUPO_TIPO_DISPOSITIVO);
        $tiposSerieOpcional = CatalogoSistema::tiposSerieOpcional();
        $documentosGarantia = DocumentoGarantia::listadoParaSelector();

        return view('dispositivos.edit', compact('dispositivo', 'marcas', 'marcasPorTipo', 'especificacionesPorTipo', 'tiposSerieOpcional', 'documentosGarantia'));
    }

    // Actualizar registro
    public function update(Request $request, Dispositivo $dispositivo): RedirectResponse
    {
        Gate::authorize('admin');

        // El tipo de dispositivo es un atributo estructural inmutable tras su registro inicial
        $request->merge([
            'tipo' => $dispositivo->tipo,
            'n_serie' => Dispositivo::normalizarSerie($request->input('n_serie')),
        ]);

        $tieneAsignacionActiva = $dispositivo->estaAsignado();
        $requiereSerie = Dispositivo::requiereSerie($dispositivo->tipo);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'tipo' => ['required', 'string', 'max:100'],
            'marca' => ['required', 'string', 'max:255'],
            'modelo' => ['required', 'string', 'max:255'],
            'n_serie' => [
                $requiereSerie ? 'required' : 'nullable',
                'string',
                'max:255',
                Rule::unique('dispositivos', 'n_serie')->ignore($dispositivo->id),
            ],
            'ubicacion' => ['required', 'string', Rule::in(Dispositivo::UBICACIONES)],
            'estado' => ['nullable', Rule::in(Dispositivo::ESTADOS_MANUALES)],
            'fecha_registro' => ['required', 'date'],
            'es_area_comun' => ['nullable', 'boolean'],
            'especificaciones' => ['nullable', 'array'],
            'especificaciones.procesador' => ['nullable', 'string', 'max:255'],
            'especificaciones.ram' => ['nullable', 'string', 'max:50'],
            'especificaciones.almacenamiento' => ['nullable', 'string', 'max:100'],
            'especificaciones.sistema_operativo' => ['nullable', 'string', 'max:100'],
            'especificaciones.puertos_red' => ['nullable', 'string', 'max:50'],
            'especificaciones.velocidad_red' => ['nullable', 'string', 'max:100'],
            'especificaciones.poe' => ['nullable', 'string', 'max:50'],
            'especificaciones.gestion_red' => ['nullable', 'string', 'max:50'],
            'especificaciones.tamano_pantalla' => ['nullable', 'string', 'max:50'],
            'especificaciones.conectores_pantalla' => ['nullable', 'string', 'max:100'],
            'especificaciones.tecnologia_impresion' => ['nullable', 'string', 'max:100'],
            'especificaciones.conectividad_impresion' => ['nullable', 'string', 'max:100'],
            'especificaciones.capacidad_ups' => ['nullable', 'string', 'max:50'],
            'especificaciones.notas_tecnicas' => ['nullable', 'string', 'max:500'],
        ] + GarantiaBienService::reglasValidacion($request, $dispositivo), [
            'n_serie.required' => 'El número de serie es obligatorio para este tipo de equipo.',
            'n_serie.unique' => 'El número de serie ingresado ya pertenece a otro dispositivo registrado (o archivado en bajas).',
            'tipo.required' => 'Debe seleccionar un tipo de dispositivo.',
        ] + GarantiaBienService::mensajesValidacion());

        $validated['marca'] = Dispositivo::normalizarMarca($validated['marca']);
        $nuevasSpecs = $this->procesarEspecificaciones($request);
        $validated['especificaciones'] = $nuevasSpecs;

        return DB::transaction(function () use ($request, $dispositivo, $validated, $nuevasSpecs): RedirectResponse {
            $dispositivoBloqueado = Dispositivo::lockForUpdate()->findOrFail($dispositivo->id);

            $tieneAsignacionActiva = $dispositivoBloqueado->estaAsignado();
            $tieneMantenimientoActivo = $dispositivoBloqueado->mantenimientoActivo()->exists();

            if (! $tieneAsignacionActiva && ! $tieneMantenimientoActivo && empty($validated['estado'])) {
                return redirect()->back()->withErrors(['estado' => 'El estado físico es obligatorio.'])->withInput();
            }

            if ($tieneMantenimientoActivo) {
                $validated['estado'] = 'En reparación / En revisión';
                $validated['disponibilidad'] = $tieneAsignacionActiva
                    ? Dispositivo::DISPONIBILIDAD_ASIGNADO
                    : Dispositivo::DISPONIBILIDAD_NO_APLICA;
            } elseif ($tieneAsignacionActiva) {
                $validated['ubicacion'] = $dispositivoBloqueado->ubicacion;
                $validated['estado'] = $dispositivoBloqueado->estado;
                $validated['disponibilidad'] = Dispositivo::DISPONIBILIDAD_ASIGNADO;
            } else {
                if ($validated['estado'] === Dispositivo::ESTADO_NUEVO) {
                    if ($dispositivoBloqueado->estado !== Dispositivo::ESTADO_NUEVO) {
                        return redirect()->back()
                            ->withErrors(['estado' => 'Un dispositivo que no se encuentra en estado nuevo no puede cambiar su condición a nuevo.'])
                            ->withInput();
                    }

                    if ($dispositivoBloqueado->asignaciones()->exists()) {
                        return redirect()->back()
                            ->withErrors(['estado' => 'Un dispositivo que ya cuenta con historial de asignaciones no puede volver a registrarse como nuevo.'])
                            ->withInput();
                    }

                    if ($dispositivoBloqueado->mantenimientos()->exists()) {
                        return redirect()->back()
                            ->withErrors(['estado' => 'Un dispositivo con historial de taller o mantenimiento no puede registrarse como nuevo.'])
                            ->withInput();
                    }
                }

                $validated['disponibilidad'] = Dispositivo::calcularDisponibilidad(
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

            $resGarantia = GarantiaBienService::procesarParaActualizacion($request, $dispositivoBloqueado, Auth::id());
            $validated = array_merge($validated, $resGarantia['atributos']);

            $specsAnteriores = $dispositivoBloqueado->especificaciones;
            $cambiosDetectados = HistorialCambioHardware::detectarCambios($specsAnteriores ?? [], $nuevasSpecs ?? []);

            if (! empty($cambiosDetectados)) {
                $asignacionActiva = $dispositivoBloqueado->asignacionActivaActual(['empleado']);

                HistorialCambioHardware::create([
                    'dispositivo_id' => $dispositivoBloqueado->id,
                    'user_id' => Auth::id(),
                    'asignacion_id' => $asignacionActiva?->id,
                    'empleado_id' => $asignacionActiva?->empleado_id,
                    'especificaciones_anteriores' => $specsAnteriores,
                    'especificaciones_nuevas' => $nuevasSpecs,
                    'cambios' => $cambiosDetectados,
                    'motivo' => 'Corrección de captura / Error al ingresar datos',
                ]);
            }

            $dispositivoBloqueado->update($validated);

            if (! $tieneAsignacionActiva && ! $tieneMantenimientoActivo && $validated['estado'] === Dispositivo::ESTADO_DEFECTUOSO) {
                $dispositivoBloqueado->update([
                    'motivo_baja' => 'Actualizado a estado Dañado / Defectuoso en edición de ficha',
                    'baja_por_user_id' => Auth::id(),
                    'disponibilidad' => Dispositivo::DISPONIBILIDAD_NO_APLICA,
                ]);
                $dispositivoBloqueado->delete();

                return redirect()->route('dispositivos.bajas')
                    ->with('warning', "El dispositivo {$dispositivoBloqueado->etiqueta} fue trasladado al Archivo de Bajas por registrar estado Dañado / Defectuoso.");
            }

            if ($request->input('from') === 'historial') {
                return redirect()->route('dispositivos.historial', $dispositivoBloqueado->id)->with('success', 'Dispositivo actualizado correctamente.');
            }

            return redirect()->route('dispositivos.index')->with('success', 'Dispositivo actualizado correctamente.');
        });
    }

    public function show(Dispositivo $dispositivo): RedirectResponse
    {
        return redirect()->route('dispositivos.historial', $dispositivo->id);
    }

    // Dar de baja registro (Soft Delete)
    public function destroy(Request $request, Dispositivo $dispositivo): RedirectResponse
    {
        Gate::authorize('admin');

        $request->merge([
            'motivo_baja' => trim((string) $request->input('motivo_baja')),
        ]);

        $request->validate([
            'motivo_baja' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'motivo_baja.required' => 'Debe ingresar o seleccionar el motivo de la baja del dispositivo.',
            'motivo_baja.min' => 'El motivo de la baja debe contener al menos 3 caracteres.',
            'motivo_baja.max' => 'El motivo de la baja no puede exceder los 500 caracteres.',
        ]);

        return DB::transaction(function () use ($dispositivo, $request): RedirectResponse {
            $dispositivoActualizado = Dispositivo::lockForUpdate()->find($dispositivo->id);

            if (! $dispositivoActualizado) {
                return redirect()->route('dispositivos.index')->with('error', 'El dispositivo ya no existe.');
            }

            $dispositivoActualizado->loadCount(['asignacionesActivas', 'asignacionDetallesActivos']);

            if ($dispositivoActualizado->mantenimientoActivo()->exists()) {
                return redirect()
                    ->route('dispositivos.historial', $dispositivoActualizado->id)
                    ->with('error', 'No se puede dar de baja un dispositivo que tiene un mantenimiento activo en proceso. Finalice o cancele el mantenimiento primero.');
            }

            if (! $dispositivoActualizado->puede_darse_de_baja) {
                return redirect()
                    ->route('dispositivos.index')
                    ->with('error', $dispositivoActualizado->motivo_no_baja ?? 'No se puede dar de baja este dispositivo.');
            }

            $dispositivoActualizado->update([
                'motivo_baja' => (string) $request->input('motivo_baja'),
                'baja_por_user_id' => Auth::id(),
            ]);

            $dispositivoActualizado->delete();

            return redirect()->route('dispositivos.index')->with('success', 'Dispositivo dado de baja correctamente.');
        });
    }

    // Listar dispositivos dados de baja
    public function bajas(Request $request): View
    {
        $query = Dispositivo::onlyTrashed()->with(['dadoDeBajaPor'])->withCount(['asignacionesActivas', 'asignaciones', 'asignacionDetallesActivos', 'asignacionDetalles']);

        if ($request->filled('nombre')) {
            $termino = addcslashes(trim((string) $request->input('nombre')), '%_\\');
            $query->where(function (Builder $q) use ($termino): void {
                $q->where('nombre', 'like', "%{$termino}%")
                    ->orWhere('etiqueta', 'like', "%{$termino}%")
                    ->orWhere('n_serie', 'like', "%{$termino}%");
            });
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', (string) $request->input('tipo'));
        }

        if ($request->filled('marca')) {
            $marca = addcslashes(trim((string) $request->input('marca')), '%_\\');
            $query->where(function (Builder $q) use ($marca): void {
                $q->where('marca', 'like', "%{$marca}%")
                    ->orWhere('modelo', 'like', "%{$marca}%");
            });
        }

        if ($request->filled('ubicacion')) {
            $ubicacion = addcslashes(trim((string) $request->input('ubicacion')), '%_\\');
            $query->where('ubicacion', 'like', "%{$ubicacion}%");
        }

        $hayFiltros = collect($request->only(['nombre', 'tipo', 'marca', 'ubicacion']))
            ->filter(fn ($valor): bool => filled($valor))
            ->isNotEmpty();

        $dispositivos = $query->with(['actaDescarteDetalles.actaDescarte'])->latest('deleted_at')->orderByDesc('id')->paginate(15)->withQueryString();

        $fallbackUrl = route('dispositivos.index');
        $backUrl = $request->filled('return_to')
            ? SmartBack::url($fallbackUrl, (string) $request->query('return_to'))
            : $fallbackUrl;
        $returnToSeguro = $backUrl !== $fallbackUrl ? $backUrl : null;
        $backLabel = $returnToSeguro === null
            ? 'Volver a Inventario de Dispositivos'
            : SmartBack::label($backUrl, 'Volver a Inventario de Dispositivos');

        return view('dispositivos.bajas', compact('dispositivos', 'hayFiltros', 'backUrl', 'backLabel', 'returnToSeguro'));
    }

    // Reactivar dispositivo dado de baja
    public function reactivar(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('admin');

        return DB::transaction(function () use ($request, $id): RedirectResponse {
            $dispositivo = Dispositivo::onlyTrashed()->lockForUpdate()->find($id);

            if (! $dispositivo) {
                return redirect()->route('dispositivos.bajas')->with('info', 'El dispositivo ya fue reactivado o no se encuentra en bajas.');
            }

            if ($actaDescarte = $dispositivo->actaDescarteActiva()) {
                $destino = $request->input('from') === 'historial'
                    ? route('dispositivos.historial', $dispositivo->id)
                    : route('dispositivos.bajas');

                return redirect($destino)->with('error', "No se puede reactivar este dispositivo porque ya cuenta con el Acta de Descarte {$actaDescarte->codigo} vigente.");
            }

            $user = Auth::user();
            if ($dispositivo->plazoReactivacionExpirado($user)) {
                $motivo = $dispositivo->motivoPlazoReactivacionVencido($user);
                $destino = $request->input('from') === 'historial'
                    ? route('dispositivos.historial', $dispositivo->id)
                    : route('dispositivos.bajas');

                return redirect($destino)->with('error', $motivo);
            }

            if ($dispositivo->mantenimientoActivo()->exists()) {
                return redirect()->route('dispositivos.historial', $dispositivo->id)
                    ->with('error', 'Este dispositivo tiene un mantenimiento en proceso en taller. Debe finalizar o cancelar el mantenimiento para reactivarlo.');
            }

            $enviarATaller = $request->boolean('enviar_a_taller');
            $motivoTaller = trim((string) $request->input('motivo_taller'));

            $dispositivo->restore();

            $dispositivo->update([
                'motivo_baja' => null,
                'baja_por_user_id' => null,
                'reactivado_por_user_id' => Auth::id(),
            ]);

            if ($enviarATaller) {
                $estadoPrevio = $dispositivo->estado;
                $dispositivo->estado = 'En reparación / En revisión';
                $dispositivo->disponibilidad = Dispositivo::DISPONIBILIDAD_NO_APLICA;
                $dispositivo->save();

                MantenimientoDispositivo::create([
                    'dispositivo_id' => $dispositivo->id,
                    'user_id' => Auth::id(),
                    'tipo' => MantenimientoDispositivo::TIPO_DIAGNOSTICO,
                    'motivo_falla' => $motivoTaller !== '' ? $motivoTaller : 'Reingreso a taller por reactivación desde archivo de bajas',
                    'estado' => MantenimientoDispositivo::ESTADO_EN_PROCESO,
                    'fecha_inicio' => now(),
                    'estado_fisico_anterior' => $estadoPrevio ?? Dispositivo::ESTADO_DEFECTUOSO,
                    'es_area_comun' => false,
                ]);

                return redirect()->route('dispositivos.historial', ['dispositivo' => $dispositivo->id, 'tab' => 'bitacora'])
                    ->with('success', "Dispositivo {$dispositivo->etiqueta} reactivado y enviado directamente a taller técnico.");
            }

            // Al restaurar, recalcular disponibilidad según su estado físico actual
            $dispositivo->disponibilidad = Dispositivo::calcularDisponibilidad($dispositivo->estado, false, false);
            $dispositivo->save();

            if ($request->input('from') === 'historial') {
                return redirect()->route('dispositivos.historial', $dispositivo->id)
                    ->with('success', "Dispositivo {$dispositivo->etiqueta} reactivado correctamente.");
            }

            return redirect()->route('dispositivos.bajas')->with('success', "Dispositivo {$dispositivo->etiqueta} reactivado correctamente.");
        });
    }

    // Hoja de Vida / Historial del bien
    public function historial(Request $request, Dispositivo $dispositivo): View
    {
        $dispositivo->load([
            'dadoDeBajaPor',
            'reactivadoPor',
            'creadoPor',
            'documentoGarantia.creadoPor',
            'documentoGarantia.actualizadoPor',
            'garantiaRegistradaPor',
            'garantiaActualizadaPor',
        ]);
        $dispositivo->loadCount(['asignacionesActivas', 'asignaciones', 'asignacionDetallesActivos', 'asignacionDetalles']);

        $query = \App\Models\Asignacion::query()
            ->where(function (Builder $q) use ($dispositivo): void {
                $q->where(function (Builder $u) use ($dispositivo): void {
                    $u->where('tipo', \App\Models\Asignacion::TIPO_DISPOSITIVO)
                        ->where('id_referencia', $dispositivo->id);
                })->orWhereHas('detalles', function (Builder $det) use ($dispositivo): void {
                    $det->where('tipo', \App\Models\Asignacion::TIPO_DISPOSITIVO)
                        ->where('dispositivo_id', $dispositivo->id);
                });
            })
            ->with(['empleado', 'devolucion', 'devoluciones.detalles', 'detalles']);

        $totalAsignaciones = (clone $query)->count();
        $totalActivas = (clone $query)->where(function (Builder $q) use ($dispositivo): void {
            $q->where(function (Builder $u): void {
                $u->where('tipo', '!=', \App\Models\Asignacion::TIPO_MULTIPLE)
                    ->whereDoesntHave('devolucion');
            })->orWhereHas('detalles', function (Builder $det) use ($dispositivo): void {
                $det->where('tipo', \App\Models\Asignacion::TIPO_DISPOSITIVO)
                    ->where('dispositivo_id', $dispositivo->id)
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

        $cambiosHardware = $dispositivo->cambiosHardware()
            ->with(['user', 'revertidoPor', 'empleado', 'asignacion'])
            ->get();
        $totalCambiosHardware = $cambiosHardware->count();
        $ultimoCambioVigente = $cambiosHardware->firstWhere('revertido', false);
        $ultimoCambioVigenteId = $ultimoCambioVigente?->id;

        $mantenimientos = $dispositivo->mantenimientos()
            ->with(['user', 'empleado', 'devolucion', 'asignacion.empleado'])
            ->get();

        $mantenimientosAsc = $mantenimientos->sortBy('id')->values();
        foreach ($mantenimientosAsc as $index => $mant) {
            $mant->numero_secuencial = $index + 1;
        }

        $totalMantenimientos = $mantenimientos->count();
        $mantenimientoActivo = $mantenimientos->firstWhere('estado', MantenimientoDispositivo::ESTADO_EN_PROCESO);

        // Numerar secuencialmente por equipo tanto las correcciones como los cambios de hardware
        $correccionesAsc = $cambiosHardware->filter->esCorreccion()->sortBy('id')->values();
        foreach ($correccionesAsc as $index => $c) {
            $c->numero_secuencial = $index + 1;
        }

        $hardwareAsc = $cambiosHardware->filter->esCambioHardware()->sortBy('id')->values();
        foreach ($hardwareAsc as $index => $c) {
            $c->numero_secuencial = $index + 1;
        }

        $totalCorrecciones = $correccionesAsc->count();
        $totalCambiosHardwarePiezas = $hardwareAsc->count();

        // Construir bitácora técnica unificada
        $eventosTecnicos = collect();

        foreach ($mantenimientos as $mant) {
            $eventosTecnicos->push((object) [
                'tipo' => 'mantenimiento',
                'fecha' => $mant->created_at,
                'item' => $mant,
            ]);
        }

        foreach ($cambiosHardware as $cambio) {
            $eventosTecnicos->push((object) [
                'tipo' => $cambio->esCorreccion() ? 'correccion' : 'hardware',
                'fecha' => $cambio->created_at,
                'item' => $cambio,
            ]);
        }

        $eventosTecnicos = $eventosTecnicos->sortByDesc('fecha')->values();
        $totalEventosTecnicos = $eventosTecnicos->count();

        return view('dispositivos.historial', compact(
            'dispositivo',
            'asignaciones',
            'totalAsignaciones',
            'totalDevueltos',
            'hayFiltros',
            'cambiosHardware',
            'totalCambiosHardware',
            'ultimoCambioVigenteId',
            'mantenimientos',
            'totalMantenimientos',
            'mantenimientoActivo',
            'eventosTecnicos',
            'totalEventosTecnicos',
            'totalCorrecciones',
            'totalCambiosHardwarePiezas'
        ));
    }

    /**
     * Revertir una modificación de hardware accidental y restaurar las especificaciones previas.
     * Aplica principio LIFO (Last In, First Out): solo permite revertir la modificación vigente más reciente.
     */
    public function revertirCambioHardware(Request $request, HistorialCambioHardware $cambio): RedirectResponse
    {
        Gate::authorize('admin');

        $request->validate([
            'motivo_reversion' => ['nullable', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($request, $cambio): RedirectResponse {
            $cambioBloqueado = HistorialCambioHardware::lockForUpdate()->find($cambio->id);

            if (! $cambioBloqueado) {
                return back()->with('error', 'El registro de modificación no existe.');
            }

            if ($cambioBloqueado->revertido) {
                return back()->with('error', 'Esta modificación de hardware ya fue revertida previamente.');
            }

            $dispositivo = Dispositivo::lockForUpdate()->find($cambioBloqueado->dispositivo_id);
            if (! $dispositivo) {
                return back()->with('error', 'El dispositivo asociado ya no existe.');
            }

            // Integridad LIFO: Solo se puede revertir la modificación vigente más reciente
            $hayPosterioresVigentes = $dispositivo->cambiosHardware()
                ->where('revertido', false)
                ->where('id', '>', $cambioBloqueado->id)
                ->exists();

            if ($hayPosterioresVigentes) {
                return back()->with('error', 'No se puede revertir este cambio porque existen modificaciones posteriores vigentes. Debe revertir los cambios en orden inverso (del más reciente al más antiguo).');
            }

            $dispositivo->update([
                'especificaciones' => $cambioBloqueado->especificaciones_anteriores,
            ]);

            $motivoRaw = $request->filled('motivo_reversion')
                ? trim((string) $request->input('motivo_reversion'))
                : 'Reversión de cambio de hardware por error de captura';

            $cambioBloqueado->update([
                'revertido' => true,
                'revertido_por' => Auth::id(),
                'revertido_at' => now(),
                'motivo_reversion' => Str::limit($motivoRaw, 500, ''),
            ]);

            return redirect()->route('dispositivos.historial', ['dispositivo' => $dispositivo->id, 'tab' => 'bitacora'])
                ->with('success', 'La modificación de hardware fue revertida exitosamente y se restauraron las especificaciones anteriores.');
        });
    }

    /**
     * Generar comprobante / constancia institucional en PDF de un cambio de hardware.
     * Accesible a cualquier usuario autenticado (lectores/auditores), en paridad con las actas de entrega/devolución.
     */
    public function constanciaCambioHardwarePdf(HistorialCambioHardware $cambio)
    {
        if ($cambio->esCorreccion()) {
            return redirect()->back()
                ->with('warning', 'Las correcciones ortográficas o de captura no generan constancia de cambio de hardware. La constancia PDF aplica exclusivamente para sustituciones y mejoras físicas realizadas en taller.');
        }

        $cambio->load(['dispositivo', 'user', 'empleado', 'revertidoPor']);

        $numeroSecuencial = HistorialCambioHardware::where('dispositivo_id', $cambio->dispositivo_id)
            ->where('id', '<=', $cambio->id)
            ->get()
            ->filter->esCambioHardware()
            ->count();

        $cambio->numero_secuencial = max(1, $numeroSecuencial);

        $pdf = Pdf::loadView('dispositivos.constancia_hardware_pdf', compact('cambio'))
            ->setPaper('letter', 'portrait');

        $nombreArchivo = 'Constancia_Hardware_'.($cambio->dispositivo->etiqueta ?? 'DIS').'_'.$cambio->created_at->format('Ymd_His').'.pdf';

        return $pdf->stream($nombreArchivo);
    }

    /**
     * Limpia y estructura el arreglo de especificaciones técnicas descartando valores vacíos,
     * aplicando whitelist por categoría de hardware para evitar residuos al cambiar de tipo
     * y reemplazando las opciones personalizadas ('Otro') por el texto ingresado.
     */
    private function procesarEspecificaciones(Request $request): ?array
    {
        $raw = $request->input('especificaciones', []);
        if (! is_array($raw)) {
            return null;
        }

        $categoria = Dispositivo::obtenerCategoriaHardware($request->input('tipo'));
        $porCategoria = [
            'computadora' => ['procesador', 'ram', 'almacenamiento', 'sistema_operativo'],
            'red' => ['puertos_red', 'velocidad_red', 'poe', 'gestion_red'],
            'pantalla' => ['tamano_pantalla', 'conectores_pantalla'],
            'impresion' => ['tecnologia_impresion', 'conectividad_impresion'],
            'ups' => ['capacidad_ups'],
        ];

        // Claves dinámicas configuradas en Catálogos del Sistema para este tipo
        $tipoActual = trim((string) $request->input('tipo'));
        $mapaDinamico = CatalogoSistema::especificacionesPorTipo(CatalogoSistema::GRUPO_TIPO_DISPOSITIVO);
        $clavesDinamicas = [];
        foreach ($mapaDinamico[$tipoActual] ?? [] as $campoDin) {
            if (! empty($campoDin['clave'])) {
                $clavesDinamicas[] = (string) $campoDin['clave'];
            }
        }

        // Definir claves permitidas para la categoría seleccionada + dinámicas del catálogo + notas técnicas
        $permitidas = array_values(array_unique(array_merge(
            $porCategoria[$categoria] ?? array_merge(...array_values($porCategoria)),
            $clavesDinamicas,
            ['notas_tecnicas']
        )));

        // Incluir claves temporales *_otro solo para los campos permitidos
        $permitidasConOtro = $permitidas;
        foreach ($permitidas as $campo) {
            $permitidasConOtro[] = "{$campo}_otro";
        }

        // Whitelist estricto: descarta claves desconocidas o inyectadas
        $raw = collect($raw)->only($permitidasConOtro)->all();

        $camposConOtro = [
            'ram',
            'almacenamiento',
            'sistema_operativo',
            'puertos_red',
            'velocidad_red',
            'poe',
            'tamano_pantalla',
            'tecnologia_impresion',
            'conectividad_impresion',
            'capacidad_ups',
        ];

        foreach ($camposConOtro as $campo) {
            $campoOtro = "{$campo}_otro";
            if (isset($raw[$campo]) && $raw[$campo] === 'Otro') {
                $raw[$campo] = ! empty($raw[$campoOtro]) ? trim((string) $raw[$campoOtro]) : null;
            }
            unset($raw[$campoOtro]);
        }

        $filtradas = collect($raw)
            ->only($permitidas)
            ->map(fn ($valor) => is_string($valor) ? trim($valor) : $valor)
            ->filter(fn ($valor) => filled($valor) && $valor !== 'Otro')
            ->all();

        return empty($filtradas) ? null : $filtradas;
    }
}
