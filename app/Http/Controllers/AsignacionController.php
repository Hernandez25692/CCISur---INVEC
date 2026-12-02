<?php

namespace App\Http\Controllers;

use App\Exports\AsignacionesExport;
use App\Models\Asignacion;
use App\Models\Dispositivo;
use App\Models\Empleado;
use App\Models\Mobiliario;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class AsignacionController extends Controller
{
    /**
     * Listar asignaciones según el filtro de estado (activas por defecto, o anuladas/todas).
     */
    public function index(Request $request): View
    {
        $tipo = $request->input('tipo');
        $sede = $request->input('sede');
        $buscar = trim((string) $request->input('buscar'));
        $estadoActa = $request->input('estado_acta', 'activas');

        // Métricas de inventario activo y archivo
        $totalActivas = Asignacion::activas()->count();
        $totalAnuladas = Asignacion::onlyTrashed()->count();
        $totalDispositivos = Asignacion::activas()->where('tipo', Asignacion::TIPO_DISPOSITIVO)->count();
        $totalMobiliario = Asignacion::activas()->where('tipo', Asignacion::TIPO_MOBILIARIO)->count();
        $totalCustodios = Asignacion::activas()->whereNotNull('empleado_id')->distinct('empleado_id')->count('empleado_id');

        // Determinar alcance de la consulta
        if ($estadoActa === 'anuladas') {
            $query = Asignacion::onlyTrashed()->with(['anuladoPor', 'empleado', 'mobiliario', 'dispositivo', 'detalles.dispositivo', 'detalles.mobiliario', 'devoluciones']);
        } elseif ($estadoActa === 'todas') {
            // Historial de asignaciones: Activas en custodia + Anuladas (excluye devueltas que pertenecen a Devoluciones)
            $query = Asignacion::withTrashed()
                ->where(function ($q) {
                    $q->activas()
                        ->orWhereNotNull('asignacions.deleted_at');
                })
                ->with(['anuladoPor', 'empleado', 'mobiliario', 'dispositivo', 'detalles.dispositivo', 'detalles.mobiliario', 'devoluciones']);
        } else {
            $query = Asignacion::activas()->with(['empleado', 'mobiliario', 'dispositivo', 'detalles.dispositivo', 'detalles.mobiliario', 'devoluciones']);
        }

        // Filtro por tipo de bien
        if ($tipo && in_array($tipo, [Asignacion::TIPO_MOBILIARIO, Asignacion::TIPO_DISPOSITIVO], true)) {
            $query->where(function ($q) use ($tipo, $estadoActa): void {
                $q->where('tipo', $tipo)
                    ->orWhere(function ($sub) use ($tipo, $estadoActa): void {
                        $sub->where('tipo', Asignacion::TIPO_MULTIPLE)
                            ->whereHas('detalles', function ($d) use ($tipo, $estadoActa): void {
                                $d->where('tipo', $tipo);
                                if ($estadoActa === 'activas') {
                                    $d->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
                                }
                            });
                    });
            });
        }

        // Filtro por sede institucional
        if ($sede && in_array($sede, Empleado::UBICACIONES, true)) {
            $query->where(function ($q) use ($sede, $estadoActa): void {
                $q->whereHas('empleado', fn ($sub) => $sub->where('ubicacion', $sede))
                    ->orWhereHas('mobiliario', fn ($sub) => $sub->where('ubicacion', $sede))
                    ->orWhereHas('dispositivo', fn ($sub) => $sub->where('ubicacion', $sede))
                    ->orWhereHas('detalles', function ($sub) use ($sede, $estadoActa): void {
                        if ($estadoActa === 'activas') {
                            $sub->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
                        }
                        $sub->where(function ($w) use ($sede): void {
                            $w->whereHas('mobiliario', fn ($m) => $m->where('ubicacion', $sede))
                                ->orWhereHas('dispositivo', fn ($d) => $d->where('ubicacion', $sede));
                        });
                    });
            });
        }

        // Filtro por rango de fechas válidas de forma segura (sin errores 500 por manipulación)
        $fechaInicio = rescue(fn () => $request->filled('fecha_inicio') ? $request->date('fecha_inicio') : null);
        $fechaFin = rescue(fn () => $request->filled('fecha_fin') ? $request->date('fecha_fin') : null);

        if ($fechaInicio && $fechaFin && $fechaInicio->gt($fechaFin)) {
            [$fechaInicio, $fechaFin] = [$fechaFin, $fechaInicio];
        }

        if ($fechaInicio) {
            $query->whereDate('fecha_entrega', '>=', $fechaInicio);
        }

        if ($fechaFin) {
            $query->whereDate('fecha_entrega', '<=', $fechaFin);
        }

        // Búsqueda inteligente con escape de comodines
        if ($buscar !== '') {
            $buscarSafe = addcslashes($buscar, '%_\\');
            $buscarIdentidad = addcslashes(Empleado::normalizarIdentidad($buscar), '%_\\');

            $query->where(function ($q) use ($buscarSafe, $buscarIdentidad, $estadoActa): void {
                $q->whereHas('empleado', function ($sub) use ($buscarSafe, $buscarIdentidad): void {
                    $sub->where('nombre_completo', 'like', "%{$buscarSafe}%")
                        ->orWhere('identidad', 'like', "%{$buscarSafe}%")
                        ->orWhere('codigo', 'like', "%{$buscarSafe}%");

                    if ($buscarIdentidad !== '' && $buscarIdentidad !== $buscarSafe) {
                        $sub->orWhere('identidad', 'like', "%{$buscarIdentidad}%");
                    }
                })
                    ->orWhere('area', 'like', "%{$buscarSafe}%")
                    ->orWhere('motivo_anulacion', 'like', "%{$buscarSafe}%")
                    ->orWhereHas('mobiliario', function ($sub) use ($buscarSafe): void {
                        $sub->where('etiqueta', 'like', "%{$buscarSafe}%")
                            ->orWhere('nombre', 'like', "%{$buscarSafe}%");
                    })
                    ->orWhereHas('dispositivo', function ($sub) use ($buscarSafe): void {
                        $sub->where('etiqueta', 'like', "%{$buscarSafe}%")
                            ->orWhere('nombre', 'like', "%{$buscarSafe}%")
                            ->orWhere('n_serie', 'like', "%{$buscarSafe}%");
                    })
                    ->orWhereHas('detalles', function ($sub) use ($buscarSafe, $estadoActa): void {
                        if ($estadoActa === 'activas') {
                            $sub->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
                        }
                        $sub->where(function ($w) use ($buscarSafe): void {
                            $w->whereHas('mobiliario', function ($m) use ($buscarSafe): void {
                                $m->where('etiqueta', 'like', "%{$buscarSafe}%")
                                    ->orWhere('nombre', 'like', "%{$buscarSafe}%");
                            })->orWhereHas('dispositivo', function ($d) use ($buscarSafe): void {
                                $d->where('etiqueta', 'like', "%{$buscarSafe}%")
                                    ->orWhere('nombre', 'like', "%{$buscarSafe}%")
                                    ->orWhere('n_serie', 'like', "%{$buscarSafe}%");
                            });
                        });
                    });
            });
        }

        $asignaciones = $query->latest('id')->paginate(15)->withQueryString();

        return view('asignaciones.index', compact(
            'asignaciones',
            'tipo',
            'sede',
            'buscar',
            'estadoActa',
            'totalActivas',
            'totalAnuladas',
            'totalDispositivos',
            'totalMobiliario',
            'totalCustodios'
        ));
    }

    /**
     * Listar archivo histórico exclusivo de asignaciones anuladas (dadas de baja).
     */
    public function bajas(Request $request): View
    {
        $tipo = $request->input('tipo');
        $buscar = trim((string) $request->input('buscar'));
        // Este listado solo contiene actas anuladas; se fija el alcance para los filtros por detalle.
        $estadoActa = 'anuladas';
        $totalAnuladas = Asignacion::onlyTrashed()->count();

        $query = Asignacion::onlyTrashed()->with([
            'anuladoPor',
            'empleado',
            'mobiliario.mantenimientoActivo',
            'dispositivo.mantenimientoActivo',
            'detalles.dispositivo.mantenimientoActivo',
            'detalles.mobiliario.mantenimientoActivo',
        ]);

        if ($tipo && in_array($tipo, [Asignacion::TIPO_MOBILIARIO, Asignacion::TIPO_DISPOSITIVO], true)) {
            $query->where(function ($q) use ($tipo): void {
                $q->where('tipo', $tipo)
                    ->orWhere(function ($sub) use ($tipo): void {
                        $sub->where('tipo', Asignacion::TIPO_MULTIPLE)
                            ->whereHas('detalles', fn ($d) => $d->where('tipo', $tipo));
                    });
            });
        }

        $fechaInicio = rescue(fn () => $request->filled('fecha_inicio') ? $request->date('fecha_inicio') : null);
        $fechaFin = rescue(fn () => $request->filled('fecha_fin') ? $request->date('fecha_fin') : null);

        if ($fechaInicio && $fechaFin && $fechaInicio->gt($fechaFin)) {
            [$fechaInicio, $fechaFin] = [$fechaFin, $fechaInicio];
        }

        if ($fechaInicio) {
            $query->whereDate('deleted_at', '>=', $fechaInicio);
        }

        if ($fechaFin) {
            $query->whereDate('deleted_at', '<=', $fechaFin);
        }

        if ($buscar !== '') {
            $buscarSafe = addcslashes($buscar, '%_\\');
            $buscarIdentidad = addcslashes(Empleado::normalizarIdentidad($buscar), '%_\\');

            $query->where(function ($q) use ($buscarSafe, $buscarIdentidad, $estadoActa): void {
                $q->whereHas('empleado', function ($sub) use ($buscarSafe, $buscarIdentidad): void {
                    $sub->where('nombre_completo', 'like', "%{$buscarSafe}%")
                        ->orWhere('identidad', 'like', "%{$buscarSafe}%")
                        ->orWhere('codigo', 'like', "%{$buscarSafe}%");

                    if ($buscarIdentidad !== '' && $buscarIdentidad !== $buscarSafe) {
                        $sub->orWhere('identidad', 'like', "%{$buscarIdentidad}%");
                    }
                })
                    ->orWhere('area', 'like', "%{$buscarSafe}%")
                    ->orWhere('motivo_anulacion', 'like', "%{$buscarSafe}%")
                    ->orWhereHas('anuladoPor', function ($sub) use ($buscarSafe): void {
                        $sub->where('name', 'like', "%{$buscarSafe}%");
                    })
                    ->orWhereHas('mobiliario', function ($sub) use ($buscarSafe): void {
                        $sub->where('etiqueta', 'like', "%{$buscarSafe}%")
                            ->orWhere('nombre', 'like', "%{$buscarSafe}%");
                    })
                    ->orWhereHas('dispositivo', function ($sub) use ($buscarSafe): void {
                        $sub->where('etiqueta', 'like', "%{$buscarSafe}%")
                            ->orWhere('nombre', 'like', "%{$buscarSafe}%")
                            ->orWhere('n_serie', 'like', "%{$buscarSafe}%");
                    })
                    ->orWhereHas('detalles', function ($sub) use ($buscarSafe, $estadoActa): void {
                        if ($estadoActa === 'activas') {
                            $sub->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
                        }
                        $sub->where(function ($w) use ($buscarSafe): void {
                            $w->whereHas('mobiliario', function ($m) use ($buscarSafe): void {
                                $m->where('etiqueta', 'like', "%{$buscarSafe}%")
                                    ->orWhere('nombre', 'like', "%{$buscarSafe}%");
                            })->orWhereHas('dispositivo', function ($d) use ($buscarSafe): void {
                                $d->where('etiqueta', 'like', "%{$buscarSafe}%")
                                    ->orWhere('nombre', 'like', "%{$buscarSafe}%")
                                    ->orWhere('n_serie', 'like', "%{$buscarSafe}%");
                            });
                        });
                    });
            });
        }

        $asignaciones = $query->latest('deleted_at')->paginate(15)->withQueryString();

        // Precálculo masivo en 1 sola consulta para evitar N+1 al evaluar asignaciones activas
        $dispositivoIds = [];
        $mobiliarioIds = [];
        foreach ($asignaciones as $asig) {
            if ($asig->tipo === Asignacion::TIPO_DISPOSITIVO) {
                $dispositivoIds[] = $asig->id_referencia;
            } else {
                $mobiliarioIds[] = $asig->id_referencia;
            }
        }
        $dispositivoIds = array_values(array_unique(array_filter($dispositivoIds)));
        $mobiliarioIds = array_values(array_unique(array_filter($mobiliarioIds)));

        $asignacionesActivas = Asignacion::whereDoesntHave('devolucion')
            ->where(function ($q) use ($dispositivoIds, $mobiliarioIds) {
                if (! empty($dispositivoIds)) {
                    $q->orWhere(fn ($sub) => $sub->where('tipo', Asignacion::TIPO_DISPOSITIVO)->whereIn('id_referencia', $dispositivoIds));
                }
                if (! empty($mobiliarioIds)) {
                    $q->orWhere(fn ($sub) => $sub->where('tipo', Asignacion::TIPO_MOBILIARIO)->whereIn('id_referencia', $mobiliarioIds));
                }
            })
            ->get(['id', 'tipo', 'id_referencia'])
            ->groupBy(fn ($a) => "{$a->tipo}_{$a->id_referencia}");

        foreach ($asignaciones as $asig) {
            $clave = "{$asig->tipo}_{$asig->id_referencia}";
            $tieneActiva = $asignacionesActivas->has($clave);
            $asig->evaluarReactivabilidad($request->user(), $tieneActiva);
        }

        return view('asignaciones.bajas', compact('asignaciones', 'tipo', 'buscar', 'totalAnuladas'));
    }

    /**
     * Exportar asignaciones según los filtros aplicados a Excel.
     */
    public function exportar(Request $request)
    {
        return Excel::download(new AsignacionesExport($request), 'reporte_asignaciones.xlsx');
    }

    /**
     * Exportar archivo exclusivo de asignaciones anuladas a Excel.
     */
    public function exportarBajas(Request $request)
    {
        $request->merge(['estado_acta' => 'anuladas']);

        return Excel::download(new AsignacionesExport($request), 'asignaciones_anuladas.xlsx');
    }

    /**
     * Formulario para nueva asignación.
     */
    public function create(Request $request): View
    {
        Gate::authorize('admin');

        $tipo = in_array($request->query('tipo'), [Asignacion::TIPO_MOBILIARIO, Asignacion::TIPO_DISPOSITIVO], true)
            ? $request->query('tipo')
            : Asignacion::TIPO_DISPOSITIVO;

        $id_referencia = filter_var($request->query('id'), FILTER_VALIDATE_INT) ?: null;

        // Cargar colaboradores activos con identidad formateada y versión corrida para búsqueda
        $empleados = Empleado::orderBy('nombre_completo')
            ->get(['id', 'codigo', 'nombre_completo', 'identidad', 'gerencia', 'ubicacion'])
            ->map(fn (Empleado $emp): array => [
                'id' => $emp->id,
                'codigo' => $emp->codigo,
                'nombre_completo' => $emp->nombre_completo,
                'identidad' => $emp->identidad_formateada,
                'identidad_raw' => Empleado::normalizarIdentidad($emp->identidad),
                'gerencia' => $emp->gerencia,
                'ubicacion' => $emp->ubicacion,
            ]);

        // Categorías institucionales predefinidas
        $categoriasDispositivos = Dispositivo::tiposDisponibles();
        $categoriasMobiliario = Mobiliario::tiposDisponibles();

        // Preselección si viene por URL
        $itemPreseleccionado = null;
        if ($id_referencia) {
            $itemPreseleccionado = $tipo === Asignacion::TIPO_MOBILIARIO
                ? Mobiliario::find($id_referencia)
                : Dispositivo::find($id_referencia);

            if ($itemPreseleccionado && ! $itemPreseleccionado->puede_asignarse) {
                $itemPreseleccionado = null;
                $id_referencia = null;
            }
        }

        $destinoSugerido = ($itemPreseleccionado && $itemPreseleccionado->esEquipoAreaComun())
            ? 'area_comun'
            : 'empleado';

        // Bienes actualmente disponibles (tanto generales como exclusivos de área común)
        $dispositivosDisponibles = Dispositivo::disponibles()
            ->orWhere(function ($q) use ($id_referencia, $tipo): void {
                if ($tipo === Asignacion::TIPO_DISPOSITIVO && $id_referencia) {
                    $q->where('id', $id_referencia);
                }
            })
            ->get(['id', 'nombre', 'tipo', 'marca', 'modelo', 'n_serie', 'estado', 'disponibilidad', 'etiqueta', 'ubicacion', 'especificaciones'])
            ->map(fn (Dispositivo $d): array => [
                'id' => $d->id,
                'nombre' => $d->nombre,
                'tipo' => $d->tipo,
                'marca' => $d->marca,
                'modelo' => $d->modelo,
                'n_serie' => $d->n_serie,
                'estado' => $d->estado,
                'etiqueta' => $d->etiqueta,
                'es_area_comun' => $d->esEquipoAreaComun(),
                'ubicacion' => $d->ubicacion,
                'especificaciones' => $d->especificaciones_texto,
            ]);

        $mobiliarioDisponible = Mobiliario::disponibles()
            ->orWhere(function ($q) use ($id_referencia, $tipo): void {
                if ($tipo === Asignacion::TIPO_MOBILIARIO && $id_referencia) {
                    $q->where('id', $id_referencia);
                }
            })
            ->get(['id', 'nombre', 'tipo', 'estado', 'disponibilidad', 'etiqueta', 'ubicacion'])
            ->map(fn (Mobiliario $m): array => [
                'id' => $m->id,
                'nombre' => $m->nombre,
                'tipo' => $m->tipo,
                'estado' => $m->estado,
                'etiqueta' => $m->etiqueta,
                'es_area_comun' => $m->esEquipoAreaComun(),
                'ubicacion' => $m->ubicacion,
            ]);

        $espaciosComunes = Asignacion::espaciosComunesDisponibles();

        return view('asignaciones.create', compact(
            'tipo',
            'id_referencia',
            'destinoSugerido',
            'empleados',
            'categoriasDispositivos',
            'categoriasMobiliario',
            'dispositivosDisponibles',
            'mobiliarioDisponible',
            'espaciosComunes'
        ));
    }

    /**
     * Guardar nueva asignación.
     */
    /**
     * Guardar nueva asignación (soporta un solo bien o múltiples bienes en una misma acta).
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        $validated = $request->validate([
            'tipo' => ['nullable', 'string', Rule::in([Asignacion::TIPO_MOBILIARIO, Asignacion::TIPO_DISPOSITIVO])],
            'id_referencia' => ['nullable', 'integer', 'min:1'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.tipo' => ['required_with:items', 'string', Rule::in([Asignacion::TIPO_MOBILIARIO, Asignacion::TIPO_DISPOSITIVO])],
            'items.*.id' => ['required_with:items', 'integer', 'min:1'],
            'destino' => ['required', 'string', Rule::in(['empleado', 'area_comun'])],
            'empleado_id' => [
                Rule::requiredIf($request->input('destino') === 'empleado'),
                'nullable',
                Rule::exists('empleados', 'id')->whereNull('deleted_at'),
            ],
            'area' => ['required', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'fecha_entrega' => ['required', 'date'],
            'entregado_por' => ['nullable', 'string', 'max:255'],
        ], [
            'destino.required' => 'Indique si el bien se asigna a un colaborador o a un área común.',
            'empleado_id.required_if' => 'Debe seleccionar al colaborador responsable del bien.',
            'empleado_id.exists' => 'El colaborador seleccionado no existe o se encuentra inactivo.',
            'area.required' => 'El área o departamento es obligatorio.',
            'fecha_entrega.required' => 'La fecha de entrega es obligatoria.',
            'entregado_por.required' => 'Indique el nombre de la persona que entrega el bien.',
        ]);

        // Construir la lista de bienes a procesar (compatible con items[] y con tipo/id_referencia unitario)
        $itemsPayload = $request->input('items');
        $listaItems = [];

        if (is_array($itemsPayload) && count($itemsPayload) > 0) {
            foreach ($itemsPayload as $it) {
                if (! empty($it['tipo']) && ! empty($it['id'])) {
                    $listaItems[] = [
                        'tipo' => $it['tipo'],
                        'id' => (int) $it['id'],
                    ];
                }
            }
        } elseif (! empty($validated['tipo']) && ! empty($validated['id_referencia'])) {
            $listaItems[] = [
                'tipo' => $validated['tipo'],
                'id' => (int) $validated['id_referencia'],
            ];
        }

        if (empty($listaItems)) {
            return redirect()->back()->withInput()->with('error', 'Debe seleccionar al menos un bien para asignar.');
        }

        $validated['entregado_por'] = Auth::user()->name;

        $esAreaComun = $validated['destino'] === 'area_comun';
        $empleado = null;

        // Si es a un colaborador, asegurar el área con la gerencia real del empleado en el servidor
        if (! $esAreaComun) {
            $empleado = Empleado::findOrFail($validated['empleado_id']);
            $validated['area'] = $empleado->gerencia ?? $validated['area'];
        } else {
            $validated['area'] = Asignacion::normalizarAreaComun((string) $validated['area']);
            if ($validated['area'] === '') {
                return redirect()->back()->withInput()->with('error', 'Debe seleccionar o registrar un espacio común válido.');
            }
            \App\Models\CatalogoSistema::registrarSiNoExiste(\App\Models\CatalogoSistema::GRUPO_ESPACIO_COMUN, $validated['area']);
        }

        $errorMensaje = null;
        $asignacionIdCreada = null;

        try {
            DB::transaction(function () use ($validated, $esAreaComun, $empleado, $listaItems, &$asignacionIdCreada): void {
                $bienesCargados = [];

                // 1. Validar y bloquear cada bien antes de asignar
                foreach ($listaItems as $it) {
                    $query = $it['tipo'] === Asignacion::TIPO_MOBILIARIO
                        ? Mobiliario::query()
                        : Dispositivo::query();

                    $item = $query->lockForUpdate()->find($it['id']);

                    if (! $item) {
                        throw new \RuntimeException("El bien seleccionado ({$it['tipo']} #{$it['id']}) no existe en el inventario.");
                    }

                    if (! $esAreaComun && $empleado && $item->ubicacion !== $empleado->ubicacion) {
                        throw new \RuntimeException("El bien {$item->etiqueta} ({$item->nombre}) pertenece a la Sede {$item->ubicacion} y no puede asignarse a un colaborador de la Sede {$empleado->ubicacion}.");
                    }

                    if ($esAreaComun && ! empty($bienesCargados)) {
                        $sedeBase = $bienesCargados[0]['modelo']->ubicacion;
                        if ($sedeBase && $item->ubicacion && $item->ubicacion !== $sedeBase) {
                            throw new \RuntimeException("El bien {$item->etiqueta} ({$item->nombre}) pertenece a la Sede {$item->ubicacion} y no puede mezclarse con bienes de la Sede {$sedeBase} en una misma acta de Área Común.");
                        }
                    }

                    if (! $item->puedeAsignarseA($validated['destino'])) {
                        if ($validated['destino'] === 'empleado' && $item->esEquipoAreaComun()) {
                            throw new \RuntimeException("El bien {$item->etiqueta} ({$item->nombre}) fue registrado para uso exclusivo en áreas comunes o infraestructura.");
                        }

                        throw new \RuntimeException("El bien {$item->etiqueta} ({$item->nombre}) no está disponible para asignación.");
                    }

                    $bienesCargados[] = [
                        'tipo' => $it['tipo'],
                        'modelo' => $item,
                    ];
                }

                // 2. Crear cabecera del acta de asignación
                $primerBien = $bienesCargados[0]['modelo'];
                $esUnitario = count($bienesCargados) === 1;

                $asignacion = Asignacion::create([
                    'tipo' => $esUnitario ? $bienesCargados[0]['tipo'] : 'multiple',
                    'id_referencia' => $esUnitario ? $primerBien->id : null,
                    'mobiliario_id' => ($esUnitario && $bienesCargados[0]['tipo'] === Asignacion::TIPO_MOBILIARIO) ? $primerBien->id : null,
                    'dispositivo_id' => ($esUnitario && $bienesCargados[0]['tipo'] === Asignacion::TIPO_DISPOSITIVO) ? $primerBien->id : null,
                    'es_area_comun' => $esAreaComun,
                    'empleado_id' => $esAreaComun ? null : (int) $validated['empleado_id'],
                    'area' => $validated['area'],
                    'observaciones' => $validated['observaciones'] ?? null,
                    'fecha_entrega' => $validated['fecha_entrega'],
                    'entregado_por' => $validated['entregado_por'],
                ]);

                $asignacionIdCreada = $asignacion->id;

                // 3. Crear detalles y actualizar disponibilidad de cada bien
                foreach ($bienesCargados as $b) {
                    $m = $b['modelo'];
                    $t = $b['tipo'];

                    \App\Models\AsignacionDetalle::create([
                        'asignacion_id' => $asignacion->id,
                        'tipo' => $t,
                        'dispositivo_id' => $t === Asignacion::TIPO_DISPOSITIVO ? $m->id : null,
                        'mobiliario_id' => $t === Asignacion::TIPO_MOBILIARIO ? $m->id : null,
                        'estado_entregado' => $m->estado,
                        'estado_custodia' => \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA,
                    ]);

                    $m->disponibilidad = $m::DISPONIBILIDAD_ASIGNADO;
                    $m->save();
                }
            });
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('asignaciones.show', $asignacionIdCreada)
            ->with('success', 'Acta de asignación registrada exitosamente.');
    }

    /**
     * Mostrar detalles de la asignación.
     */
    public function show(Asignacion $asignacion): View
    {
        $asignacion->load([
            'anuladoPor',
            'empleado',
            'mobiliario.mantenimientoActivo',
            'dispositivo.mantenimientoActivo',
            'detalles.dispositivo.mantenimientoActivo',
            'detalles.mobiliario.mantenimientoActivo',
            'detalles.devolucionDetalle.devolucion',
            'devoluciones.anuladoPor',
        ]);

        $item = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
            ? Mobiliario::withTrashed()->find($asignacion->id_referencia)
            : Dispositivo::withTrashed()->find($asignacion->id_referencia);

        if (! $item && $asignacion->detalles->isNotEmpty()) {
            $item = $asignacion->detalles->first()->bien;
        }

        return view('asignaciones.show', compact('asignacion', 'item'));
    }

    /**
     * Anular asignación por error humano (requiere contraseña y motivo, aplica Soft Delete con trazabilidad atómica).
     */
    public function destroy(Request $request, Asignacion $asignacion): RedirectResponse
    {
        Gate::authorize('admin');

        if (! $asignacion->puedeSerAnuladaPor($request->user())) {
            return redirect()->back()->with('error', $asignacion->motivoNoAnulable($request->user()) ?? 'Acción denegada: El plazo de gracia para anulación ha expirado.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
            'motivo_anulacion' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'password.required' => 'Debe ingresar su contraseña de usuario para autorizar la anulación de esta asignación.',
            'motivo_anulacion.required' => 'Debe ingresar el motivo por el cual se anula la asignación.',
            'motivo_anulacion.min' => 'El motivo de anulación debe contener al menos 5 caracteres.',
        ]);

        if (! Hash::check($validated['password'], $request->user()->password)) {
            return redirect()->back()->with('error', 'La contraseña ingresada es incorrecta. La asignación NO fue anulada.');
        }

        $error = DB::transaction(function () use ($asignacion, $request, $validated): ?string {
            $asignacionBloqueada = Asignacion::where('id', $asignacion->id)->lockForUpdate()->firstOrFail();

            if (! $asignacionBloqueada->puedeSerAnuladaPor($request->user())) {
                return $asignacionBloqueada->motivoNoAnulable($request->user()) ?? 'Acción denegada: El plazo de gracia para anulación ha expirado.';
            }

            if ($asignacionBloqueada->devolucion()->exists()) {
                return 'Acción denegada: No se puede anular una asignación que ya cuenta con un acta de devolución formal registrada.';
            }

            if ($asignacionBloqueada->esMultiple() || ($asignacionBloqueada->id_referencia === null && $asignacionBloqueada->detalles()->exists())) {
                $detalles = $asignacionBloqueada->detalles()->get();
                $bienes = [];
                foreach ($detalles as $det) {
                    $bien = $det->tipo === Asignacion::TIPO_MOBILIARIO
                        ? Mobiliario::where('id', $det->mobiliario_id)->lockForUpdate()->first()
                        : Dispositivo::where('id', $det->dispositivo_id)->lockForUpdate()->first();

                    if ($bien && $bien->estaEnMantenimiento()) {
                        $etiqueta = $bien->etiqueta ?? 'Sin etiqueta';

                        return "Acción denegada: No se puede anular la asignación mientras el bien ({$etiqueta}) se encuentre en taller o mantenimiento activo.";
                    }
                    if ($bien) {
                        $bienes[] = $bien;
                    }
                }

                $asignacionBloqueada->motivo_anulacion = $validated['motivo_anulacion'];
                $asignacionBloqueada->anulado_por_user_id = $request->user()->id;
                $asignacionBloqueada->save();
                $asignacionBloqueada->delete();

                foreach ($bienes as $bien) {
                    $bien->disponibilidad = $bien::calcularDisponibilidad($bien->estado, (bool) $asignacionBloqueada->es_area_comun, $bien->estaAsignado());
                    $bien->save();
                }

                return null;
            }

            $item = $asignacionBloqueada->tipo === Asignacion::TIPO_MOBILIARIO
                ? Mobiliario::where('id', $asignacionBloqueada->id_referencia)->lockForUpdate()->first()
                : Dispositivo::where('id', $asignacionBloqueada->id_referencia)->lockForUpdate()->first();

            if ($item && $item->estaEnMantenimiento()) {
                return 'Acción denegada: No se puede anular la asignación mientras el bien se encuentre en taller o mantenimiento activo.';
            }

            $asignacionBloqueada->motivo_anulacion = $validated['motivo_anulacion'];
            $asignacionBloqueada->anulado_por_user_id = $request->user()->id;
            $asignacionBloqueada->save();
            $asignacionBloqueada->delete();

            if ($item) {
                $item->disponibilidad = $item::calcularDisponibilidad($item->estado, (bool) $asignacionBloqueada->es_area_comun, $item->estaAsignado());
                $item->save();
            }

            return null;
        });

        if ($error) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->route('asignaciones.index')->with('success', 'Asignación anulada exitosamente. El bien ha sido liberado y queda nuevamente disponible en el inventario.');
    }

    /**
     * Reactivar una asignación anulada por error previo (requiere contraseña, disponibilidad y coherencia de sede).
     */
    public function restore(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('admin');

        $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Debe ingresar su contraseña de usuario para autorizar la reactivación de esta asignación.',
        ]);

        if (! Hash::check($request->password, $request->user()->password)) {
            return redirect()->back()->with('error', 'La contraseña ingresada es incorrecta. La asignación NO fue reactivada.');
        }

        $error = DB::transaction(function () use ($id, $request): ?string {
            $asignacion = Asignacion::onlyTrashed()
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $asignacion) {
                return 'Esta asignación ya ha sido reactivada previamente o no existe.';
            }

            if ($asignacion->plazoReactivacionExpirado($request->user())) {
                return 'Acción denegada: '.$asignacion->motivoNoReactivable($request->user());
            }

            if ($asignacion->esMultiple() || ($asignacion->id_referencia === null && $asignacion->detalles()->exists())) {
                $detalles = $asignacion->detalles()->with(['dispositivo', 'mobiliario'])->get();
                if ($detalles->isEmpty()) {
                    return 'No se puede reactivar: el acta múltiple no tiene bienes asociados registrados.';
                }

                $bienes = [];
                foreach ($detalles as $det) {
                    $bien = $det->tipo === Asignacion::TIPO_MOBILIARIO
                        ? Mobiliario::withTrashed()->where('id', $det->mobiliario_id)->lockForUpdate()->first()
                        : Dispositivo::withTrashed()->where('id', $det->dispositivo_id)->lockForUpdate()->first();

                    if (! $bien || $bien->trashed()) {
                        $etiqueta = $bien?->etiqueta ?? 'Sin etiqueta';

                        return "No se puede reactivar: uno de los bienes asociados ({$etiqueta}) ya no existe o fue dado de baja definitivamente.";
                    }

                    if ($bien->estaAsignado()) {
                        $etiqueta = $bien->etiqueta ?? 'Sin etiqueta';

                        return "Acción denegada: El bien ({$etiqueta}) ya cuenta con una asignación activa en el inventario.";
                    }

                    if ($bien->estaEnMantenimiento()) {
                        $etiqueta = $bien->etiqueta ?? 'Sin etiqueta';

                        return "Acción denegada: El bien ({$etiqueta}) se encuentra actualmente en taller o mantenimiento activo.";
                    }

                    if (! $bien::esEstadoAsignable($bien->estado)) {
                        $etiqueta = $bien->etiqueta ?? 'Sin etiqueta';

                        return "Acción denegada: El bien ({$etiqueta}) se encuentra en un estado físico no asignable ({$bien->estado}).";
                    }

                    $bienes[] = $bien;
                }

                if (! $asignacion->es_area_comun && $asignacion->empleado_id) {
                    $empleado = Empleado::withTrashed()->where('id', $asignacion->empleado_id)->lockForUpdate()->first();
                    if (! $empleado || $empleado->trashed()) {
                        return 'Acción denegada: El colaborador asociado a esta asignación fue dado de baja en la institución.';
                    }
                    foreach ($bienes as $bien) {
                        if ($bien->ubicacion !== $empleado->ubicacion) {
                            $etiqueta = $bien->etiqueta ?? 'Sin etiqueta';

                            return "Acción denegada: El bien ({$etiqueta}) pertenece a la Sede {$bien->ubicacion} y el colaborador a la Sede {$empleado->ubicacion}.";
                        }
                    }
                    $asignacion->setRelation('empleado', $empleado);
                }

                $motivo = $asignacion->motivoNoReactivable($request->user());
                if ($motivo) {
                    return 'Acción denegada: '.$motivo;
                }

                $adminName = Auth::user()?->name ?? 'Administración';
                $anuladoPorName = $asignacion->anuladoPor?->name ?? 'Administración';
                $fechaReactivacion = now()->format('d/m/Y h:i A');
                $notaReactivacion = "[Reactivación {$fechaReactivacion} por {$adminName}]: Acta reactivada tras haber sido anulada previamente por {$anuladoPorName}.";
                $asignacion->observaciones = trim(($asignacion->observaciones ?? '')."\n".$notaReactivacion);
                $asignacion->motivo_anulacion = null;
                $asignacion->anulado_por_user_id = null;
                $asignacion->save();
                $asignacion->restore();

                foreach ($bienes as $bien) {
                    $bien->disponibilidad = $bien::DISPONIBILIDAD_ASIGNADO;
                    $bien->save();
                }

                return null;
            }

            $item = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
                ? Mobiliario::where('id', $asignacion->id_referencia)->lockForUpdate()->first()
                : Dispositivo::where('id', $asignacion->id_referencia)->lockForUpdate()->first();

            if (! $item) {
                return 'No se puede reactivar: el bien asociado ya no existe en el inventario.';
            }

            $asignacion->setRelation($asignacion->tipo, $item);

            if (! $asignacion->es_area_comun && $asignacion->empleado_id) {
                $empleado = Empleado::withTrashed()->where('id', $asignacion->empleado_id)->lockForUpdate()->first();
                if ($empleado) {
                    $asignacion->setRelation('empleado', $empleado);
                }
            }

            $motivo = $asignacion->motivoNoReactivable($request->user());
            if ($motivo) {
                return 'Acción denegada: '.$motivo;
            }

            $adminName = Auth::user()?->name ?? 'Administración';
            $anuladoPorName = $asignacion->anuladoPor?->name ?? 'Administración';
            $fechaReactivacion = now()->format('d/m/Y h:i A');
            $notaReactivacion = "[Reactivación {$fechaReactivacion} por {$adminName}]: Acta reactivada tras haber sido anulada previamente por {$anuladoPorName}.";
            $asignacion->observaciones = trim(($asignacion->observaciones ?? '')."\n".$notaReactivacion);
            $asignacion->motivo_anulacion = null;
            $asignacion->anulado_por_user_id = null;
            $asignacion->save();
            $asignacion->restore();

            $item->disponibilidad = $item::DISPONIBILIDAD_ASIGNADO;
            $item->save();

            return null;
        });

        if ($error) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->route('asignaciones.show', $id)
            ->with('success', 'Asignación reactivada exitosamente. El bien vuelve a encontrarse asignado.');
    }

    /**
     * Generar PDF del Acta de Entrega con membrete institucional CCISur.
     */
    public function pdf(Asignacion $asignacion)
    {
        $asignacion->load([
            'empleado',
            'detalles.dispositivo',
            'detalles.mobiliario',
        ]);

        $item = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
            ? Mobiliario::withTrashed()->find($asignacion->id_referencia)
            : Dispositivo::withTrashed()->find($asignacion->id_referencia);

        if (! $item && $asignacion->detalles->isNotEmpty()) {
            $item = $asignacion->detalles->first()->bien;
        }

        if (empty($asignacion->uuid)) {
            $asignacion->uuid = \Illuminate\Support\Str::uuid()->toString();
            $asignacion->save();
        }

        $qrUrl = route('verificar.asignacion', $asignacion->uuid);
        $qrDataUri = \App\Support\ActaVerificacionHelper::generarQrDataUri($qrUrl, 76);

        $pdf = Pdf::loadView('asignaciones.acta_pdf', compact('asignacion', 'item', 'qrDataUri'));

        return $pdf->stream('Acta_Entrega_'.$asignacion->id.'.pdf');
    }
}
