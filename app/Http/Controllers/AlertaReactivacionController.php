<?php

namespace App\Http\Controllers;

use App\Models\AlertaReactivacionSilenciada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AlertaReactivacionController extends Controller
{
    /**
     * Marca uno o más avisos de reactivación por vencer como "no volver a mostrar" para el usuario actual.
     */
    public function silenciar(Request $request): JsonResponse
    {
        Gate::authorize('admin');

        $datos = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.tipo' => ['required', 'string', 'in:dispositivo,mobiliario'],
            'items.*.id' => ['required', 'integer', 'min:1'],
            'items.*.fecha_baja' => ['required', 'date'],
        ]);

        $userId = Auth::id();
        $ahora = now()->format('Y-m-d H:i:s');
        $filas = [];

        foreach ($datos['items'] as $item) {
            $fechaBaja = Carbon::parse($item['fecha_baja'])->format('Y-m-d H:i:s');

            $filas[] = [
                'user_id' => $userId,
                'tipo_entidad' => $item['tipo'],
                'entidad_id' => (int) $item['id'],
                'fecha_baja' => $fechaBaja,
                'created_at' => $ahora,
            ];
        }

        AlertaReactivacionSilenciada::insertOrIgnore($filas);

        return response()->json([
            'ok' => true,
            'silenciados' => count($filas),
        ]);
    }
}
