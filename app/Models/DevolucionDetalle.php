<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DevolucionDetalle extends Model
{
    use SoftDeletes;

    public const DESTINO_BODEGA = 'bodega';
    public const DESTINO_TALLER = 'taller';
    public const DESTINO_BAJA = 'baja';

    protected $table = 'devolucion_detalles';

    protected $fillable = [
        'devolucion_id',
        'asignacion_detalle_id',
        'tipo',
        'dispositivo_id',
        'mobiliario_id',
        'estado_devuelto',
        'estado_anterior',
        'destino',
        'observaciones',
    ];

    public function devolucion(): BelongsTo
    {
        return $this->belongsTo(Devolucion::class, 'devolucion_id')->withTrashed();
    }

    public function asignacionDetalle(): BelongsTo
    {
        return $this->belongsTo(AsignacionDetalle::class, 'asignacion_detalle_id')->withTrashed();
    }

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class, 'dispositivo_id')->withTrashed();
    }

    public function mobiliario(): BelongsTo
    {
        return $this->belongsTo(Mobiliario::class, 'mobiliario_id')->withTrashed();
    }

    /**
     * Obtiene el bien polimórfico asociado (dispositivo o mobiliario).
     */
    public function getBienAttribute(): Dispositivo|Mobiliario|null
    {
        return $this->tipo === Asignacion::TIPO_MOBILIARIO
            ? $this->mobiliario
            : $this->dispositivo;
    }
}
