<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Empleado extends Model
{
    use SoftDeletes;

    public const GERENCIAS = [
        'Dirección Ejecutiva',
        'Gerencia Administrativa y Financiera',
        'Gerencia de Operaciones Registrales',
        'Gerencia de Servicios Empresariales y Afiliaciones',
    ];

    public const GERENCIAS_CORTAS = [
        'Dirección Ejecutiva' => 'Dirección Ejecutiva',
        'Gerencia Administrativa y Financiera' => 'Administrativa y Financiera',
        'Gerencia de Operaciones Registrales' => 'Operaciones Registrales',
        'Gerencia de Servicios Empresariales y Afiliaciones' => 'Servicios Empresariales',
    ];

    public const UBICACIONES = [
        'Choluteca',
        'Valle',
    ];

    protected $fillable = [
        'codigo',
        'identidad',
        'nombre_completo',
        'gerencia',
        'ubicacion',
        'baja_por_user_id',
        'reactivado_por_user_id',
    ];

    public static function gerenciasDisponibles(): array
    {
        $desdeCatalogo = CatalogoSistema::activosPorGrupo(CatalogoSistema::GRUPO_GERENCIA);

        if ($desdeCatalogo !== null && ! empty($desdeCatalogo)) {
            return $desdeCatalogo;
        }

        return self::GERENCIAS;
    }

    public static function normalizarIdentidad(?string $identidad): string
    {
        return (string) preg_replace('/[\s\-]+/', '', trim((string) $identidad));
    }

    /**
     * Mutator para garantizar que la identidad siempre se persista normalizada a dígitos limpios.
     */
    protected function identidad(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => self::normalizarIdentidad($value),
        );
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class);
    }

    public function dadoDeBajaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'baja_por_user_id');
    }

    public function reactivadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reactivado_por_user_id');
    }

    public function asignacionesActivas(): HasMany
    {
        return $this->asignaciones()->where(function (Builder $q): void {
            $q->where(function (Builder $unitaria): void {
                $unitaria->where('tipo', '!=', Asignacion::TIPO_MULTIPLE)
                    ->whereDoesntHave('devolucion');
            })->orWhere(function (Builder $multiple): void {
                $multiple->where('tipo', Asignacion::TIPO_MULTIPLE)
                    ->whereHas('detalles', fn (Builder $d) => $d->where('estado_custodia', AsignacionDetalle::CUSTODIA_EN_CUSTODIA));
            });
        });
    }

    public function tieneAsignacionesActivas(): bool
    {
        if (array_key_exists('asignaciones_activas_count', $this->attributes)) {
            return (int) $this->attributes['asignaciones_activas_count'] > 0;
        }

        return $this->asignacionesActivas()->exists();
    }

    /**
     * Cantidad real de bienes (dispositivos + mobiliario) en custodia activa del colaborador.
     * Suma los subdetalles en custodia de actas múltiples más las actas unitarias activas.
     */
    public function getTotalBienesActivosAttribute(): int
    {
        $activas = $this->relationLoaded('asignacionesActivas')
            ? $this->asignacionesActivas
            : $this->asignacionesActivas()->with('detalles')->get();

        $total = 0;
        foreach ($activas as $asig) {
            if ($asig->esMultiple()) {
                $detalles = $asig->relationLoaded('detalles')
                    ? $asig->detalles
                    : $asig->detalles()->get();
                $total += $detalles->where('estado_custodia', AsignacionDetalle::CUSTODIA_EN_CUSTODIA)->count();
            } else {
                $total += 1;
            }
        }

        return $total;
    }

    /**
     * Cantidad real de bienes que el colaborador ya devolvió formalmente.
     */
    public function getTotalBienesDevueltosAttribute(): int
    {
        $todas = $this->relationLoaded('asignaciones')
            ? $this->asignaciones
            : $this->asignaciones()->with(['detalles', 'devolucion'])->get();

        $total = 0;
        foreach ($todas as $asig) {
            if ($asig->esMultiple()) {
                $detalles = $asig->relationLoaded('detalles')
                    ? $asig->detalles
                    : $asig->detalles()->get();
                $total += $detalles->where('estado_custodia', AsignacionDetalle::CUSTODIA_DEVUELTO)->count();
            } else {
                $tieneDevolucion = $asig->relationLoaded('devolucion')
                    ? $asig->devolucion !== null
                    : $asig->devolucion()->exists();
                if ($tieneDevolucion) {
                    $total += 1;
                }
            }
        }

        return $total;
    }

    public function tieneHistorialAsignaciones(): bool
    {
        if (array_key_exists('asignaciones_count', $this->attributes)) {
            return (int) $this->attributes['asignaciones_count'] > 0;
        }

        return $this->asignaciones()->exists();
    }

    public function getPuedeDarseDeBajaAttribute(): bool
    {
        return ! $this->tieneAsignacionesActivas();
    }

    public function getMotivoNoBajaAttribute(): ?string
    {
        if ($this->tieneAsignacionesActivas()) {
            return 'No se puede dar de baja a este colaborador porque aún tiene bienes en su poder. Debe registrar primero la devolución de todos sus equipos y mobiliario.';
        }

        return null;
    }

    public function getIdentidadFormateadaAttribute(): string
    {
        $limpia = self::normalizarIdentidad($this->identidad);

        if (preg_match('/^\d{13}$/', $limpia) === 1) {
            return substr($limpia, 0, 4).'-'.substr($limpia, 4, 4).'-'.substr($limpia, 8, 5);
        }

        return (string) $this->identidad;
    }

    public function getGerenciaCortaAttribute(): string
    {
        return self::GERENCIAS_CORTAS[$this->gerencia] ?? (string) $this->gerencia;
    }
}
