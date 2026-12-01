<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class AsignacionDetalle extends Model
{
    use SoftDeletes;

    public const CUSTODIA_EN_CUSTODIA = 'en_custodia';
    public const CUSTODIA_DEVUELTO = 'devuelto';

    protected $table = 'asignacion_detalles';

    protected $fillable = [
        'asignacion_id',
        'tipo',
        'dispositivo_id',
        'mobiliario_id',
        'estado_entregado',
        'estado_custodia',
    ];

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(Asignacion::class, 'asignacion_id')->withTrashed();
    }

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class, 'dispositivo_id')->withTrashed();
    }

    public function mobiliario(): BelongsTo
    {
        return $this->belongsTo(Mobiliario::class, 'mobiliario_id')->withTrashed();
    }

    public function devolucionDetalle(): HasOne
    {
        return $this->hasOne(DevolucionDetalle::class, 'asignacion_detalle_id');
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

    public function scopeEnCustodia(Builder $query): Builder
    {
        return $query->where('estado_custodia', self::CUSTODIA_EN_CUSTODIA);
    }

    public function scopeDevueltos(Builder $query): Builder
    {
        return $query->where('estado_custodia', self::CUSTODIA_DEVUELTO);
    }
}
