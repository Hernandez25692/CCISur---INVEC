<?php

namespace App\Http\Controllers;

use App\Models\Asignacion;
use App\Models\AsignacionDetalle;
use App\Models\Devolucion;
use App\Models\Dispositivo;
use App\Models\Mobiliario;
use App\Support\ActaVerificacionHelper;
use Illuminate\Http\Response;
use Illuminate\View\View;

class VerificacionActaController extends Controller
{
    /**
     * Página pública de verificación para Actas de Asignación (escaneando el QR).
     */
    public function asignacion(string $uuid): View|Response
    {
        $asignacion = Asignacion::withTrashed()
            ->with([
                'empleado',
                'mobiliario',
                'dispositivo',
                'anuladoPor',
                'devolucion',
                'devoluciones',
                'detalles.dispositivo',
                'detalles.mobiliario',
            ])
            ->where('uuid', $uuid)
            ->first();

        if (! $asignacion) {
            return response()->view('verificacion.acta', [
                'encontrado' => false,
                'tipoActa' => 'asignacion',
            ], 404);
        }

        $correlativo = 'ACT-INV-'.($asignacion->fecha_entrega?->format('Y') ?? date('Y')).'-'.str_pad((string) $asignacion->id, 4, '0', STR_PAD_LEFT);

        // Determinar estado en tiempo real
        if ($asignacion->trashed()) {
            $estadoBadge = 'anulada';
            $estadoTitulo = 'ACTA ANULADA';
            $estadoDescripcion = 'Esta acta fue anulada formalmente el '.($asignacion->deleted_at?->format('d/m/Y h:i A') ?? 'N/A').' y carece de validez activa.';
        } elseif ($asignacion->esMultiple()) {
            $enCustodia = $asignacion->totalEnCustodia();
            $devueltos = $asignacion->totalDevueltos();
            if ($enCustodia === 0 && $devueltos > 0) {
                $estadoBadge = 'concluida';
                $estadoTitulo = 'ACTA CONCLUIDA (DEVUELTA)';
                $estadoDescripcion = 'Todos los bienes amparados en esta acta fueron devueltos formalmente a la institución.';
            } elseif ($enCustodia > 0 && $devueltos > 0) {
                $estadoBadge = 'parcial';
                $estadoTitulo = 'PARCIALMENTE DEVUELTA';
                $estadoDescripcion = "Se mantienen {$enCustodia} bien(es) en custodia activa y {$devueltos} bien(es) ya fueron devueltos.";
            } else {
                $estadoBadge = 'vigente';
                $estadoTitulo = 'ACTA VIGENTE';
                $estadoDescripcion = "Documento auténtico emitido por INVEC. {$enCustodia} bien(es) se encuentran en custodia activa.";
            }
        } elseif ($asignacion->devolucion) {
            $estadoBadge = 'concluida';
            $estadoTitulo = 'ACTA CONCLUIDA (DEVUELTA)';
            $estadoDescripcion = 'El bien asignado ya fue devuelto formalmente el '.($asignacion->devolucion->fecha_devolucion?->format('d/m/Y') ?? 'N/A').'.';
        } else {
            $estadoBadge = 'vigente';
            $estadoTitulo = 'ACTA VIGENTE';
            $estadoDescripcion = 'Documento auténtico emitido por INVEC. El bien se encuentra en custodia activa.';
        }

        // Bienes del acta
        $bienes = [];
        if ($asignacion->detalles->isNotEmpty()) {
            foreach ($asignacion->detalles as $det) {
                $b = $det->bien;
                $bienes[] = [
                    'etiqueta' => $b?->etiqueta ?? 'S/E',
                    'nombre' => $b?->nombre ?? 'Bien institucional',
                    'tipo' => ucfirst($det->tipo),
                    'estado_fisico' => $det->estado_entregado ?? $b?->estado ?? 'N/A',
                    'estado_custodia' => $asignacion->trashed()
                        ? 'Anulada'
                        : ($det->estado_custodia === AsignacionDetalle::CUSTODIA_DEVUELTO ? 'Devuelto' : 'En custodia'),
                    'destino' => null,
                    'observaciones' => null,
                ];
            }
        } else {
            $item = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
                ? ($asignacion->mobiliario ?? Mobiliario::withTrashed()->find($asignacion->id_referencia))
                : ($asignacion->dispositivo ?? Dispositivo::withTrashed()->find($asignacion->id_referencia));

            $bienes[] = [
                'etiqueta' => $item?->etiqueta ?? 'S/E',
                'nombre' => $item?->nombre ?? 'Bien institucional',
                'tipo' => ucfirst($asignacion->tipo),
                'estado_fisico' => $item?->estado ?? 'N/A',
                'estado_custodia' => $asignacion->trashed()
                    ? 'Anulada'
                    : ($asignacion->devolucion ? 'Devuelto' : 'En custodia'),
                'destino' => null,
                'observaciones' => null,
            ];
        }

        $sede = $asignacion->empleado?->ubicacion
            ?? ($asignacion->detalles->first()?->bien?->ubicacion)
            ?? ($asignacion->tipo === Asignacion::TIPO_MOBILIARIO ? $asignacion->mobiliario?->ubicacion : $asignacion->dispositivo?->ubicacion)
            ?? 'Choluteca';

        return view('verificacion.acta', [
            'encontrado' => true,
            'tipoActa' => 'asignacion',
            'tituloDocumento' => 'Acta de Entrega y Recepción de Bienes',
            'correlativo' => $correlativo,
            'fechaEmision' => $asignacion->fecha_entrega?->format('d/m/Y') ?? 'N/A',
            'sede' => $sede,
            'area' => $asignacion->es_area_comun ? $asignacion->area : ($asignacion->empleado?->gerencia ?? $asignacion->area),
            'esAreaComun' => (bool) $asignacion->es_area_comun,
            'custodioNombre' => $asignacion->es_area_comun ? 'Área Común: '.$asignacion->area : ($asignacion->empleado?->nombre_completo ?? 'N/A'),
            'custodioCodigo' => $asignacion->es_area_comun ? null : ($asignacion->empleado?->codigo ?? null),
            'custodioDniEnmascarado' => $asignacion->es_area_comun ? null : ActaVerificacionHelper::enmascararIdentidad($asignacion->empleado?->identidad),
            'responsableInstitucionalLabel' => 'Entregado por',
            'responsableInstitucional' => $asignacion->entregado_por ?? 'Administración CCISUR',
            'estadoBadge' => $estadoBadge,
            'estadoTitulo' => $estadoTitulo,
            'estadoDescripcion' => $estadoDescripcion,
            'anuladoPor' => $asignacion->trashed() ? ($asignacion->anuladoPor?->name ?? 'Administración') : null,
            'motivoAnulacion' => $asignacion->trashed() ? $asignacion->motivo_anulacion : null,
            'observacionesActa' => $asignacion->observaciones_pdf,
            'bienes' => $bienes,
            'resumenTecnico' => [],
            'actaOrigenCorrelativo' => null,
            'actaOrigenUrl' => null,
            'verificadoEn' => now()->format('d/m/Y h:i A'),
        ]);
    }

