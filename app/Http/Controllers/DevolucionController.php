<?php

namespace App\Http\Controllers;

use App\Exports\DevolucionesExport;
use App\Models\Asignacion;
use App\Models\Devolucion;
use App\Models\Dispositivo;
use App\Models\Empleado;
use App\Models\Mobiliario;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class DevolucionController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('buscar'));
        $tipo = $request->input('tipo');
        $sede = $request->input('sede');
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');
        $estadoFiltro = $request->input('estado');
        $estadoActa = $request->input('estado_acta', 'activas');

        $totalAnuladas = Devolucion::onlyTrashed()->count();

        // Determinar alcance según el filtro de actas
        $withRelations = [
            'anuladoPor',
            'asignacion.empleado',
            'asignacion.mobiliario',
            'asignacion.dispositivo',
            'detalles.dispositivo',
            'detalles.mobiliario',
        ];

        if ($estadoActa === 'anuladas') {
            $query = Devolucion::onlyTrashed()->with($withRelations);
        } elseif ($estadoActa === 'todas') {
            $query = Devolucion::withTrashed()->with($withRelations);
        } else {
            $query = Devolucion::with($withRelations);
        }

        if ($buscar !== '') {
            $busquedaEscapada = addcslashes($buscar, '%_\\');
            $busquedaIdentidad = addcslashes(\App\Models\Empleado::normalizarIdentidad($buscar), '%_\\');

            // Extraer ID numérico si la búsqueda corresponde a correlativos (DEV-INV-YYYY-XXXX, ACT-INV-YYYY-XXXX, INV-DIS-YYYY-XXXX, etc.)
            $idDevolucion = null;
            if (preg_match('/(?:DEV[-_]?INV[-_]?(?:\d{4})?[-_]?0*|^0*)(\d+)/i', $buscar, $m)) {
                $idDevolucion = (int) $m[1];
            } elseif (ctype_digit($buscar)) {
                $idDevolucion = (int) $buscar;
            }

            $idAsignacion = null;
            if (preg_match('/(?:ACT[-_]?INV[-_]?(?:\d{4})?[-_]?0*)(\d+)/i', $buscar, $m)) {
                $idAsignacion = (int) $m[1];
            }

            $idBien = null;
            if (preg_match('/(?:INV[-_]?(?:DIS|MOB)[-_]?(?:\d{4})?[-_]?0*)(\d+)/i', $buscar, $m)) {
                $idBien = (int) $m[1];
            } elseif (ctype_digit($buscar)) {
                $idBien = (int) $buscar;
            }

            $query->where(function (Builder $q) use ($busquedaEscapada, $busquedaIdentidad, $idDevolucion, $idAsignacion, $idBien): void {
                $q->where('recibido_por', 'like', "%{$busquedaEscapada}%")
                    ->orWhere('observaciones', 'like', "%{$busquedaEscapada}%");

                if ($idDevolucion !== null) {
                    $q->orWhere('id', $idDevolucion);
                }

                $q->orWhereHas('asignacion', function (Builder $sub) use ($busquedaEscapada, $busquedaIdentidad, $idAsignacion, $idBien): void {
                    $sub->where('area', 'like', "%{$busquedaEscapada}%");

                    if ($idAsignacion !== null) {
                        $sub->orWhere('id', $idAsignacion);
                    }

                    if ($idBien !== null) {
                        $sub->orWhere('id_referencia', $idBien)
                            ->orWhereHas('detalles', fn ($d) => $d->where('dispositivo_id', $idBien)->orWhere('mobiliario_id', $idBien));
                    }

                    $sub->orWhereHas('empleado', function (Builder $emp) use ($busquedaEscapada, $busquedaIdentidad): void {
                        $emp->where('nombre_completo', 'like', "%{$busquedaEscapada}%")
                            ->orWhere('codigo', 'like', "%{$busquedaEscapada}%")
                            ->orWhere('identidad', 'like', "%{$busquedaEscapada}%");

                        if ($busquedaIdentidad !== '' && $busquedaIdentidad !== $busquedaEscapada) {
                            $emp->orWhere('identidad', 'like', "%{$busquedaIdentidad}%");
                        }
                    })
                        ->orWhereHas('mobiliario', function (Builder $mob) use ($busquedaEscapada): void {
                            $mob->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('nombre', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('tipo', 'like', "%{$busquedaEscapada}%");
                        })
                        ->orWhereHas('dispositivo', function (Builder $disp) use ($busquedaEscapada): void {
                            $disp->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('nombre', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('tipo', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('marca', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('modelo', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('n_serie', 'like', "%{$busquedaEscapada}%");
                        })
                        ->orWhereHas('detalles', function (Builder $dSub) use ($busquedaEscapada): void {
                            $dSub->whereHas('mobiliario', function (Builder $mob) use ($busquedaEscapada): void {
                                $mob->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('nombre', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('tipo', 'like', "%{$busquedaEscapada}%");
                            })->orWhereHas('dispositivo', function (Builder $disp) use ($busquedaEscapada): void {
                                $disp->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('nombre', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('tipo', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('marca', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('modelo', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('n_serie', 'like', "%{$busquedaEscapada}%");
                            });
                        });
                })
                ->orWhereHas('detalles', function (Builder $devDet) use ($busquedaEscapada): void {
                    $devDet->whereHas('mobiliario', function (Builder $mob) use ($busquedaEscapada): void {
                        $mob->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                            ->orWhere('nombre', 'like', "%{$busquedaEscapada}%")
                            ->orWhere('tipo', 'like', "%{$busquedaEscapada}%");
                    })->orWhereHas('dispositivo', function (Builder $disp) use ($busquedaEscapada): void {
                        $disp->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                            ->orWhere('nombre', 'like', "%{$busquedaEscapada}%")
                            ->orWhere('tipo', 'like', "%{$busquedaEscapada}%")
                            ->orWhere('marca', 'like', "%{$busquedaEscapada}%")
                            ->orWhere('modelo', 'like', "%{$busquedaEscapada}%")
                            ->orWhere('n_serie', 'like', "%{$busquedaEscapada}%");
                    });
                });
            });
        }

        if ($tipo && in_array($tipo, [Asignacion::TIPO_DISPOSITIVO, Asignacion::TIPO_MOBILIARIO], true)) {
            $query->where(function (Builder $q) use ($tipo): void {
                $q->whereHas('detalles', function (Builder $det) use ($tipo): void {
                    $det->where('tipo', $tipo);
                })->orWhereHas('asignacion', function (Builder $sub) use ($tipo): void {
                    $sub->where('tipo', $tipo);
                });
            });
        }

        if ($sede && in_array($sede, \App\Models\Empleado::UBICACIONES, true)) {
            $query->whereHas('asignacion', function ($sub) use ($sede): void {
                $sub->where(function ($sub2) use ($sede): void {
                    $sub2->whereHas('empleado', fn ($emp) => $emp->where('ubicacion', $sede))
                        ->orWhereHas('mobiliario', fn ($mob) => $mob->where('ubicacion', $sede))
                        ->orWhereHas('dispositivo', fn ($disp) => $disp->where('ubicacion', $sede))
                        ->orWhereHas('detalles.mobiliario', fn ($mob) => $mob->where('ubicacion', $sede))
                        ->orWhereHas('detalles.dispositivo', fn ($disp) => $disp->where('ubicacion', $sede));
                });
            });
        }

        $parsedInicio = $fechaInicio ? rescue(fn () => Carbon::parse($fechaInicio)->startOfDay(), null, false) : null;
        $parsedFin = $fechaFin ? rescue(fn () => Carbon::parse($fechaFin)->endOfDay(), null, false) : null;

        if ($parsedInicio && $parsedFin && $parsedInicio->gt($parsedFin)) {
            [$parsedInicio, $parsedFin] = [$parsedFin->copy()->startOfDay(), $parsedInicio->copy()->endOfDay()];
        }

        if ($parsedInicio) {
            $query->whereDate('fecha_devolucion', '>=', $parsedInicio);
        }

        if ($parsedFin) {
            $query->whereDate('fecha_devolucion', '<=', $parsedFin);
        }

        if ($estadoFiltro) {
            $query->where('estado_devuelto', $estadoFiltro);
        }

        $devoluciones = $query->latest('fecha_devolucion')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $metricas = [
            'total' => Devolucion::count(),
            'mes' => Devolucion::whereMonth('fecha_devolucion', now()->month)
                ->whereYear('fecha_devolucion', now()->year)
                ->count(),
            'buen_estado' => Devolucion::where('estado_devuelto', 'Usado / Segunda mano')->count(),
            'no_asignables' => Devolucion::whereIn('estado_devuelto', Dispositivo::ESTADOS_NO_ASIGNABLES)->count(),
        ];

        return view('devoluciones.index', compact('devoluciones', 'metricas', 'totalAnuladas', 'estadoActa', 'sede'));
    }

    /**
     * Listar archivo histórico exclusivo de devoluciones anuladas.
     */
    public function bajas(Request $request): View
    {
        $buscar = trim((string) $request->input('buscar'));
        $tipo = $request->input('tipo');
        $sede = $request->input('sede');
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');
        $totalAnuladas = Devolucion::onlyTrashed()->count();

        $query = Devolucion::onlyTrashed()->with([
            'anuladoPor',
            'detalles.dispositivo',
            'detalles.mobiliario',
            'asignacion.empleado',
            'asignacion.mobiliario.mantenimientoActivo',
            'asignacion.dispositivo.mantenimientoActivo',
            'asignacion.detalles.dispositivo',
            'asignacion.detalles.mobiliario',
            'asignacion.devolucion',
        ]);

        if ($buscar !== '') {
            $busquedaEscapada = addcslashes($buscar, '%_\\');
            $busquedaIdentidad = addcslashes(\App\Models\Empleado::normalizarIdentidad($buscar), '%_\\');

            $query->where(function (Builder $q) use ($busquedaEscapada, $busquedaIdentidad): void {
                $q->where('recibido_por', 'like', "%{$busquedaEscapada}%")
                    ->orWhere('observaciones', 'like', "%{$busquedaEscapada}%")
                    ->orWhere('motivo_anulacion', 'like', "%{$busquedaEscapada}%")
                    ->orWhereHas('anuladoPor', function (Builder $user) use ($busquedaEscapada): void {
                        $user->where('name', 'like', "%{$busquedaEscapada}%");
                    })
                    ->orWhereHas('detalles', function (Builder $det) use ($busquedaEscapada): void {
                        $det->whereHas('mobiliario', function (Builder $mob) use ($busquedaEscapada): void {
                            $mob->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('nombre', 'like', "%{$busquedaEscapada}%");
                        })
                        ->orWhereHas('dispositivo', function (Builder $disp) use ($busquedaEscapada): void {
                            $disp->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('nombre', 'like', "%{$busquedaEscapada}%")
                                ->orWhere('n_serie', 'like', "%{$busquedaEscapada}%");
                        });
                    })
                    ->orWhereHas('asignacion', function (Builder $sub) use ($busquedaEscapada, $busquedaIdentidad): void {
                        $sub->where('area', 'like', "%{$busquedaEscapada}%")
                            ->orWhereHas('empleado', function (Builder $emp) use ($busquedaEscapada, $busquedaIdentidad): void {
                                $emp->where('nombre_completo', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('codigo', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('identidad', 'like', "%{$busquedaEscapada}%");

                                if ($busquedaIdentidad !== '' && $busquedaIdentidad !== $busquedaEscapada) {
                                    $emp->orWhere('identidad', 'like', "%{$busquedaIdentidad}%");
                                }
                            })
                            ->orWhereHas('mobiliario', function (Builder $mob) use ($busquedaEscapada): void {
                                $mob->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('nombre', 'like', "%{$busquedaEscapada}%");
                            })
                            ->orWhereHas('dispositivo', function (Builder $disp) use ($busquedaEscapada): void {
                                $disp->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('nombre', 'like', "%{$busquedaEscapada}%")
                                    ->orWhere('n_serie', 'like', "%{$busquedaEscapada}%");
                            })
                            ->orWhereHas('detalles', function (Builder $asigDet) use ($busquedaEscapada): void {
                                $asigDet->whereHas('mobiliario', function (Builder $mob) use ($busquedaEscapada): void {
                                    $mob->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                        ->orWhere('nombre', 'like', "%{$busquedaEscapada}%");
                                })
                                ->orWhereHas('dispositivo', function (Builder $disp) use ($busquedaEscapada): void {
                                    $disp->where('etiqueta', 'like', "%{$busquedaEscapada}%")
                                        ->orWhere('nombre', 'like', "%{$busquedaEscapada}%")
                                        ->orWhere('n_serie', 'like', "%{$busquedaEscapada}%");
                                });
                            });
                    });
            });
        }

        if ($tipo && in_array($tipo, [Asignacion::TIPO_DISPOSITIVO, Asignacion::TIPO_MOBILIARIO], true)) {
            $query->where(function (Builder $q) use ($tipo): void {
                $q->whereHas('asignacion', function ($sub) use ($tipo): void {
                    $sub->where('tipo', $tipo);
                })->orWhereHas('detalles', function ($det) use ($tipo): void {
                    $det->where('tipo', $tipo);
                });
            });
        }

        if ($sede && in_array($sede, \App\Models\Empleado::UBICACIONES, true)) {
            $query->whereHas('asignacion', function ($sub) use ($sede): void {
                $sub->where(function ($sub2) use ($sede): void {
                    $sub2->whereHas('empleado', fn ($emp) => $emp->where('ubicacion', $sede))
                        ->orWhereHas('mobiliario', fn ($mob) => $mob->where('ubicacion', $sede))
                        ->orWhereHas('dispositivo', fn ($disp) => $disp->where('ubicacion', $sede))
                        ->orWhereHas('detalles.mobiliario', fn ($mob) => $mob->where('ubicacion', $sede))
                        ->orWhereHas('detalles.dispositivo', fn ($disp) => $disp->where('ubicacion', $sede));
                });
            });
        }

        $parsedInicio = $fechaInicio ? rescue(fn () => Carbon::parse($fechaInicio)->startOfDay(), null, false) : null;
        $parsedFin = $fechaFin ? rescue(fn () => Carbon::parse($fechaFin)->endOfDay(), null, false) : null;

        if ($parsedInicio && $parsedFin && $parsedInicio->gt($parsedFin)) {
            [$parsedInicio, $parsedFin] = [$parsedFin->copy()->startOfDay(), $parsedInicio->copy()->endOfDay()];
        }

        if ($parsedInicio) {
            $query->whereDate('deleted_at', '>=', $parsedInicio);
        }

        if ($parsedFin) {
            $query->whereDate('deleted_at', '<=', $parsedFin);
        }

        $devoluciones = $query->latest('deleted_at')->paginate(10)->withQueryString();

        // Precálculo masivo en 1 sola consulta para evitar cualquier N+1 al evaluar reasignaciones
        $dispositivoIds = [];
        $mobiliarioIds = [];
        foreach ($devoluciones as $dev) {
            if ($dev->detalles->isNotEmpty()) {
                foreach ($dev->detalles as $det) {
                    if ($det->tipo === Asignacion::TIPO_DISPOSITIVO && $det->dispositivo_id) {
                        $dispositivoIds[] = $det->dispositivo_id;
                    } elseif ($det->tipo === Asignacion::TIPO_MOBILIARIO && $det->mobiliario_id) {
                        $mobiliarioIds[] = $det->mobiliario_id;
                    }
                }
            } elseif ($asig = $dev->asignacion) {
                if ($asig->tipo === Asignacion::TIPO_DISPOSITIVO) {
                    $dispositivoIds[] = $asig->id_referencia;
                } else {
                    $mobiliarioIds[] = $asig->id_referencia;
                }
            }
        }
        $dispositivoIds = array_values(array_unique(array_filter($dispositivoIds)));
        $mobiliarioIds = array_values(array_unique(array_filter($mobiliarioIds)));

        $asignacionesActivas = Asignacion::whereDoesntHave('devolucion')
            ->where(function ($q) use ($dispositivoIds, $mobiliarioIds) {
                if (! empty($dispositivoIds)) {
                    $q->orWhere(fn ($sub) => $sub->where('tipo', Asignacion::TIPO_DISPOSITIVO)->whereIn('id_referencia', $dispositivoIds))
                      ->orWhere(fn ($sub) => $sub->where('tipo', Asignacion::TIPO_MULTIPLE)->whereHas('detalles', fn ($d) => $d->where('tipo', Asignacion::TIPO_DISPOSITIVO)->whereIn('dispositivo_id', $dispositivoIds)->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA)));
                }
                if (! empty($mobiliarioIds)) {
                    $q->orWhere(fn ($sub) => $sub->where('tipo', Asignacion::TIPO_MOBILIARIO)->whereIn('id_referencia', $mobiliarioIds))
                      ->orWhere(fn ($sub) => $sub->where('tipo', Asignacion::TIPO_MULTIPLE)->whereHas('detalles', fn ($d) => $d->where('tipo', Asignacion::TIPO_MOBILIARIO)->whereIn('mobiliario_id', $mobiliarioIds)->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA)));
                }
            })
            ->get(['id', 'tipo', 'id_referencia']);

        foreach ($devoluciones as $dev) {
            $otraActiva = false;
            if ($dev->detalles->isEmpty() && ($asig = $dev->asignacion)) {
                $otraActiva = $asignacionesActivas->where('tipo', $asig->tipo)->where('id_referencia', $asig->id_referencia)->where('id', '!=', $asig->id)->isNotEmpty();
            }
            $dev->evaluarReactivabilidad($request->user(), $otraActiva);
        }

        return view('devoluciones.bajas', compact('devoluciones', 'totalAnuladas', 'buscar', 'tipo'));
    }

    /**
     * Exportar devoluciones a Excel con los filtros aplicados.
     */
    public function exportar(Request $request)
    {
        return Excel::download(new DevolucionesExport($request), 'reporte_devoluciones.xlsx');
    }

    /**
     * Exportar archivo exclusivo de devoluciones anuladas a Excel.
     */
    public function exportarBajas(Request $request)
    {
        $request->merge(['estado_acta' => 'anuladas']);

        return Excel::download(new DevolucionesExport($request), 'devoluciones_anuladas.xlsx');
    }

    public function create(Request $request)
    {
        Gate::authorize('admin');

        $asignaciones = Asignacion::with([
            'empleado',
            'detalles.dispositivo.mantenimientoActivo',
            'detalles.mobiliario.mantenimientoActivo',
            'detalles.devolucionDetalle',
        ])
            ->whereHas('detalles', function ($q) {
                $q->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
            })
            ->latest()
            ->get();

        $asignacionesData = $asignaciones->map(function ($a) {
            $esMultiple = $a->esMultiple();
            $bienesEnCustodia = $a->detallesEnCustodia->map(function ($det) use ($esMultiple) {
                $bien = $det->bien;
                $enMantenimiento = $bien?->relationLoaded('mantenimientoActivo')
                    ? ($bien->mantenimientoActivo !== null)
                    : ($bien?->mantenimientoActivo()->exists() ?? false);

                $estadosPermitidos = $det->tipo === Asignacion::TIPO_DISPOSITIVO
                    ? Devolucion::ESTADOS_DEVOLUCION_DISPOSITIVO
                    : Devolucion::ESTADOS_DEVOLUCION_MOBILIARIO;

                $estadoSugerido = in_array($bien?->estado, $estadosPermitidos, true)
                    ? $bien->estado
                    : 'Usado / Segunda mano';

                return [
                    'detalle_id' => $det->id,
                    'tipo' => $det->tipo,
                    'bien_id' => $bien?->id,
                    'nombre' => $bien?->nombre ?? 'N/A',
                    'etiqueta' => $bien?->etiqueta ?? 'Sin etiqueta',
                    'tipo_categoria' => $bien?->tipo ?? 'General',
                    'marca' => $bien?->marca ?? null,
                    'modelo' => $bien?->modelo ?? null,
                    'n_serie' => $bien?->n_serie ?? null,
                    'estado_entregado' => $det->estado_entregado,
                    'estado_sugerido' => $estadoSugerido,
                    'estados_permitidos' => $estadosPermitidos,
                    'en_mantenimiento' => $enMantenimiento,
                    'seleccionado' => ! $esMultiple,
                    'estado_devuelto' => $estadoSugerido,
                    'observaciones' => '',
                    'especificaciones' => ($det->tipo === Asignacion::TIPO_DISPOSITIVO && $bien) ? $bien->especificaciones_texto : null,
                ];
            })->filter(fn ($item) => ! $item['en_mantenimiento'])->values();

            // Si hay más de un bien en custodia, deseleccionar por defecto para forzar selección explícita
            if ($bienesEnCustodia->count() > 1) {
                $bienesEnCustodia = $bienesEnCustodia->map(function ($b) {
                    $b['seleccionado'] = false;

                    return $b;
                });
            }

            $primerBien = $bienesEnCustodia->first();
            $identidadRaw = $a->empleado?->identidad ? preg_replace('/[\s\-]+/', '', $a->empleado->identidad) : '';
            $anioActa = $a->fecha_entrega ? Carbon::parse($a->fecha_entrega)->format('Y') : ($a->created_at?->format('Y') ?? now()->format('Y'));
            $actaCodigo = sprintf('ASIG-%s-%04d', $anioActa, (int) $a->id);

            return [
                'id' => $a->id,
                'acta_codigo' => $actaCodigo,
                'tipo' => $a->tipo,
                'tipo_label' => $a->esMultiple() ? 'Múltiple' : ucfirst($a->tipo),
                'destinatario' => $a->destinatario_texto,
                'colaborador_codigo' => $a->empleado?->codigo ?? null,
                'colaborador_identidad' => $a->empleado?->identidad_formateada ?? $a->empleado?->identidad ?? null,
                'colaborador_identidad_raw' => $identidadRaw,
                'es_area_comun' => (bool) $a->es_area_comun,
                'area' => $a->area,
                'total_bienes' => $a->detalles->count(),
                'total_en_custodia' => $bienesEnCustodia->count(),
                'bienes' => $bienesEnCustodia,
                'bien_nombre' => $primerBien ? ($bienesEnCustodia->count() > 1 ? "{$bienesEnCustodia->count()} bienes en custodia" : $primerBien['nombre']) : 'N/A',
                'bien_etiqueta' => $primerBien ? ($bienesEnCustodia->count() > 1 ? "{$bienesEnCustodia->count()} placas" : $primerBien['etiqueta']) : '---',
                'bien_categoria' => $primerBien ? $primerBien['tipo_categoria'] : 'General',
                'bien_marca' => $primerBien['marca'] ?? null,
                'bien_modelo' => $primerBien['modelo'] ?? null,
                'bien_serie' => $primerBien['n_serie'] ?? null,
                'bien_estado' => $primerBien['estado_sugerido'] ?? 'Usado / Segunda mano',
                'fecha_asignacion' => $a->fecha_entrega ? Carbon::parse($a->fecha_entrega)->format('d/m/Y') : 'N/A',
                'fecha_asignacion_raw' => $a->fecha_entrega ? Carbon::parse($a->fecha_entrega)->format('Y-m-d') : null,
            ];
        })
            ->filter(fn ($item) => count($item['bienes']) > 0)
            ->values();

        $preseleccionadoId = $request->input('asignacion_id');
        $preseleccionado = null;
        if ($preseleccionadoId) {
            $asignacionSolicitada = Asignacion::withTrashed()->find($preseleccionadoId);
            if (! $asignacionSolicitada) {
                return redirect()->route('devoluciones.create')
                    ->with('error', 'La asignación solicitada no existe.');
            }
            if ($asignacionSolicitada->trashed()) {
                return redirect()->route('asignaciones.show', $asignacionSolicitada->id)
                    ->with('error', 'No se puede registrar una devolución para una asignación que se encuentra anulada.');
            }
            if ($asignacionSolicitada->totalEnCustodia() === 0) {
                return redirect()->route('asignaciones.show', $asignacionSolicitada->id)
                    ->with('error', 'Todos los bienes de esta asignación ya fueron devueltos previamente.');
            }
            $preseleccionado = $asignacionesData->firstWhere('id', (int) $preseleccionadoId);
            if (! $preseleccionado) {
                return redirect()->route('asignaciones.show', $asignacionSolicitada->id)
                    ->with('error', 'Los bienes en custodia de esta asignación se encuentran actualmente en taller o mantenimiento activo.');
            }
        }

        $estados = Devolucion::ESTADOS_DEVOLUCION;
        $recibidoPor = auth()->user()?->name ?? 'Administración CCISUR';

        return view('devoluciones.create', compact('asignacionesData', 'estados', 'preseleccionado', 'recibidoPor'));
    }

    public function store(Request $request)
    {
        Gate::authorize('admin');

        $asignacionPrevia = Asignacion::find($request->input('asignacion_id'));
        $fechaEntregaRaw = $asignacionPrevia?->fecha_entrega?->format('Y-m-d');
        $fechaEntregaFormateada = $asignacionPrevia?->fecha_entrega?->format('d/m/Y');

        $reglasFecha = ['required', 'date', 'before_or_equal:today'];
        if ($fechaEntregaRaw) {
            $reglasFecha[] = 'after_or_equal:'.$fechaEntregaRaw;
        }

        $validated = $request->validate([
            'asignacion_id' => [
                'required',
                Rule::exists('asignacions', 'id')->whereNull('deleted_at'),
            ],
            'fecha_devolucion' => $reglasFecha,
            'estado_devuelto' => ['nullable', 'string'],
            'recibido_por' => ['nullable', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array'],
            'items.*.asignacion_detalle_id' => ['required_with:items', 'integer'],
            'items.*.estado_devuelto' => ['required_with:items', 'string'],
            'items.*.observaciones' => ['nullable', 'string', 'max:1000'],
        ], [
            'asignacion_id.required' => 'Debe seleccionar una asignación para registrar la devolución.',
            'asignacion_id.exists' => 'La asignación seleccionada no es válida o se encuentra anulada.',
            'fecha_devolucion.required' => 'La fecha de devolución es obligatoria.',
            'fecha_devolucion.date' => 'La fecha de devolución debe ser una fecha válida.',
            'fecha_devolucion.before_or_equal' => 'La fecha de devolución no puede ser una fecha futura.',
            'fecha_devolucion.after_or_equal' => $fechaEntregaFormateada
                ? "La fecha de devolución no puede ser anterior a la fecha en que se entregaron los bienes ({$fechaEntregaFormateada})."
                : 'La fecha de devolución no puede ser anterior a la fecha de entrega de los bienes.',
        ]);

        // Construir la lista de bienes seleccionados para devolver
        $itemsPayload = $request->input('items');
        $itemsDevolver = [];

        if (is_array($itemsPayload) && count($itemsPayload) > 0) {
            foreach ($itemsPayload as $it) {
                $seleccionado = ! isset($it['seleccionado']) || $it['seleccionado'] === true || $it['seleccionado'] === '1' || $it['seleccionado'] === 1;
                if ($seleccionado && ! empty($it['asignacion_detalle_id']) && ! empty($it['estado_devuelto'])) {
                    $itemsDevolver[] = [
                        'asignacion_detalle_id' => (int) $it['asignacion_detalle_id'],
                        'estado_devuelto' => $it['estado_devuelto'],
                        'observaciones' => $it['observaciones'] ?? null,
                    ];
                }
            }
        }

        // Fallback para envíos legacy unitarios
        if (empty($itemsDevolver)) {
            $primerDetalle = $asignacionPrevia?->detallesEnCustodia()->first();
            if ($primerDetalle && $request->filled('estado_devuelto')) {
                $itemsDevolver[] = [
                    'asignacion_detalle_id' => $primerDetalle->id,
                    'estado_devuelto' => $request->input('estado_devuelto'),
                    'observaciones' => $request->input('observaciones'),
                ];
            } else {
                return redirect()->back()->withInput()->with('error', 'Debe seleccionar al menos un bien para devolver.');
            }
        }

        $validated['recibido_por'] = Auth::user()->name;

        try {
            $devolucion = DB::transaction(function () use ($validated, $itemsDevolver) {
                $asignacion = Asignacion::withTrashed()
                    ->where('id', $validated['asignacion_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($asignacion->trashed()) {
                    throw new \RuntimeException('Acción denegada: No se puede registrar una devolución para una asignación que fue anulada.');
                }

                $detallesCargados = [];

                foreach ($itemsDevolver as $it) {
                    $det = \App\Models\AsignacionDetalle::where('id', $it['asignacion_detalle_id'])
                        ->where('asignacion_id', $asignacion->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $det) {
                        throw new \RuntimeException("El bien correspondiente al registro #{$it['asignacion_detalle_id']} no pertenece a esta acta de asignación.");
                    }

                    if ($det->estado_custodia !== \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA) {
                        throw new \RuntimeException("El bien {$det->bien?->etiqueta} ya ha sido devuelto previamente.");
                    }

                    $bien = $det->tipo === Asignacion::TIPO_MOBILIARIO
                        ? Mobiliario::withTrashed()->lockForUpdate()->find($det->mobiliario_id)
                        : Dispositivo::withTrashed()->lockForUpdate()->find($det->dispositivo_id);

                    if (! $bien) {
                        throw new \RuntimeException("El bien asociado al detalle #{$det->id} no existe en el inventario.");
                    }

                    if ($bien->mantenimientoActivo()->exists()) {
                        throw new \RuntimeException("El bien {$bien->etiqueta} se encuentra actualmente en taller / mantenimiento técnico. Para registrar su devolución, debe finalizar el mantenimiento correspondiente desde su Hoja de Vida.");
                    }

                    // Validar motivo si va a taller
                    if ($it['estado_devuelto'] === 'En reparación / En revisión' && empty($it['observaciones']) && empty($validated['observaciones'])) {
                        throw new \RuntimeException("Debe indicar la falla técnica o motivo de revisión para registrar el ingreso a taller del bien {$bien->etiqueta}.");
                    }

                    $detallesCargados[] = [
                        'detalle' => $det,
                        'bien' => $bien,
                        'estado_devuelto' => $it['estado_devuelto'],
                        'observaciones' => $it['observaciones'] ?? null,
                    ];
                }

                $primerEstado = $detallesCargados[0]['estado_devuelto'];
                $todosMismoEstado = collect($detallesCargados)->every(fn ($d) => $d['estado_devuelto'] === $primerEstado);
                $estadoDevueltoHeader = $todosMismoEstado ? $primerEstado : 'Varios estados';

                $devolucion = Devolucion::create([
                    'asignacion_id' => $asignacion->id,
                    'fecha_devolucion' => $validated['fecha_devolucion'],
                    'estado_devuelto' => $estadoDevueltoHeader,
                    'estado_anterior' => $detallesCargados[0]['bien']->estado,
                    'recibido_por' => $validated['recibido_por'],
                    'observaciones' => $validated['observaciones'] ?? null,
                ]);

                $esAreaComun = (bool) $asignacion->es_area_comun;

                foreach ($detallesCargados as $itemInfo) {
                    $det = $itemInfo['detalle'];
                    $bien = $itemInfo['bien'];
                    $estadoDevuelto = $itemInfo['estado_devuelto'];
                    $obsIndividual = $itemInfo['observaciones'] ?? null;
                    $estadoAnterior = $bien->estado;

                    // Determinar destino del activo devuelto
                    if ($estadoDevuelto === 'Dañado / Defectuoso') {
                        $destino = \App\Models\DevolucionDetalle::DESTINO_BAJA;
                    } elseif ($estadoDevuelto === 'En reparación / En revisión') {
                        $destino = \App\Models\DevolucionDetalle::DESTINO_TALLER;
                    } else {
                        $destino = \App\Models\DevolucionDetalle::DESTINO_BODEGA;
                    }

                    \App\Models\DevolucionDetalle::create([
                        'devolucion_id' => $devolucion->id,
                        'asignacion_detalle_id' => $det->id,
                        'tipo' => $det->tipo,
                        'dispositivo_id' => $det->dispositivo_id,
                        'mobiliario_id' => $det->mobiliario_id,
                        'estado_devuelto' => $estadoDevuelto,
                        'estado_anterior' => $estadoAnterior,
                        'destino' => $destino,
                        'observaciones' => $obsIndividual,
                    ]);

                    // Actualizar custodia en el detalle de asignación
                    $det->estado_custodia = \App\Models\AsignacionDetalle::CUSTODIA_DEVUELTO;
                    $det->save();

                    // Actualizar el estado físico del bien
                    $bien->estado = $estadoDevuelto;

                    if ($destino === \App\Models\DevolucionDetalle::DESTINO_BAJA) {
                        $motivoDevolucion = ! empty($obsIndividual)
                            ? 'Devolución por daño: '.$obsIndividual
                            : (! empty($validated['observaciones']) ? 'Devolución por daño: '.$validated['observaciones'] : 'Dado de baja automáticamente por recepción en estado Dañado / Defectuoso');

                        $bien->update([
                            'motivo_baja' => \Illuminate\Support\Str::limit($motivoDevolucion, 480),
                            'baja_por_user_id' => Auth::id(),
                            'disponibilidad' => $bien::DISPONIBILIDAD_NO_APLICA,
                        ]);

                        if (! $bien->trashed()) {
                            $bien->delete();
                        }
                    } elseif ($destino === \App\Models\DevolucionDetalle::DESTINO_TALLER) {
                        $bien->disponibilidad = $bien::DISPONIBILIDAD_NO_APLICA;
                        $bien->save();

                        $this->registrarMantenimientoPorDevolucion(
                            $bien,
                            $asignacion,
                            $devolucion,
                            $estadoAnterior,
                            $esAreaComun,
                            $obsIndividual ?? $validated['observaciones'] ?? null
                        );
                    } else {
                        $bien->disponibilidad = $bien::calcularDisponibilidad($bien->estado, $esAreaComun, false);
                        $bien->save();
                    }
                }

                return $devolucion;
            });
        } catch (\Throwable $e) {
            report($e);

            $mensajeError = $e instanceof \RuntimeException
                ? $e->getMessage()
                : ($e instanceof \Illuminate\Database\QueryException
                    ? 'Ocurrió un error en la base de datos al registrar la devolución. Verifique los datos ingresados.'
                    : 'No se pudo registrar la devolución. Intente nuevamente.');

            return redirect()->back()
                ->withInput()
                ->with('error', $mensajeError);
        }

        return redirect()->route('devoluciones.show', $devolucion)
            ->with('success', 'Devolución registrada exitosamente. El inventario ha sido actualizado.');
    }

    public function show(Devolucion $devolucion)
    {
        $devolucion->load([
            'anuladoPor',
            'detalles.dispositivo',
            'detalles.mobiliario',
            'detalles.asignacionDetalle',
            'asignacion.empleado',
            'asignacion.detalles.dispositivo',
            'asignacion.detalles.mobiliario',
            'asignacion.cambiosHardwareVigentes',
        ]);

        $asignacion = $devolucion->asignacion;
        $item = $asignacion?->tipo === Asignacion::TIPO_MOBILIARIO
            ? Mobiliario::withTrashed()->find($asignacion->id_referencia)
            : Dispositivo::withTrashed()->find($asignacion->id_referencia);

        if (! $item && $devolucion->detalles->isNotEmpty()) {
            $item = $devolucion->detalles->first()->bien;
        }

        $correlativo = 'DEV-INV-'.($devolucion->fecha_devolucion ? $devolucion->fecha_devolucion->format('Y') : date('Y')).'-'.str_pad($devolucion->id, 4, '0', STR_PAD_LEFT);

        [$mantenimientosCustodia, $mantenimientosDevolucion] = $this->obtenerMantenimientosSeparados($asignacion, $item, $devolucion);
        $this->numerarCambiosHardwareCustodia($asignacion);

        return view('devoluciones.show', compact('devolucion', 'asignacion', 'item', 'correlativo', 'mantenimientosCustodia', 'mantenimientosDevolucion'));
    }

    public function pdf(Devolucion $devolucion)
    {
        $devolucion->load([
            'asignacion.empleado',
            'asignacion.cambiosHardwareVigentes',
            'asignacion.detalles.dispositivo',
            'asignacion.detalles.mobiliario',
            'detalles.dispositivo',
            'detalles.mobiliario',
            'detalles.asignacionDetalle',
        ]);

        $asignacion = $devolucion->asignacion;
        $item = $asignacion?->tipo === Asignacion::TIPO_MOBILIARIO
            ? Mobiliario::withTrashed()->find($asignacion->id_referencia)
            : Dispositivo::withTrashed()->find($asignacion->id_referencia);

        if (! $item && $devolucion->detalles->isNotEmpty()) {
            $item = $devolucion->detalles->first()->bien;
        }

        $correlativo = 'DEV-INV-'.($devolucion->fecha_devolucion ? $devolucion->fecha_devolucion->format('Y') : date('Y')).'-'.str_pad($devolucion->id, 4, '0', STR_PAD_LEFT);

        [$mantenimientosCustodia, $mantenimientosDevolucion] = $this->obtenerMantenimientosSeparados($asignacion, $item, $devolucion);
        $this->numerarCambiosHardwareCustodia($asignacion);

        if (empty($devolucion->uuid)) {
            $devolucion->uuid = \Illuminate\Support\Str::uuid()->toString();
            $devolucion->save();
        }

        $qrUrl = route('verificar.devolucion', $devolucion->uuid);
        $qrDataUri = \App\Support\ActaVerificacionHelper::generarQrDataUri($qrUrl, 76);
        $resumenTecnico = \App\Support\ActaVerificacionHelper::resumirTrazabilidadTecnica($asignacion, $devolucion, $mantenimientosCustodia);

        $pdf = Pdf::loadView('devoluciones.pdf', compact('devolucion', 'asignacion', 'item', 'correlativo', 'mantenimientosCustodia', 'mantenimientosDevolucion', 'qrDataUri', 'resumenTecnico'));

        return $pdf->stream("{$correlativo}.pdf");
    }

    /**
     * Obtener los mantenimientos clasificados entre:
     * 1) Ocurridos durante la custodia del colaborador (devolucion_id IS NULL)
     * 2) Derivados específicamente de ESTA devolución (devolucion_id == $devolucion->id, ej. pase a taller)
     *
     * Cuando la devolución tiene detalles (parcial o múltiple), solo se incluyen
     * mantenimientos correspondientes a los bienes devueltos en ESTA acta.
     *
     * @return array{\Illuminate\Support\Collection, \Illuminate\Support\Collection}
     */
    private function obtenerMantenimientosSeparados(?Asignacion $asignacion, mixed $item, ?Devolucion $devolucion = null): array
    {
        if (! $asignacion) {
            return [collect(), collect()];
        }

        $mantenimientos = collect();
        $detallesDev = $devolucion?->detalles ?? collect();

        if ($detallesDev->isNotEmpty()) {
            $dispositivoIds = $detallesDev->where('tipo', Asignacion::TIPO_DISPOSITIVO)->pluck('dispositivo_id')->filter()->unique()->values();
            $mobiliarioIds = $detallesDev->where('tipo', Asignacion::TIPO_MOBILIARIO)->pluck('mobiliario_id')->filter()->unique()->values();

            $mDispositivos = $dispositivoIds->isNotEmpty()
                ? $asignacion->mantenimientos()->whereIn('dispositivo_id', $dispositivoIds)->with('dispositivo')->orderBy('id')->get()
                : collect();
            $mMobiliarios = $mobiliarioIds->isNotEmpty()
                ? $asignacion->mantenimientosMobiliario()->whereIn('mobiliario_id', $mobiliarioIds)->with('mobiliario')->orderBy('id')->get()
                : collect();

            $mantenimientos = $mDispositivos->concat($mMobiliarios)->sortBy('id')->values();
        } elseif ($asignacion->esMultiple()) {
            $mDispositivos = $asignacion->mantenimientos()->with('dispositivo')->orderBy('id')->get();
            $mMobiliarios = $asignacion->mantenimientosMobiliario()->with('mobiliario')->orderBy('id')->get();
            $mantenimientos = $mDispositivos->concat($mMobiliarios)->sortBy('id')->values();
        } elseif ($asignacion->tipo === Asignacion::TIPO_MOBILIARIO) {
            $mantenimientos = $asignacion->mantenimientosMobiliario()->with('mobiliario')->orderBy('id')->get();
        } else {
            $mantenimientos = $asignacion->mantenimientos()->with('dispositivo')->orderBy('id')->get();
        }

        // Asignar número secuencial histórico de cada bien
        foreach ($mantenimientos as $m) {
            if ($m->dispositivo_id) {
                $m->numero_secuencial = \App\Models\MantenimientoDispositivo::where('dispositivo_id', $m->dispositivo_id)
                    ->where('id', '<=', $m->id)
                    ->count();
            } elseif ($m->mobiliario_id) {
                $m->numero_secuencial = \App\Models\MantenimientoMobiliario::where('mobiliario_id', $m->mobiliario_id)
                    ->where('id', '<=', $m->id)
                    ->count();
            }
        }

        $devId = $devolucion?->id;

        // Solo intervenciones realmente ocurridas durante la custodia (sin devolucion_id de otra acta)
        $duranteCustodia = $mantenimientos->filter(function ($m) {
            return empty($m->devolucion_id);
        })->values();

        // Solo intervenciones derivadas de ESTA devolución en particular
        $devolucionTaller = $mantenimientos->filter(function ($m) use ($devId) {
            return $devId && (int) $m->devolucion_id === (int) $devId;
        })->values();

        return [$duranteCustodia, $devolucionTaller];
    }

    /**
     * Compatibilidad hacia atrás: obtener mantenimientos ocurridos durante la custodia.
     */
    private function obtenerMantenimientosCustodia(?Asignacion $asignacion, mixed $item, ?Devolucion $devolucion = null): \Illuminate\Support\Collection
    {
        return $this->obtenerMantenimientosSeparados($asignacion, $item, $devolucion)[0];
    }

    /**
     * Asignar en memoria el número secuencial relativo al dispositivo a cada cambio de hardware o corrección durante la custodia.
     */
    private function numerarCambiosHardwareCustodia(?Asignacion $asignacion): void
    {
        if (! $asignacion || ! $asignacion->cambiosHardwareVigentes) {
            return;
        }

        foreach ($asignacion->cambiosHardwareVigentes as $cambio) {
            if ($cambio->dispositivo_id) {
                $cambio->numero_secuencial = \App\Models\HistorialCambioHardware::where('dispositivo_id', $cambio->dispositivo_id)
                    ->where('id', '<=', $cambio->id)
                    ->get()
                    ->filter(fn ($c) => $cambio->esCorreccion() ? $c->esCorreccion() : $c->esCambioHardware())
                    ->count();
            }
        }
    }

    public function destroy(Request $request, Devolucion $devolucion): RedirectResponse
    {
        Gate::authorize('admin');

        if (! $devolucion->puedeSerAnuladaPor($request->user())) {
            return back()->with('error', $devolucion->motivoNoAnulable($request->user()) ?? 'Acción denegada: El plazo de gracia para anulación ha expirado.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
            'motivo_anulacion' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'password.required' => 'Debe ingresar su contraseña de administrador para anular esta devolución.',
            'motivo_anulacion.required' => 'Debe ingresar el motivo de anulación de la devolución.',
            'motivo_anulacion.min' => 'El motivo de anulación debe contener al menos 5 caracteres.',
        ]);

        if (! Hash::check($validated['password'], $request->user()->password)) {
            return back()->with('error', 'Contraseña incorrecta. No se pudo anular la devolución.');
        }

        try {
            $error = DB::transaction(function () use ($devolucion, $request, $validated): ?string {
                // Orden canónico de locks: Asignación -> Item -> Devolución (🟡-1)
                $asignacion = Asignacion::where('id', $devolucion->asignacion_id)->lockForUpdate()->first();

                if (! $asignacion) {
                    return 'No se puede anular la devolución: la asignación asociada no existe.';
                }

                $devolucionBloqueada = Devolucion::where('id', $devolucion->id)->lockForUpdate()->firstOrFail();

                if (! $devolucionBloqueada->puedeSerAnuladaPor($request->user())) {
                    return $devolucionBloqueada->motivoNoAnulable($request->user()) ?? 'Acción denegada: El plazo de gracia para anulación ha expirado.';
                }

                if ($devolucionBloqueada->detalles()->exists() || $asignacion->esMultiple()) {
                    $detalles = $devolucionBloqueada->detalles()->get();
                    $bienes = [];

                    foreach ($detalles as $devDet) {
                        $bienDet = $devDet->tipo === Asignacion::TIPO_MOBILIARIO
                            ? Mobiliario::withTrashed()->where('id', $devDet->mobiliario_id)->lockForUpdate()->first()
                            : Dispositivo::withTrashed()->where('id', $devDet->dispositivo_id)->lockForUpdate()->first();

                        if (! $bienDet) {
                            return 'No se puede anular la devolución: uno de los bienes asociados ya no existe en el inventario.';
                        }

                        if ($bienDet->estaAsignado()) {
                            $etiqueta = $bienDet->etiqueta ?? 'Sin etiqueta';

                            return "No se puede anular esta devolución: el bien ({$etiqueta}) ya se encuentra actualmente asignado en otra asignación activa. Debe resolver esa asignación antes de poder reactivar la anterior.";
                        }

                        // Validar si el bien está en taller o mantenimiento vinculado
                        $mantenimientoVinculado = ($devDet->tipo === Asignacion::TIPO_MOBILIARIO)
                            ? \App\Models\MantenimientoMobiliario::where(function ($q) use ($devolucionBloqueada, $asignacion) {
                                $q->where('devolucion_id', $devolucionBloqueada->id)
                                    ->orWhere('asignacion_id', $asignacion->id);
                            })->where('mobiliario_id', $bienDet->id)->whereIn('estado', [
                                \App\Models\MantenimientoMobiliario::ESTADO_EN_PROCESO,
                                \App\Models\MantenimientoMobiliario::ESTADO_IRREPARABLE,
                            ])->first()
                            : \App\Models\MantenimientoDispositivo::where(function ($q) use ($devolucionBloqueada, $asignacion) {
                                $q->where('devolucion_id', $devolucionBloqueada->id)
                                    ->orWhere('asignacion_id', $asignacion->id);
                            })->where('dispositivo_id', $bienDet->id)->whereIn('estado', [
                                \App\Models\MantenimientoDispositivo::ESTADO_EN_PROCESO,
                                \App\Models\MantenimientoDispositivo::ESTADO_IRREPARABLE,
                            ])->first();

                        if ($mantenimientoVinculado) {
                            $mantenimientoVinculado->update([
                                'estado' => 'cancelado',
                                'fecha_fin' => now(),
                                'solucion_aplicada' => 'Mantenimiento cancelado automáticamente por anulación del acta de devolución.',
                            ]);
                        } elseif ($bienDet->estaEnMantenimiento()) {
                            $etiqueta = $bienDet->etiqueta ?? 'Sin etiqueta';

                            return "No se puede anular la devolución: el bien ({$etiqueta}) se encuentra actualmente en taller o mantenimiento activo.";
                        }

                        $bienes[] = ['devDet' => $devDet, 'bien' => $bienDet];
                    }

                    // Validar coherencia de sede y colaborador
                    if (! $asignacion->es_area_comun && $asignacion->empleado_id) {
                        $empleado = Empleado::withTrashed()->where('id', $asignacion->empleado_id)->lockForUpdate()->first();

                        if (! $empleado || $empleado->trashed()) {
                            return 'No se puede anular esta devolución: el colaborador asociado a esta asignación fue dado de baja o no existe.';
                        }

                        foreach ($bienes as $pair) {
                            $b = $pair['bien'];
                            if ($b->ubicacion !== $empleado->ubicacion) {
                                return "No se puede anular esta devolución: el bien ({$b->etiqueta}) pertenece a la Sede {$b->ubicacion} y el colaborador a la Sede {$empleado->ubicacion}.";
                            }
                        }
                    }

                    $devolucionBloqueada->motivo_anulacion = $validated['motivo_anulacion'];
                    $devolucionBloqueada->anulado_por_user_id = $request->user()->id;
                    $devolucionBloqueada->save();
                    $devolucionBloqueada->delete();

                    foreach ($bienes as $pair) {
                        $devDet = $pair['devDet'];
                        $bienDet = $pair['bien'];
                        $asigDet = $devDet->asignacionDetalle;

                        if ($asigDet) {
                            $asigDet->estado_custodia = \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA;
                            $asigDet->save();
                        }

                        if ($bienDet->trashed()) {
                            $bienDet->restore();
                            $bienDet->update([
                                'motivo_baja' => null,
                                'baja_por_user_id' => null,
                            ]);
                        }

                        if (! empty($devDet->estado_anterior)) {
                            $tuvoMantenimientoCompletado = ($devDet->tipo === Asignacion::TIPO_MOBILIARIO)
                                ? \App\Models\MantenimientoMobiliario::where('devolucion_id', $devolucionBloqueada->id)->where('estado', 'completado')->exists()
                                : \App\Models\MantenimientoDispositivo::where('devolucion_id', $devolucionBloqueada->id)->where('estado', 'completado')->exists();

                            if ($tuvoMantenimientoCompletado) {
                                $bienDet->estado = 'Usado / Segunda mano';
                            } else {
                                $bienDet->estado = $devDet->estado_anterior;
                            }
                        }
                        $bienDet->disponibilidad = $bienDet::DISPONIBILIDAD_ASIGNADO;
                        $bienDet->save();
                    }

                    return null;
                }

                $item = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
                    ? Mobiliario::withTrashed()->where('id', $asignacion->id_referencia)->lockForUpdate()->first()
                    : Dispositivo::withTrashed()->where('id', $asignacion->id_referencia)->lockForUpdate()->first();

                if (! $item) {
                    return 'No se puede anular la devolución: el bien asociado ya no existe en el inventario.';
                }

                if ($item->estaAsignado()) {
                    return 'No se puede anular esta devolución: el bien ya se encuentra actualmente asignado en otra asignación activa. Debe resolver esa asignación antes de poder reactivar la anterior.';
                }

                // Validar si el bien está en taller o mantenimiento vinculado (🟡-1 & 🟡-3)
                $mantenimientoVinculado = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
                    ? \App\Models\MantenimientoMobiliario::where(function ($q) use ($devolucionBloqueada, $asignacion) {
                        $q->where('devolucion_id', $devolucionBloqueada->id)
                            ->orWhere('asignacion_id', $asignacion->id);
                    })->whereIn('estado', [
                        \App\Models\MantenimientoMobiliario::ESTADO_EN_PROCESO,
                        \App\Models\MantenimientoMobiliario::ESTADO_IRREPARABLE,
                    ])->first()
                    : \App\Models\MantenimientoDispositivo::where(function ($q) use ($devolucionBloqueada, $asignacion) {
                        $q->where('devolucion_id', $devolucionBloqueada->id)
                            ->orWhere('asignacion_id', $asignacion->id);
                    })->whereIn('estado', [
                        \App\Models\MantenimientoDispositivo::ESTADO_EN_PROCESO,
                        \App\Models\MantenimientoDispositivo::ESTADO_IRREPARABLE,
                    ])->first();

                if ($mantenimientoVinculado) {
                    $mantenimientoVinculado->update([
                        'estado' => 'cancelado',
                        'fecha_fin' => now(),
                        'solucion_aplicada' => 'Mantenimiento cancelado automáticamente por anulación del acta de devolución.',
                    ]);
                } elseif ($item && $item->estaEnMantenimiento()) {
                    return 'No se puede anular la devolución: el bien se encuentra actualmente en taller o mantenimiento activo.';
                }

                // Validar coherencia de sede y colaborador
                if (! $asignacion->es_area_comun && $asignacion->empleado_id) {
                    $empleado = Empleado::withTrashed()->where('id', $asignacion->empleado_id)->lockForUpdate()->first();

                    if (! $empleado || $empleado->trashed()) {
                        return 'No se puede anular esta devolución: el colaborador asociado a esta asignación fue dado de baja o no existe.';
                    }

                    if ($item->ubicacion !== $empleado->ubicacion) {
                        return "No se puede anular esta devolución: el bien pertenece a la Sede {$item->ubicacion} y el colaborador a la Sede {$empleado->ubicacion}.";
                    }
                }

                // Si el bien había sido enviado al archivo de bajas por devolución dañada, restaurarlo (🟡-3)
                if ($item && $item->trashed()) {
                    $item->restore();
                    $item->update([
                        'motivo_baja' => null,
                        'baja_por_user_id' => null,
                    ]);
                }

                $devolucionBloqueada->motivo_anulacion = $validated['motivo_anulacion'];
                $devolucionBloqueada->anulado_por_user_id = $request->user()->id;
                $devolucionBloqueada->save();
                $devolucionBloqueada->delete();

                // Restaurar el estado físico original que tenía el bien antes de registrar la devolución
                if (! empty($devolucionBloqueada->estado_anterior)) {
                    $tuvoMantenimientoCompletado = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
                        ? \App\Models\MantenimientoMobiliario::where('devolucion_id', $devolucionBloqueada->id)->where('estado', 'completado')->exists()
                        : \App\Models\MantenimientoDispositivo::where('devolucion_id', $devolucionBloqueada->id)->where('estado', 'completado')->exists();

                    if ($tuvoMantenimientoCompletado) {
                        $item->estado = 'Usado / Segunda mano';
                    } else {
                        $item->estado = $devolucionBloqueada->estado_anterior;
                    }
                }

                // Al anular la devolución, el bien regresa a estar Asignado a su custodio anterior
                $item->disponibilidad = $item::DISPONIBILIDAD_ASIGNADO;
                $item->save();

                return null;
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Ocurrió un error inesperado al anular la devolución. Por favor intente nuevamente.');
        }

        if ($error) {
            return back()->with('error', $error);
        }

        return redirect()->route('devoluciones.index')
            ->with('success', 'Acta de devolución anulada. El bien ha retornado a su estado asignado anterior.');
    }

    /**
     * Reactivar una devolución anulada por error previo.
     */
    public function restore(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('admin');

        $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Debe ingresar su contraseña de administrador para reactivar esta devolución.',
        ]);

        if (! Hash::check($request->password, $request->user()->password)) {
            return back()->with('error', 'Contraseña incorrecta. No se pudo reactivar la devolución.');
        }

        try {
            $error = DB::transaction(function () use ($id, $request): ?string {
                // Orden canónico de locks: Asignación -> Item -> Devolución (🟡-1)
                $devolucionPrevia = Devolucion::onlyTrashed()->where('id', $id)->first();
                if (! $devolucionPrevia) {
                    return 'Esta devolución ya fue reactivada o no existe en el archivo de bajas.';
                }

                $asignacion = Asignacion::withTrashed()->where('id', $devolucionPrevia->asignacion_id)->lockForUpdate()->firstOrFail();

                $devolucion = Devolucion::onlyTrashed()->where('id', $id)->lockForUpdate()->first();
                if (! $devolucion) {
                    return 'Esta devolución ya fue reactivada por otro usuario.';
                }

                // Asociar relaciones bloqueadas para evitar lecturas stale o redundantes
                $devolucion->setRelation('asignacion', $asignacion);

                if ($devolucion->detalles()->exists() || $asignacion->esMultiple()) {
                    $motivoBloqueo = $devolucion->motivoNoReactivable($request->user());
                    if ($motivoBloqueo) {
                        return $motivoBloqueo;
                    }

                    $detalles = $devolucion->detalles()->get();
                    $adminName = Auth::user()?->name ?? 'Administración';
                    $anuladoPorName = $devolucion->anuladoPor?->name ?? 'Administración';
                    $fechaReactivacion = now()->format('d/m/Y h:i A');
                    $notaReactivacion = "[Reactivación {$fechaReactivacion} por {$adminName}]: Acta reactivada tras haber sido anulada previamente por {$anuladoPorName}.";
                    $devolucion->observaciones = trim(($devolucion->observaciones ?? '')."\n".$notaReactivacion);
                    $devolucion->motivo_anulacion = null;
                    $devolucion->anulado_por_user_id = null;
                    $devolucion->save();
                    $devolucion->restore();

                    foreach ($detalles as $devDet) {
                        $bienDet = $devDet->tipo === Asignacion::TIPO_MOBILIARIO
                            ? Mobiliario::withTrashed()->where('id', $devDet->mobiliario_id)->lockForUpdate()->first()
                            : Dispositivo::withTrashed()->where('id', $devDet->dispositivo_id)->lockForUpdate()->first();

                        $asigDet = $devDet->asignacionDetalle;
                        if ($asigDet) {
                            $asigDet->estado_custodia = \App\Models\AsignacionDetalle::CUSTODIA_DEVUELTO;
                            $asigDet->save();
                        }

                        if ($bienDet) {
                            $estadoPrevio = $bienDet->estado;
                            $bienDet->estado = $devDet->estado_devuelto;

                            if ($devDet->destino === \App\Models\DevolucionDetalle::DESTINO_BAJA) {
                                $bienDet->motivo_baja = 'Baja definitiva por devolución dañada/irreparable';
                                $bienDet->baja_por_user_id = Auth::id();
                                $bienDet->disponibilidad = $bienDet::DISPONIBILIDAD_NO_APLICA;
                                $bienDet->save();
                                $bienDet->delete();
                            } elseif ($devDet->destino === \App\Models\DevolucionDetalle::DESTINO_TALLER) {
                                $bienDet->estado = 'En reparación / En revisión';
                                $bienDet->disponibilidad = $bienDet::DISPONIBILIDAD_NO_APLICA;
                                $bienDet->save();

                                $this->registrarMantenimientoPorDevolucion(
                                    $bienDet,
                                    $asignacion,
                                    $devolucion,
                                    $estadoPrevio,
                                    (bool) $asignacion->es_area_comun,
                                    'Reactivación de acta de devolución'
                                );
                            } else {
                                $bienDet->disponibilidad = $bienDet::calcularDisponibilidad($bienDet->estado, (bool) $asignacion->es_area_comun, false);
                                $bienDet->save();
                            }
                        }
                    }

                    return null;
                }

                $item = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
                    ? Mobiliario::withTrashed()->where('id', $asignacion->id_referencia)->lockForUpdate()->first()
                    : Dispositivo::withTrashed()->where('id', $asignacion->id_referencia)->lockForUpdate()->first();

                if (! $item) {
                    return 'No se puede reactivar: el bien asociado ya no existe en el inventario.';
                }

                // Asociar relaciones bloqueadas para evitar lecturas stale o redundantes
                $devolucion->setRelation('asignacion', $asignacion);
                if ($item) {
                    if ($item instanceof Mobiliario) {
                        $asignacion->setRelation('mobiliario', $item);
                    } else {
                        $asignacion->setRelation('dispositivo', $item);
                    }
                }

                // Verificación estricta de reglas de negocio BAJO LOCKS PESIMISTAS (elimina TOCTOU)
                $motivoBloqueo = $devolucion->motivoNoReactivable($request->user());
                if ($motivoBloqueo) {
                    return $motivoBloqueo;
                }

                $adminName = Auth::user()?->name ?? 'Administración';
                $anuladoPorName = $devolucion->anuladoPor?->name ?? 'Administración';
                $fechaReactivacion = now()->format('d/m/Y h:i A');
                $notaReactivacion = "[Reactivación {$fechaReactivacion} por {$adminName}]: Acta reactivada tras haber sido anulada previamente por {$anuladoPorName}.";
                $devolucion->observaciones = trim(($devolucion->observaciones ?? '')."\n".$notaReactivacion);
                $devolucion->motivo_anulacion = null;
                $devolucion->anulado_por_user_id = null;
                $devolucion->save();
                $devolucion->restore();

                if ($item) {
                    $estadoPrevio = $item->estado;
                    $item->estado = $devolucion->estado_devuelto;
                    $item->disponibilidad = $item::calcularDisponibilidad($item->estado, (bool) $asignacion->es_area_comun, false);
                    $item->save();

                    // Si el acta de devolución lo remitió a reparación, recrear el ticket de taller correspondiente (🟡-1)
                    if ($devolucion->estado_devuelto === 'En reparación / En revisión') {
                        $this->registrarMantenimientoPorDevolucion(
                            $item,
                            $asignacion,
                            $devolucion,
                            $estadoPrevio,
                            (bool) $asignacion->es_area_comun,
                            'Reactivación de acta de devolución'
                        );
                    }
                }

                return null;
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Ocurrió un error inesperado al reactivar la devolución. Por favor intente nuevamente.');
        }

        if ($error) {
            return back()->with('error', $error);
        }

        return redirect()->route('devoluciones.show', $id)
            ->with('success', 'Acta de devolución reactivada exitosamente. El inventario ha sido actualizado.');
    }

    /**
     * Registra un ticket de mantenimiento vinculado a un acta de devolución cuando el bien ingresa a taller.
     */
    private function registrarMantenimientoPorDevolucion(
        Dispositivo|Mobiliario $item,
        Asignacion $asignacion,
        Devolucion $devolucion,
        string $estadoAnterior,
        bool $esAreaComun,
        ?string $motivo = null
    ): void {
        $motivoFalla = ! empty($motivo)
            ? 'Ingresado a taller tras recepción de devolución: '.$motivo
            : (! empty($devolucion->observaciones)
                ? 'Ingresado a taller tras recepción de devolución: '.$devolucion->observaciones
                : 'Revisión técnica requerida tras recepción de devolución');

        if ($item instanceof Mobiliario) {
            \App\Models\MantenimientoMobiliario::create([
                'mobiliario_id' => $item->id,
                'user_id' => Auth::id(),
                'asignacion_id' => $asignacion->id,
                'empleado_id' => $asignacion->empleado_id,
                'tipo' => \App\Models\MantenimientoMobiliario::TIPO_MECANICA,
                'motivo_falla' => $motivoFalla,
                'estado' => \App\Models\MantenimientoMobiliario::ESTADO_EN_PROCESO,
                'fecha_inicio' => now(),
                'estado_fisico_anterior' => $estadoAnterior,
                'es_area_comun' => $esAreaComun,
                'devolucion_id' => $devolucion->id,
            ]);
        } else {
            \App\Models\MantenimientoDispositivo::create([
                'dispositivo_id' => $item->id,
                'user_id' => Auth::id(),
                'asignacion_id' => $asignacion->id,
                'empleado_id' => $asignacion->empleado_id,
                'tipo' => \App\Models\MantenimientoDispositivo::TIPO_DIAGNOSTICO,
                'motivo_falla' => $motivoFalla,
                'estado' => \App\Models\MantenimientoDispositivo::ESTADO_EN_PROCESO,
                'fecha_inicio' => now(),
                'estado_fisico_anterior' => $estadoAnterior,
                'es_area_comun' => $esAreaComun,
                'devolucion_id' => $devolucion->id,
            ]);
        }
    }
}
