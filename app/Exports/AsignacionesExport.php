<?php

namespace App\Exports;

use App\Models\Asignacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AsignacionesExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    private Request $request;

    public function __construct(Request|array $filtros = [])
    {
        if ($filtros instanceof Request) {
            $this->request = $filtros;
        } else {
            $this->request = new Request((array) $filtros);
        }
    }

    public function query(): Builder
    {
        $estadoActa = $this->request->input('estado_acta');
        if ($estadoActa === 'anuladas' || $this->request->boolean('bajas_solamente')) {
            $query = Asignacion::onlyTrashed()->with(['anuladoPor', 'empleado', 'mobiliario', 'dispositivo', 'detalles.dispositivo', 'detalles.mobiliario']);
        } elseif ($estadoActa === 'todas') {
            // Historial de asignaciones: Activas en custodia + Anuladas (excluye devueltas que pertenecen a Devoluciones)
            $query = Asignacion::withTrashed()
                ->where(function ($q) {
                    $q->activas()
                        ->orWhereNotNull('asignacions.deleted_at');
                })
                ->with(['anuladoPor', 'empleado', 'mobiliario', 'dispositivo', 'detalles.dispositivo', 'detalles.mobiliario']);
        } else {
            $query = Asignacion::activas()->with(['empleado', 'mobiliario', 'dispositivo', 'detalles.dispositivo', 'detalles.mobiliario']);
        }

        $tipo = $this->request->input('tipo');
        if ($tipo && in_array($tipo, [Asignacion::TIPO_MOBILIARIO, Asignacion::TIPO_DISPOSITIVO], true)) {
            $query->where(function (Builder $q) use ($tipo, $estadoActa): void {
                $q->where('tipo', $tipo)
                    ->orWhere(function (Builder $sub) use ($tipo, $estadoActa): void {
                        $sub->where('tipo', Asignacion::TIPO_MULTIPLE)
                            ->whereHas('detalles', function (Builder $d) use ($tipo, $estadoActa): void {
                                $d->where('tipo', $tipo);
                                if ($estadoActa === 'activas') {
                                    $d->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
                                }
                            });
                    });
            });
        }

        $sede = $this->request->input('sede');
        if ($sede && in_array($sede, \App\Models\Empleado::UBICACIONES, true)) {
            $query->where(function (Builder $q) use ($sede, $estadoActa): void {
                $q->whereHas('empleado', fn (Builder $sub) => $sub->where('ubicacion', $sede))
                    ->orWhereHas('mobiliario', fn (Builder $sub) => $sub->where('ubicacion', $sede))
                    ->orWhereHas('dispositivo', fn (Builder $sub) => $sub->where('ubicacion', $sede))
                    ->orWhereHas('detalles', function (Builder $sub) use ($sede, $estadoActa): void {
                        if ($estadoActa === 'activas') {
                            $sub->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
                        }
                        $sub->where(function (Builder $w) use ($sede): void {
                            $w->whereHas('mobiliario', fn (Builder $m) => $m->where('ubicacion', $sede))
                                ->orWhereHas('dispositivo', fn (Builder $d) => $d->where('ubicacion', $sede));
                        });
                    });
            });
        }

        $fechaInicio = rescue(fn () => $this->request->filled('fecha_inicio') ? $this->request->date('fecha_inicio') : null);
        $fechaFin = rescue(fn () => $this->request->filled('fecha_fin') ? $this->request->date('fecha_fin') : null);

        if ($fechaInicio && $fechaFin && $fechaInicio->gt($fechaFin)) {
            [$fechaInicio, $fechaFin] = [$fechaFin, $fechaInicio];
        }

        if ($fechaInicio) {
            $query->whereDate('fecha_entrega', '>=', $fechaInicio);
        }

        if ($fechaFin) {
            $query->whereDate('fecha_entrega', '<=', $fechaFin);
        }

        $buscar = trim((string) $this->request->input('buscar', $this->request->input('elemento', $this->request->input('empleado', ''))));
        if ($buscar !== '') {
            $buscarSafe = addcslashes($buscar, '%_\\');
            $buscarIdentidad = addcslashes(\App\Models\Empleado::normalizarIdentidad($buscar), '%_\\');

            $query->where(function (Builder $q) use ($buscarSafe, $buscarIdentidad): void {
                $q->whereHas('empleado', function (Builder $sub) use ($buscarSafe, $buscarIdentidad): void {
                    $sub->where('nombre_completo', 'like', "%{$buscarSafe}%")
                        ->orWhere('identidad', 'like', "%{$buscarSafe}%")
                        ->orWhere('codigo', 'like', "%{$buscarSafe}%");

                    if ($buscarIdentidad !== '' && $buscarIdentidad !== $buscarSafe) {
                        $sub->orWhere('identidad', 'like', "%{$buscarIdentidad}%");
                    }
                })
                    ->orWhere('area', 'like', "%{$buscarSafe}%")
                    ->orWhere('motivo_anulacion', 'like', "%{$buscarSafe}%")
                    ->orWhereHas('anuladoPor', function (Builder $sub) use ($buscarSafe): void {
                        $sub->where('name', 'like', "%{$buscarSafe}%");
                    })
                    ->orWhereHas('mobiliario', function (Builder $sub) use ($buscarSafe): void {
                        $sub->where('etiqueta', 'like', "%{$buscarSafe}%")
                            ->orWhere('nombre', 'like', "%{$buscarSafe}%");
                    })
                    ->orWhereHas('dispositivo', function (Builder $sub) use ($buscarSafe): void {
                        $sub->where('etiqueta', 'like', "%{$buscarSafe}%")
                            ->orWhere('nombre', 'like', "%{$buscarSafe}%")
                            ->orWhere('n_serie', 'like', "%{$buscarSafe}%");
                    })
                    ->orWhereHas('detalles', function (Builder $sub) use ($buscarSafe, $estadoActa): void {
                        if ($estadoActa === 'activas') {
                            $sub->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
                        }
                        $sub->where(function (Builder $w) use ($buscarSafe): void {
                            $w->whereHas('mobiliario', function (Builder $m) use ($buscarSafe): void {
                                $m->where('etiqueta', 'like', "%{$buscarSafe}%")
                                    ->orWhere('nombre', 'like', "%{$buscarSafe}%");
                            })->orWhereHas('dispositivo', function (Builder $d) use ($buscarSafe): void {
                                $d->where('etiqueta', 'like', "%{$buscarSafe}%")
                                    ->orWhere('nombre', 'like', "%{$buscarSafe}%")
                                    ->orWhere('n_serie', 'like', "%{$buscarSafe}%");
                            });
                        });
                    });
            });
        }

        return $query->latest('id');
    }

    public function headings(): array
    {
        return [
            'Correlativo Acta',
            'Modalidad del Acta',
            'Estado del Acta',
            'Destino',
            'Custodio / Responsable',
            'DNI / Código',
            'Área / Ubicación',
            'Tipo de Bien',
            'Bien Asignado',
            'Etiqueta / Placa',
            'Número de Serie',
            'Fecha de Entrega',
            'Entregado Por',
            'Fecha de Anulación',
            'Anulado Por',
            'Motivo de Anulación',
        ];
    }

    /**
     * @param  Asignacion  $asignacion
     */
    public function map($asignacion): array
    {
        $correlativo = 'ACT-INV-'.($asignacion->fecha_entrega ? $asignacion->fecha_entrega->format('Y') : date('Y')).'-'.str_pad((string) $asignacion->id, 4, '0', STR_PAD_LEFT);
        $destino = $asignacion->es_area_comun ? 'Área Común' : 'Colaborador';
        $custodio = $asignacion->es_area_comun
            ? 'Espacio Institucional: '.$asignacion->area
            : ($asignacion->empleado?->nombre_completo ?? 'Sin custodio asignado');
        $dniCodigo = $asignacion->es_area_comun
            ? 'No aplica (Área Común)'
            : ($asignacion->empleado ? "{$asignacion->empleado->codigo} - {$asignacion->empleado->identidad_formateada}" : 'Sin registro de DNI');

        $estadoTexto = $asignacion->trashed()
            ? 'Anulada (Dada de Baja)'
            : 'Activa en Custodia';

        $fechaAnulacion = $asignacion->trashed()
            ? ($asignacion->deleted_at?->format('d/m/Y H:i') ?? 'Sin fecha')
            : 'No aplica (Acta vigente)';
        $anuladoPor = $asignacion->trashed()
            ? ($asignacion->anuladoPor?->name ?? 'Usuario no disponible')
            : 'No aplica (Acta vigente)';
        $motivoAnulacion = $asignacion->trashed()
            ? ($asignacion->motivo_anulacion ?? 'Sin motivo registrado')
            : 'No aplica (Acta vigente)';

        $tipoFiltro = $this->request->input('tipo');

        if ($asignacion->esMultiple()) {
            $rows = [];
            $esActivas = ($this->request->input('estado_acta') ?? 'activas') === 'activas' && ! $asignacion->trashed();
            $detallesBase = $esActivas
                ? $asignacion->detalles->where('estado_custodia', \App\Models\AsignacionDetalle::CUSTODIA_EN_CUSTODIA)
                : $asignacion->detalles;
            $totalBienes = $detallesBase->count();
            $modalidad = "Múltiple ({$totalBienes} bienes)";

            foreach ($detallesBase as $detalle) {
                if ($tipoFiltro && in_array($tipoFiltro, [Asignacion::TIPO_DISPOSITIVO, Asignacion::TIPO_MOBILIARIO], true) && $detalle->tipo !== $tipoFiltro) {
                    continue;
                }

                $bien = $detalle->bien;
                $tipoBien = $detalle->tipo === 'dispositivo' ? 'Dispositivo' : 'Mobiliario';
                $serie = ($detalle->tipo === 'dispositivo' && ! empty($bien?->n_serie))
                    ? $bien->n_serie
                    : ($detalle->tipo === 'dispositivo' ? 'Sin número de serie' : 'No aplica (Mobiliario)');

                $rows[] = [
                    $correlativo,
                    $modalidad,
                    $estadoTexto,
                    $destino,
                    $custodio,
                    $dniCodigo,
                    $asignacion->area ?: 'Sin área especificada',
                    $tipoBien,
                    $bien?->nombre ?: 'Sin nombre especificado',
                    $bien?->etiqueta ?: 'Sin placa registrada',
                    $serie,
                    $asignacion->fecha_entrega?->format('d/m/Y') ?? 'Sin fecha de entrega',
                    $asignacion->entregado_por ?: 'Control de Bienes CCISUR',
                    $fechaAnulacion,
                    $anuladoPor,
                    $motivoAnulacion,
                ];
            }

            return $rows;
        }

        $bien = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO ? $asignacion->mobiliario : $asignacion->dispositivo;
        $tipoBien = $asignacion->tipo === Asignacion::TIPO_DISPOSITIVO ? 'Dispositivo' : 'Mobiliario';
        $serie = ($asignacion->tipo === Asignacion::TIPO_DISPOSITIVO && ! empty($bien?->n_serie))
            ? $bien->n_serie
            : ($asignacion->tipo === Asignacion::TIPO_DISPOSITIVO ? 'Sin número de serie' : 'No aplica (Mobiliario)');

        return [
            $correlativo,
            'Individual',
            $estadoTexto,
            $destino,
            $custodio,
            $dniCodigo,
            $asignacion->area ?: 'Sin área especificada',
            $tipoBien,
            $bien?->nombre ?: 'Sin nombre especificado',
            $bien?->etiqueta ?: 'Sin placa registrada',
            $serie,
            $asignacion->fecha_entrega?->format('d/m/Y') ?? 'Sin fecha de entrega',
            $asignacion->entregado_por ?: 'Control de Bienes CCISUR',
            $fechaAnulacion,
            $anuladoPor,
            $motivoAnulacion,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => 'FFFFFFFF'],
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF002855'], // Brand Navy CCISUR
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}
