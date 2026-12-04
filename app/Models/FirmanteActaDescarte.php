<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class FirmanteActaDescarte extends Model
{
    protected $table = 'firmantes_acta_descarte';

    protected $fillable = [
        'orden',
        'nombre',
        'cargo',
        'actualizado_por_user_id',
    ];

    public const PREDETERMINADOS = [
        1 => ['nombre' => 'Lic. Sindy Mendieta', 'cargo' => 'Autorizado por / GSEA'],
        2 => ['nombre' => 'Lic. Sayda Galo', 'cargo' => 'Administración / Contabilidad'],
        3 => ['nombre' => 'Ing. José Hernandez', 'cargo' => 'Revisado por / Encargado IT'],
    ];

    public function actualizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por_user_id');
    }

    /**
     * Devuelve los 3 firmantes configurados ordenados del 1 al 3 (con fallback a predeterminados).
     *
     * @return array<int, array{orden: int, nombre: string, cargo: string}>
     */
    public static function obtenerConfiguracion(): array
    {
        $resultado = [];
        foreach (self::PREDETERMINADOS as $orden => $def) {
            $resultado[$orden] = [
                'orden' => $orden,
                'nombre' => $def['nombre'],
                'cargo' => $def['cargo'],
            ];
        }

        try {
            if (! Schema::hasTable('firmantes_acta_descarte')) {
                return $resultado;
            }

            $rows = self::query()->orderBy('orden')->get();
            foreach ($rows as $row) {
                $ord = (int) $row->orden;
                if (isset($resultado[$ord])) {
                    $resultado[$ord] = [
                        'orden' => $ord,
                        'nombre' => (string) $row->nombre,
                        'cargo' => (string) $row->cargo,
                    ];
                }
            }
        } catch (\Throwable) {
            // Fallback silencioso a predeterminados
        }

        return $resultado;
    }
}
