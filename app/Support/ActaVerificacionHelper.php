<?php

namespace App\Support;

use App\Models\Asignacion;
use App\Models\Devolucion;
use Illuminate\Support\Collection;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ActaVerificacionHelper
{
    /**
     * Genera un código QR en formato data URI SVG base64 compatible con DomPDF (sin requerir Imagick/GD).
     */
    public static function generarQrDataUri(string $url, int $size = 88): ?string
    {
        try {
            $svg = QrCode::format('svg')
                ->size($size)
                ->margin(0)
                ->errorCorrection('M')
                ->generate($url);

            return 'data:image/svg+xml;base64,'.base64_encode((string) $svg);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Enmascara parcialmente un número de identidad para mostrarlo en vistas públicas de verificación.
     * Ej: 0601-1992-11409 -> 0601-****-11409
     */
    public static function enmascararIdentidad(?string $identidad): string
    {
        $limpia = preg_replace('/\D+/', '', (string) $identidad);
        if (strlen($limpia) === 13) {
            return substr($limpia, 0, 4).'-****-'.substr($limpia, 8, 5);
        }

        if (strlen($limpia) >= 6) {
            return substr($limpia, 0, 2).str_repeat('*', max(2, strlen($limpia) - 5)).substr($limpia, -3);
        }

        return 'N/A';
    }

    /**
     * Construye un resumen compacto y contado de la trazabilidad técnica real en custodia
     * para los bienes devueltos en esta acta:
     * - Mantenimientos en custodia (excluye cancelados y los de otras actas), agrupados y contados por tipo.
     * - Cambios/upgrades reales de hardware (excluye correcciones por error de dedo desde el modal de editar).
     *
     * @return array<int, array{etiqueta: string, nombre: string, mantenimientos_total: int, mantenimientos_resumen: string|null, cambios_hardware: array<int, string>}>
     */
    public static function resumirTrazabilidadTecnica(
        ?Asignacion $asignacion,
        ?Devolucion $devolucion,
        Collection $mantenimientosCustodia
    ): array {
        if (! $asignacion) {
            return [];
        }

        // Bienes devueltos en ESTA acta
        $detallesDev = $devolucion?->detalles ?? collect();
        $bienes = collect();

        if ($detallesDev->isNotEmpty()) {
            foreach ($detallesDev as $det) {
                $bien = $det->bien;
                if ($bien) {
                    $bienes->push([
                        'tipo' => $det->tipo,
                        'id' => $det->tipo === Asignacion::TIPO_DISPOSITIVO ? (int) $det->dispositivo_id : (int) $det->mobiliario_id,
                        'etiqueta' => $bien->etiqueta ?? 'S/E',
                        'nombre' => $bien->nombre ?? 'Bien institucional',
                    ]);
                }
            }
        } else {
            $bienUnico = $asignacion->tipo === Asignacion::TIPO_MOBILIARIO
                ? $asignacion->mobiliario
                : $asignacion->dispositivo;
            if ($bienUnico) {
                $bienes->push([
                    'tipo' => $asignacion->tipo,
                    'id' => (int) $bienUnico->id,
                    'etiqueta' => $bienUnico->etiqueta ?? 'S/E',
                    'nombre' => $bienUnico->nombre ?? 'Bien institucional',
                ]);
            }
        }

        // Cambios de hardware REALES (excluyendo correcciones tipográficas/de captura)
        $cambiosReales = ($asignacion->cambiosHardwareVigentes ?? collect())
            ->filter(fn ($c) => method_exists($c, 'esCambioHardware') ? $c->esCambioHardware() : true)
            ->values();

        // Mantenimientos REALIZADOS durante custodia de ESTA asignación (excluye cancelados y otras actas)
        $mantsValidos = $mantenimientosCustodia
            ->filter(function ($m) use ($asignacion): bool {
                if (($m->estado ?? '') === 'cancelado' || ! empty($m->devolucion_id)) {
                    return false;
                }

                if (isset($m->asignacion_id) && $asignacion->id && (int) $m->asignacion_id !== (int) $asignacion->id) {
                    return false;
                }

                return true;
            })
            ->values();

        $resumenes = [];

        foreach ($bienes as $b) {
            $mantsBien = $mantsValidos->filter(function ($m) use ($b): bool {
                if ($b['tipo'] === Asignacion::TIPO_DISPOSITIVO) {
                    return (int) ($m->dispositivo_id ?? 0) === $b['id'];
                }

                return (int) ($m->mobiliario_id ?? 0) === $b['id'];
            });

            $cambiosBien = $b['tipo'] === Asignacion::TIPO_DISPOSITIVO
                ? $cambiosReales->filter(fn ($c) => (int) ($c->dispositivo_id ?? 0) === $b['id'])
                : collect();

            if ($mantsBien->isEmpty() && $cambiosBien->isEmpty()) {
                continue;
            }

            // Contar mantenimientos por tipo (ej: "2 Preventivo / Limpieza, 1 Correctivo")
            $mantsResumen = null;
            if ($mantsBien->isNotEmpty()) {
                $porTipo = $mantsBien
                    ->groupBy(fn ($m) => trim((string) ($m->tipo ?: 'Mantenimiento')))
                    ->map(fn ($grupo, $tipoNombre) => $grupo->count().' '.$tipoNombre)
                    ->values()
                    ->implode(', ');

                $totalM = $mantsBien->count();
                $mantsResumen = "{$totalM} ".($totalM === 1 ? 'mantenimiento' : 'mantenimientos')." ({$porTipo})";
            }

            // Formatear cambios de hardware reales
            $cambiosTexto = [];
            foreach ($cambiosBien as $cambio) {
                $partes = collect($cambio->cambios ?? [])
                    ->map(fn ($c) => ($c['etiqueta'] ?? $c['campo'] ?? 'Componente').': '.($c['antes'] ?? 'N/A').' a '.($c['despues'] ?? 'N/A'))
                    ->implode(', ');

                if ($partes !== '') {
                    $fecha = $cambio->created_at?->format('d/m/Y');
                    $cambiosTexto[] = $fecha ? "{$partes} ({$fecha})" : $partes;
                }
            }

            $resumenes[] = [
                'etiqueta' => $b['etiqueta'],
                'nombre' => $b['nombre'],
                'mantenimientos_total' => $mantsBien->count(),
                'mantenimientos_resumen' => $mantsResumen,
                'cambios_hardware' => $cambiosTexto,
            ];
        }

        return $resumenes;
    }
}