    /**
     * Página pública de verificación para Actas de Devolución (escaneando el QR).
     */
    public function devolucion(string $uuid): View|Response
    {
        $devolucion = Devolucion::withTrashed()
            ->with([
                'anuladoPor',
                'detalles.dispositivo',
                'detalles.mobiliario',
                'asignacion.empleado',
                'asignacion.mobiliario',
                'asignacion.dispositivo',
                'asignacion.detalles',
                'asignacion.cambiosHardwareVigentes',
            ])
            ->where('uuid', $uuid)
            ->first();

        if (! $devolucion) {
            return response()->view('verificacion.acta', [
                'encontrado' => false,
                'tipoActa' => 'devolucion',
            ], 404);
        }

        $asignacion = $devolucion->asignacion;
        $correlativo = 'DEV-INV-'.($devolucion->fecha_devolucion?->format('Y') ?? date('Y')).'-'.str_pad((string) $devolucion->id, 4, '0', STR_PAD_LEFT);
        $actaOrigenCorrelativo = $asignacion
            ? 'ACT-INV-'.($asignacion->fecha_entrega?->format('Y') ?? date('Y')).'-'.str_pad((string) $asignacion->id, 4, '0', STR_PAD_LEFT)
            : null;

        if ($devolucion->trashed()) {
            $estadoBadge = 'anulada';
            $estadoTitulo = 'DEVOLUCIÓN ANULADA';
            $estadoDescripcion = 'Esta acta de devolución fue anulada el '.($devolucion->deleted_at?->format('d/m/Y h:i A') ?? 'N/A').' y carece de validez.';
        } elseif ($asignacion && $asignacion->totalEnCustodia() > 0) {
            $estadoBadge = 'parcial';
            $estadoTitulo = 'DEVOLUCIÓN PARCIAL VÁLIDA';
            $estadoDescripcion = 'Acta auténtica de devolución parcial. Aún permanecen '.$asignacion->totalEnCustodia().' bien(es) en custodia del acta de origen.';
        } else {
            $estadoBadge = 'vigente';
            $estadoTitulo = 'DEVOLUCIÓN REGISTRADA (VÁLIDA)';
            $estadoDescripcion = 'Documento auténtico de finiquito y recepción de bienes emitido por INVEC.';
        }

        $bienes = [];
        if ($devolucion->detalles->isNotEmpty()) {
            foreach ($devolucion->detalles as $det) {
                $b = $det->bien;
                $destinoTexto = match ($det->destino) {
                    'baja' => 'Archivo de Bajas',
                    'taller' => 'Taller Técnico',
                    default => 'Bodega Central',
                };
                $bienes[] = [
                    'etiqueta' => $b?->etiqueta ?? 'S/E',
                    'nombre' => $b?->nombre ?? 'Bien institucional',
                    'tipo' => ucfirst($det->tipo),
                    'estado_fisico' => $det->estado_devuelto ?? 'N/A',
                    'estado_custodia' => $devolucion->trashed() ? 'Anulada' : 'Devuelto',
                    'destino' => $destinoTexto,
                    'observaciones' => $det->observaciones ?: null,
                ];
            }
        } elseif ($asignacion) {
            $item = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
                ? ($asignacion->mobiliario ?? Mobiliario::withTrashed()->find($asignacion->id_referencia))
                : ($asignacion->dispositivo ?? Dispositivo::withTrashed()->find($asignacion->id_referencia));

            $bienes[] = [
                'etiqueta' => $item?->etiqueta ?? 'S/E',
                'nombre' => $item?->nombre ?? 'Bien institucional',
                'tipo' => ucfirst($asignacion->tipo),
                'estado_fisico' => $devolucion->estado_devuelto ?? 'N/A',
                'estado_custodia' => $devolucion->trashed() ? 'Anulada' : 'Devuelto',
                'destino' => 'Bodega Central',
                'observaciones' => null,
            ];
        }

        // Mantenimientos reales durante custodia de los bienes devueltos en ESTA acta
        $mantenimientosCustodia = collect();
        if ($asignacion) {
            if ($devolucion->detalles->isNotEmpty()) {
                $dispIds = $devolucion->detalles->where('tipo', Asignacion::TIPO_DISPOSITIVO)->pluck('dispositivo_id')->filter()->unique();
                $mobIds = $devolucion->detalles->where('tipo', Asignacion::TIPO_MOBILIARIO)->pluck('mobiliario_id')->filter()->unique();
                $mDisp = $dispIds->isNotEmpty()
                    ? $asignacion->mantenimientos()->whereNull('devolucion_id')->whereIn('dispositivo_id', $dispIds)->get()
                    : collect();
                $mMob = $mobIds->isNotEmpty()
                    ? $asignacion->mantenimientosMobiliario()->whereNull('devolucion_id')->whereIn('mobiliario_id', $mobIds)->get()
                    : collect();
                $mantenimientosCustodia = $mDisp->concat($mMob);
            } elseif ($asignacion->tipo === Asignacion::TIPO_MOBILIARIO) {
                $mantenimientosCustodia = $asignacion->mantenimientosMobiliario()->whereNull('devolucion_id')->get();
            } else {
                $mantenimientosCustodia = $asignacion->mantenimientos()->whereNull('devolucion_id')->get();
            }
        }

        $resumenTecnico = ActaVerificacionHelper::resumirTrazabilidadTecnica($asignacion, $devolucion, $mantenimientosCustodia);

        $sede = $asignacion?->empleado?->ubicacion
            ?? ($devolucion->detalles->first()?->bien?->ubicacion)
            ?? 'Choluteca';

        return view('verificacion.acta', [
            'encontrado' => true,
            'tipoActa' => 'devolucion',
            'tituloDocumento' => 'Acta de Devolución y Recepción de Bienes',
            'correlativo' => $correlativo,
            'fechaEmision' => $devolucion->fecha_devolucion?->format('d/m/Y') ?? 'N/A',
            'sede' => $sede,
            'area' => $asignacion?->es_area_comun ? $asignacion->area : ($asignacion?->empleado?->gerencia ?? $asignacion?->area ?? 'N/A'),
            'esAreaComun' => (bool) ($asignacion?->es_area_comun ?? false),
            'custodioNombre' => $asignacion?->es_area_comun ? 'Área Común: '.$asignacion->area : ($asignacion?->empleado?->nombre_completo ?? 'N/A'),
            'custodioCodigo' => $asignacion?->es_area_comun ? null : ($asignacion?->empleado?->codigo ?? null),
            'custodioDniEnmascarado' => $asignacion?->es_area_comun ? null : ActaVerificacionHelper::enmascararIdentidad($asignacion?->empleado?->identidad),
            'responsableInstitucionalLabel' => 'Recibido por',
            'responsableInstitucional' => $devolucion->recibido_por ?? 'Administración CCISUR',
            'estadoBadge' => $estadoBadge,
            'estadoTitulo' => $estadoTitulo,
            'estadoDescripcion' => $estadoDescripcion,
            'anuladoPor' => $devolucion->trashed() ? ($devolucion->anuladoPor?->name ?? 'Administración') : null,
            'motivoAnulacion' => $devolucion->trashed() ? $devolucion->motivo_anulacion : null,
            'observacionesActa' => $devolucion->observaciones_pdf,
            'bienes' => $bienes,
            'resumenTecnico' => $resumenTecnico,
            'actaOrigenCorrelativo' => $actaOrigenCorrelativo,
            'actaOrigenUrl' => ($asignacion && $asignacion->uuid) ? route('verificar.asignacion', $asignacion->uuid) : null,
            'verificadoEn' => now()->format('d/m/Y h:i A'),
        ]);
    }
}
