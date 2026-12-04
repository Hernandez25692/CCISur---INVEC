<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActaDescarteDetalle extends Model
{
    protected $table = 'acta_descarte_detalles';

    protected $fillable = [
        'acta_descarte_id',
        'dispositivo_id',
        'mobiliario_id',
        'observacion',
    ];

    public function actaDescarte(): BelongsTo
    {
        return $this->belongsTo(ActaDescarte::class, 'acta_descarte_id');
    }

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class, 'dispositivo_id')->withTrashed();
    }

    public function mobiliario(): BelongsTo
    {
        return $this->belongsTo(Mobiliario::class, 'mobiliario_id')->withTrashed();
    }
}
