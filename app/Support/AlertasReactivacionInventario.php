<?php

namespace App\Support;

use App\Models\AlertaReactivacionSilenciada;
use App\Models\Dispositivo;
use App\Models\Mobiliario;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class AlertasReactivacionInventario
{
    /**
     * Obtiene los bienes dados de baja (dispositivos y mobiliario) cuyo plazo de reactivación
     * para el rol del usuario está a 1 día hábil o menos de vencer y no han sido silenciados.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function obtenerParaUsuario(?User $user, ?string $returnTo = null): array
    {
        if (! $user || ! $user->estaActivo() || ! $user->esAdministrador()) {
            return [];
        }

        try {
            // 10 días hábiles equivalen como máximo a ~14-16 días calendario; 21 días es un margen seguro y liviano
            $desde = now()->subDays(21);

            $dispositivos = Dispositivo::onlyTrashed()
                ->where('deleted_at', '>=', $desde)
                ->whereDoesntHave('actaDescarteDetalles', fn ($q) => $q->whereHas('actaDescarte', fn ($aq) => $aq->where('estado', \App\Models\ActaDescarte::ESTADO_ACTIVA)))
                ->get(['id', 'etiqueta', 'nombre', 'deleted_at'])
                ->filter(fn (Dispositivo $d): bool => $d->plazoReactivacionPorVencer($user));

            $mobiliarios = Mobiliario::onlyTrashed()
                ->where('deleted_at', '>=', $desde)
                ->whereDoesntHave('actaDescarteDetalles', fn ($q) => $q->whereHas('actaDescarte', fn ($aq) => $aq->where('estado', \App\Models\ActaDescarte::ESTADO_ACTIVA)))
                ->get(['id', 'etiqueta', 'nombre', 'deleted_at'])
                ->filter(fn (Mobiliario $m): bool => $m->plazoReactivacionPorVencer($user));

            if ($dispositivos->isEmpty() && $mobiliarios->isEmpty()) {
                return [];
            }

            $silenciadas = AlertaReactivacionSilenciada::query()
                ->where('user_id', $user->id)
                ->where('fecha_baja', '>=', $desde)
                ->get(['tipo_entidad', 'entidad_id', 'fecha_baja'])
                ->mapWithKeys(function (AlertaReactivacionSilenciada $row): array {
                    $clave = "{$row->tipo_entidad}:{$row->entidad_id}:{$row->fecha_baja?->format('Y-m-d H:i:s')}";

                    return [$clave => true];
                });

            $items = [];

            $agregar = function ($bien, string $tipo) use (&$items, $silenciadas, $user, $returnTo): void {
                $fechaBaja = $bien->deleted_at?->format('Y-m-d H:i:s');
                if (! $fechaBaja) {
                    return;
                }

                $key = "{$tipo}:{$bien->id}:{$fechaBaja}";
                if (isset($silenciadas[$key])) {
                    return;
                }

                $limite = $bien->fechaLimiteReactivacion($user);
                if (! $limite) {
                    return;
                }

                $params = ['nombre' => $bien->etiqueta];
                if ($returnTo !== null && $returnTo !== '') {
                    $params['return_to'] = $returnTo;
                }

                $rutaBajas = $tipo === AlertaReactivacionSilenciada::TIPO_DISPOSITIVO
                    ? route('dispositivos.bajas', $params)
                    : route('mobiliario.bajas', $params);

                $items[] = [
                    'key' => $key,
                    'tipo' => $tipo,
                    'tipo_label' => $tipo === AlertaReactivacionSilenciada::TIPO_DISPOSITIVO ? 'dispositivo' : 'mobiliario',
                    'id' => (int) $bien->id,
                    'etiqueta' => (string) $bien->etiqueta,
                    'nombre' => (string) $bien->nombre,
                    'fecha_baja' => $fechaBaja,
                    'limite_texto' => $limite->format('d/m/Y h:i A'),
                    'limite_timestamp' => $limite->getTimestamp(),
                    'tiempo_texto' => $bien->etiquetaTiempoRestanteReactivacion($user) ?? 'Queda 1 día hábil',
                    'es_hoy' => $limite->isSameDay(now()),
                    'url_bajas' => $rutaBajas,
                ];
            };

            foreach ($dispositivos as $d) {
                $agregar($d, AlertaReactivacionSilenciada::TIPO_DISPOSITIVO);
            }

            foreach ($mobiliarios as $m) {
                $agregar($m, AlertaReactivacionSilenciada::TIPO_MOBILIARIO);
            }

            usort($items, fn (array $a, array $b): int => $a['limite_timestamp'] <=> $b['limite_timestamp']);

            return $items;
        } catch (\Throwable $e) {
            if (app()->bound('log')) {
                Log::warning('No se pudieron cargar las alertas de reactivación de inventario.', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }

            return [];
        }
    }
}
