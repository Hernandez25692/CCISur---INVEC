<?php

namespace App\Http\Controllers;

use App\Models\AsignacionDetalle;
use App\Models\Empleado;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class EmpleadoController extends Controller
{
    public function index(Request $request): View
    {
        $query = Empleado::query()
            ->with(['asignacionesActivas.detalles'])
            ->withCount(['asignacionesActivas', 'asignaciones']);

        if ($request->filled('buscar')) {
            $terminoRaw = trim((string) $request->input('buscar'));
            $termino = addcslashes($terminoRaw, '%_\\');
            $terminoSinGuiones = addcslashes(Empleado::normalizarIdentidad($terminoRaw), '%_\\');

            $query->where(function (Builder $q) use ($termino, $terminoSinGuiones): void {
                $q->where('nombre_completo', 'like', "%{$termino}%")
                    ->orWhere('codigo', 'like', "%{$termino}%")
                    ->orWhere('identidad', 'like', "%{$termino}%");

                if ($terminoSinGuiones !== '' && $terminoSinGuiones !== $termino) {
                    $q->orWhere('identidad', 'like', "%{$terminoSinGuiones}%");
                }
            });
        }

        if ($request->filled('gerencia')) {
            $query->where('gerencia', (string) $request->input('gerencia'));
        }

        if ($request->filled('ubicacion')) {
            $query->where('ubicacion', (string) $request->input('ubicacion'));
        }

        $hayFiltros = collect($request->only(['buscar', 'gerencia', 'ubicacion']))
            ->filter(fn ($valor): bool => filled($valor))
            ->isNotEmpty();

        $empleados = $query->latest()->orderByDesc('id')->paginate(15)->withQueryString();
        $inactivosCount = Empleado::onlyTrashed()->count();

        return view('empleados.index', compact('empleados', 'hayFiltros', 'inactivosCount'));
    }

    public function create(): View
    {
        Gate::authorize('admin');

        return view('empleados.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        $request->merge([
            'identidad' => Empleado::normalizarIdentidad($request->input('identidad')),
            'nombre_completo' => trim((string) $request->input('nombre_completo')),
        ]);

        $identidadLimpia = Empleado::normalizarIdentidad($request->input('identidad'));
        $empleadoExistente = Empleado::withTrashed()->where('identidad', $identidadLimpia)->first();

        $mensajeUnique = 'Este número de identidad ya se encuentra registrado en el sistema.';
        if ($empleadoExistente) {
            if ($empleadoExistente->trashed()) {
                $mensajeUnique = "Este número de identidad pertenece a «{$empleadoExistente->nombre_completo}», quien fue dado de baja. Puedes reactivarlo desde el listado de bajas.";
            } else {
                $mensajeUnique = "Este número de identidad ya está registrado en el colaborador «{$empleadoExistente->nombre_completo}» ({$empleadoExistente->codigo}).";
            }
        }

        $validated = $request->validate([
            'identidad' => ['required', 'string', 'regex:/^\d{13}$/', Rule::unique('empleados', 'identidad')],
            'nombre_completo' => ['required', 'string', 'max:255'],
            'gerencia' => ['required', Rule::in(Empleado::gerenciasDisponibles())],
            'ubicacion' => ['required', Rule::in(Empleado::UBICACIONES)],
        ], [
            'identidad.required' => 'El número de identidad (DNI) es obligatorio.',
            'identidad.regex' => 'El número de identidad debe contener exactamente 13 dígitos numéricos.',
            'identidad.unique' => $mensajeUnique,
            'nombre_completo.required' => 'El nombre completo del colaborador es obligatorio.',
            'gerencia.required' => 'Debe seleccionar una gerencia.',
            'ubicacion.required' => 'Debe seleccionar una sede o ubicación.',
        ]);

        DB::transaction(function () use ($validated): void {
            $maxNumero = Empleado::withTrashed()
                ->lockForUpdate()
                ->pluck('codigo')
                ->map(fn ($cod): int => (int) preg_replace('/\D+/', '', (string) $cod))
                ->max() ?? 0;

            $proximoNumero = $maxNumero + 1;
            $codigo = 'EM'.str_pad((string) $proximoNumero, 3, '0', STR_PAD_LEFT);

            while (Empleado::withTrashed()->where('codigo', $codigo)->exists()) {
                $proximoNumero++;
                $codigo = 'EM'.str_pad((string) $proximoNumero, 3, '0', STR_PAD_LEFT);
            }

            Empleado::create([
                'codigo' => $codigo,
                ...$validated,
            ]);
        });

        return redirect()->route('empleados.index')->with('success', 'Colaborador registrado correctamente.');
    }

    public function show(Empleado $empleado): RedirectResponse
    {
        return redirect()->route('empleados.historial', $empleado->id);
    }

    public function edit(Empleado $empleado): View
    {
        Gate::authorize('admin');

        $empleado->load(['asignacionesActivas.detalles']);
        $empleado->loadCount(['asignacionesActivas', 'asignaciones']);
        $tieneAsignacionActiva = $empleado->tieneAsignacionesActivas();

        return view('empleados.edit', compact('empleado', 'tieneAsignacionActiva'));
    }

    public function update(Request $request, Empleado $empleado): RedirectResponse
    {
        Gate::authorize('admin');

        $tieneAsignacionActiva = $empleado->tieneAsignacionesActivas();

        $request->merge([
            'identidad' => Empleado::normalizarIdentidad($request->input('identidad')),
            'nombre_completo' => trim((string) $request->input('nombre_completo')),
        ]);

        $identidadLimpia = Empleado::normalizarIdentidad($request->input('identidad'));
        $empleadoExistente = Empleado::withTrashed()
            ->where('identidad', $identidadLimpia)
            ->where('id', '!=', $empleado->id)
            ->first();

        $mensajeUnique = 'Este número de identidad ya pertenece a otro colaborador registrado.';
        if ($empleadoExistente) {
            if ($empleadoExistente->trashed()) {
                $mensajeUnique = "Este número de identidad pertenece a «{$empleadoExistente->nombre_completo}», quien fue dado de baja. Puedes reactivarlo desde el listado de bajas.";
            } else {
                $mensajeUnique = "Este número de identidad ya está registrado en el colaborador «{$empleadoExistente->nombre_completo}» ({$empleadoExistente->codigo}).";
            }
        }

        $validated = $request->validate([
            'identidad' => [
                'required',
                'string',
                'regex:/^\d{13}$/',
                Rule::unique('empleados', 'identidad')->ignore($empleado->id),
            ],
            'nombre_completo' => ['required', 'string', 'max:255'],
            'gerencia' => ['required', Rule::in(array_values(array_unique(array_merge(Empleado::gerenciasDisponibles(), array_filter([$empleado->gerencia])))))],
            'ubicacion' => [$tieneAsignacionActiva ? 'nullable' : 'required', Rule::in(Empleado::UBICACIONES)],
        ], [
            'identidad.required' => 'El número de identidad (DNI) es obligatorio.',
            'identidad.regex' => 'El número de identidad debe contener exactamente 13 dígitos numéricos.',
            'identidad.unique' => $mensajeUnique,
            'nombre_completo.required' => 'El nombre completo del colaborador es obligatorio.',
            'gerencia.required' => 'Debe seleccionar una gerencia.',
            'ubicacion.required' => 'Debe seleccionar una sede o ubicación.',
        ]);

        if ($tieneAsignacionActiva) {
            $validated['ubicacion'] = $empleado->ubicacion;
        }

        $empleado->update($validated);

        if ($request->input('from') === 'expediente' || $request->input('from') === 'historial') {
            return redirect()->route('asignaciones.historial', $empleado->id)->with('success', 'Colaborador actualizado correctamente.');
        }

        return redirect()->route('empleados.index')->with('success', 'Colaborador actualizado correctamente.');
    }

    public function destroy(Empleado $empleado): RedirectResponse
    {
        Gate::authorize('admin');

        return DB::transaction(function () use ($empleado): RedirectResponse {
            $empleadoActualizado = Empleado::lockForUpdate()->find($empleado->id);

            if (! $empleadoActualizado) {
                return redirect()->route('empleados.index')->with('error', 'El colaborador ya no existe.');
            }

            $empleadoActualizado->loadCount(['asignacionesActivas']);

            if (! $empleadoActualizado->puede_darse_de_baja) {
                return redirect()
                    ->route('empleados.index')
                    ->with('error', $empleadoActualizado->motivo_no_baja ?? 'No se puede dar de baja a este colaborador.');
            }

            $empleadoActualizado->update([
                'baja_por_user_id' => Auth::id(),
            ]);

            $empleadoActualizado->delete();

            return redirect()->route('empleados.index')->with('success', 'Colaborador dado de baja correctamente.');
        });
    }

    public function bajas(Request $request): View
    {
        $query = Empleado::onlyTrashed()->with(['dadoDeBajaPor'])->withCount(['asignacionesActivas', 'asignaciones']);

        if ($request->filled('buscar')) {
            $terminoRaw = trim((string) $request->input('buscar'));
            $termino = addcslashes($terminoRaw, '%_\\');
            $terminoSinGuiones = addcslashes(Empleado::normalizarIdentidad($terminoRaw), '%_\\');

            $query->where(function (Builder $q) use ($termino, $terminoSinGuiones): void {
                $q->where('nombre_completo', 'like', "%{$termino}%")
                    ->orWhere('codigo', 'like', "%{$termino}%")
                    ->orWhere('identidad', 'like', "%{$termino}%");

                if ($terminoSinGuiones !== '' && $terminoSinGuiones !== $termino) {
                    $q->orWhere('identidad', 'like', "%{$terminoSinGuiones}%");
                }
            });
        }

        if ($request->filled('gerencia')) {
            $query->where('gerencia', (string) $request->input('gerencia'));
        }

        if ($request->filled('ubicacion')) {
            $query->where('ubicacion', (string) $request->input('ubicacion'));
        }

        $hayFiltros = collect($request->only(['buscar', 'gerencia', 'ubicacion']))
            ->filter(fn ($valor): bool => filled($valor))
            ->isNotEmpty();

        $empleados = $query->latest('deleted_at')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('empleados.bajas', compact('empleados', 'hayFiltros'));
    }

    public function reactivar(int $id): RedirectResponse
    {
        Gate::authorize('admin');

        return DB::transaction(function () use ($id): RedirectResponse {
            $empleado = Empleado::onlyTrashed()->lockForUpdate()->find($id);

            if (! $empleado) {
                return redirect()->route('empleados.bajas')->with('info', 'El colaborador ya se encuentra activo o no existe en el archivo de bajas.');
            }

            $empleado->restore();

            $empleado->update([
                'baja_por_user_id' => null,
                'reactivado_por_user_id' => Auth::id(),
            ]);

            return redirect()->route('empleados.bajas')->with('success', "Colaborador {$empleado->nombre_completo} reactivado correctamente.");
        });
    }

    public function historial(Request $request, Empleado $empleado): View
    {
        $empleado->load([
            'dadoDeBajaPor',
            'reactivadoPor',
            'asignaciones.detalles',
            'asignaciones.devolucion',
            'asignacionesActivas.detalles',
        ]);
        $empleado->loadCount(['asignacionesActivas', 'asignaciones']);

        $totalActivos = $empleado->total_bienes_activos;
        $totalDevueltos = $empleado->total_bienes_devueltos;

        $query = $empleado->asignaciones()->with([
            'mobiliario',
            'dispositivo',
            'devolucion',
            'devoluciones.detalles',
            'detalles.mobiliario',
            'detalles.dispositivo',
        ]);

        if ($request->filled('buscar')) {
            $termino = addcslashes(trim((string) $request->input('buscar')), '%_\\');
            $query->where(function (Builder $q) use ($termino): void {
                $q->where('area', 'like', "%{$termino}%")
                    ->orWhere(function (Builder $sub) use ($termino): void {
                        $sub->where('tipo', 'mobiliario')
                            ->whereHas('mobiliario', function (Builder $m) use ($termino): void {
                                $m->where('nombre', 'like', "%{$termino}%")
                                    ->orWhere('etiqueta', 'like', "%{$termino}%");
                            });
                    })
                    ->orWhere(function (Builder $sub) use ($termino): void {
                        $sub->where('tipo', 'dispositivo')
                            ->whereHas('dispositivo', function (Builder $d) use ($termino): void {
                                $d->where('nombre', 'like', "%{$termino}%")
                                    ->orWhere('etiqueta', 'like', "%{$termino}%")
                                    ->orWhere('n_serie', 'like', "%{$termino}%");
                            });
                    })
                    ->orWhereHas('detalles', function (Builder $det) use ($termino): void {
                        $det->whereHas('mobiliario', function (Builder $m) use ($termino): void {
                            $m->where('nombre', 'like', "%{$termino}%")
                                ->orWhere('etiqueta', 'like', "%{$termino}%");
                        })->orWhereHas('dispositivo', function (Builder $d) use ($termino): void {
                            $d->where('nombre', 'like', "%{$termino}%")
                                ->orWhere('etiqueta', 'like', "%{$termino}%")
                                ->orWhere('n_serie', 'like', "%{$termino}%");
                        });
                    });
            });
        }

        if ($request->filled('tipo')) {
            $tipo = (string) $request->input('tipo');
            $query->where(function (Builder $q) use ($tipo): void {
                $q->where('tipo', $tipo)
                    ->orWhere(function (Builder $sub) use ($tipo): void {
                        $sub->where('tipo', \App\Models\Asignacion::TIPO_MULTIPLE)
                            ->whereHas('detalles', fn (Builder $d) => $d->where('tipo', $tipo));
                    });
            });
        }

        $estadoFiltro = (string) $request->input('estado', '');
        if ($estadoFiltro === 'en_poder') {
            $query->where(function (Builder $q): void {
                $q->where(function (Builder $u): void {
                    $u->where('tipo', '!=', \App\Models\Asignacion::TIPO_MULTIPLE)
                        ->whereDoesntHave('devolucion');
                })->orWhere(function (Builder $m): void {
                    $m->where('tipo', \App\Models\Asignacion::TIPO_MULTIPLE)
                        ->whereHas('detalles', fn (Builder $d) => $d->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA))
                        ->whereDoesntHave('detalles', fn (Builder $d) => $d->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_DEVUELTO));
                });
            });
        } elseif ($estadoFiltro === 'parcial') {
            $query->where('tipo', \App\Models\Asignacion::TIPO_MULTIPLE)
                ->whereHas('detalles', fn (Builder $d) => $d->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA))
                ->whereHas('detalles', fn (Builder $d) => $d->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_DEVUELTO));
        } elseif ($estadoFiltro === 'devuelto') {
            $query->where(function (Builder $q): void {
                $q->where(function (Builder $u): void {
                    $u->where('tipo', '!=', \App\Models\Asignacion::TIPO_MULTIPLE)
                        ->whereHas('devolucion');
                })->orWhere(function (Builder $m): void {
                    $m->where('tipo', \App\Models\Asignacion::TIPO_MULTIPLE)
                        ->whereDoesntHave('detalles', fn (Builder $d) => $d->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA))
                        ->whereHas('detalles', fn (Builder $d) => $d->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_DEVUELTO));
                });
            });
        }

        $hayFiltros = collect($request->only(['buscar', 'tipo', 'estado']))
            ->filter(fn ($valor): bool => filled($valor))
            ->isNotEmpty();

        $asignaciones = $query->latest('fecha_entrega')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $bienesEnCustodia = $this->obtenerBienesEnCustodia($empleado);
        $dispositivosVigentes = $bienesEnCustodia['dispositivos'];
        $mobiliarioVigente = $bienesEnCustodia['mobiliario'];

        return view('asignaciones.historial', compact(
            'empleado',
            'asignaciones',
            'totalActivos',
            'totalDevueltos',
            'hayFiltros',
            'dispositivosVigentes',
            'mobiliarioVigente'
        ));
    }

    /**
     * Genera en tiempo real el PDF oficial con los bienes actualmente vigentes en custodia del colaborador.
     */
    public function custodiaPdf(Empleado $empleado): Response|RedirectResponse
    {
        $bienesEnCustodia = $this->obtenerBienesEnCustodia($empleado);
        $dispositivosVigentes = $bienesEnCustodia['dispositivos'];
        $mobiliarioVigente = $bienesEnCustodia['mobiliario'];

        if (empty($dispositivosVigentes) && empty($mobiliarioVigente)) {
            return redirect()
                ->back(302, [], route($empleado->trashed() ? 'empleados.bajas' : 'empleados.index'))
                ->with('warning', "El colaborador {$empleado->nombre_completo} no tiene bienes activos en custodia actualmente.");
        }

        $pdf = Pdf::loadView('empleados.custodia_pdf', compact(
            'empleado',
            'dispositivosVigentes',
            'mobiliarioVigente'
        ))->setPaper('letter', 'portrait');

        return $pdf->stream("Custodia_Vigente_{$empleado->codigo}.pdf");
    }

    /**
     * Construye el listado vigente en tiempo real de dispositivos y mobiliario en custodia del colaborador.
     *
     * @return array{dispositivos: array<int, array<string, mixed>>, mobiliario: array<int, array<string, mixed>>}
     */
    private function obtenerBienesEnCustodia(Empleado $empleado): array
    {
        $asignacionesActivas = $empleado->asignacionesActivas()
            ->with([
                'dispositivo',
                'mobiliario',
                'detalles.dispositivo',
                'detalles.mobiliario',
            ])
            ->orderBy('fecha_entrega')
            ->orderBy('id')
            ->get();

        $dispositivosVigentes = [];
        $mobiliarioVigente = [];

        foreach ($asignacionesActivas as $asig) {
            $anio = $asig->fecha_entrega?->format('Y') ?? $asig->created_at?->format('Y') ?? now()->format('Y');
            $codigoActa = sprintf('ASIG-%s-%04d', $anio, (int) $asig->id);
            $fechaEntrega = $asig->fecha_entrega?->format('d/m/Y') ?? 'N/A';
            $area = (string) ($asig->area ?: $empleado->gerencia);

            if ($asig->esMultiple()) {
                foreach ($asig->detalles as $det) {
                    if ($det->estado_custodia !== AsignacionDetalle::CUSTODIA_EN_CUSTODIA) {
                        continue;
                    }

                    if ($det->tipo === 'dispositivo' && $det->dispositivo) {
                        $d = $det->dispositivo;
                        $dispositivosVigentes[] = [
                            'id' => (int) $d->id,
                            'etiqueta' => (string) ($d->etiqueta ?? 'S/E'),
                            'nombre' => (string) $d->nombre,
                            'tipo' => (string) $d->tipo,
                            'marca_modelo' => trim(($d->marca ?? '').' '.($d->modelo ?? '')),
                            'n_serie' => (string) ($d->n_serie ?: 'Sin serie'),
                            'estado' => (string) ($d->estado_corto ?? $d->estado),
                            'acta_codigo' => $codigoActa,
                            'fecha_entrega' => $fechaEntrega,
                            'area' => $area,
                        ];
                    } elseif ($det->tipo === 'mobiliario' && $det->mobiliario) {
                        $m = $det->mobiliario;
                        $mobiliarioVigente[] = [
                            'id' => (int) $m->id,
                            'etiqueta' => (string) ($m->etiqueta ?? 'S/E'),
                            'nombre' => (string) $m->nombre,
                            'tipo' => (string) $m->tipo,
                            'estado' => (string) ($m->estado_corto ?? $m->estado),
                            'acta_codigo' => $codigoActa,
                            'fecha_entrega' => $fechaEntrega,
                            'area' => $area,
                        ];
                    }
                }
            } else {
                if ($asig->tipo === 'dispositivo' && $asig->dispositivo) {
                    $d = $asig->dispositivo;
                    $dispositivosVigentes[] = [
                        'id' => (int) $d->id,
                        'etiqueta' => (string) ($d->etiqueta ?? 'S/E'),
                        'nombre' => (string) $d->nombre,
                        'tipo' => (string) $d->tipo,
                        'marca_modelo' => trim(($d->marca ?? '').' '.($d->modelo ?? '')),
                        'n_serie' => (string) ($d->n_serie ?: 'Sin serie'),
                        'estado' => (string) ($d->estado_corto ?? $d->estado),
                        'acta_codigo' => $codigoActa,
                        'fecha_entrega' => $fechaEntrega,
                        'area' => $area,
                    ];
                } elseif ($asig->tipo === 'mobiliario' && $asig->mobiliario) {
                    $m = $asig->mobiliario;
                    $mobiliarioVigente[] = [
                        'id' => (int) $m->id,
                        'etiqueta' => (string) ($m->etiqueta ?? 'S/E'),
                        'nombre' => (string) $m->nombre,
                        'tipo' => (string) $m->tipo,
                        'estado' => (string) ($m->estado_corto ?? $m->estado),
                        'acta_codigo' => $codigoActa,
                        'fecha_entrega' => $fechaEntrega,
                        'area' => $area,
                    ];
                }
            }
        }

        return [
            'dispositivos' => $dispositivosVigentes,
            'mobiliario' => $mobiliarioVigente,
        ];
    }
}
