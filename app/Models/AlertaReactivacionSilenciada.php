<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertaReactivacionSilenciada extends Model
{
    public const TIPO_DISPOSITIVO = 'dispositivo';

    public const TIPO_MOBILIARIO = 'mobiliario';

    protected $table = 'alertas_reactivacion_silenciadas';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'tipo_entidad',
        'entidad_id',
        'fecha_baja',
        'created_at',
    ];

    protected $casts = [
        'fecha_baja' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
