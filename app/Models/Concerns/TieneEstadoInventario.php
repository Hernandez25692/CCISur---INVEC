<?php

namespace App\Models\Concerns;

use App\Models\Asignacion;
use App\Models\AsignacionDetalle;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait TieneEstadoInventario
{
    public const DISPONIBILIDAD_ASIGNADO = 'Asignado';

    public const DISPONIBILIDAD_SIN_ASIGNAR = 'Sin Asignar';

    public const DISPONIBILIDAD_NO_APLICA = 'No Aplica para asignación';

    public const DISPONIBILIDADES = [
        self::DISPONIBILIDAD_ASIGNADO,
        self::DISPONIBILIDAD_SIN_ASIGNAR,
        self::DISPONIBILIDAD_NO_APLICA,
    ];

    public const ESTADO_NUEVO = 'Nuevo / En perfectas condiciones';

    public const ESTADO_USADO = 'Usado / Segunda mano';

    public const ESTADO_EN_REPARACION = 'En reparación / En revisión';

    public const ESTADO_DEFECTUOSO = 'Dañado / Defectuoso';

    public const ESTADOS = [
        'Nuevo / En perfectas condiciones',
        'Usado / Segunda mano',
        'En reparación / En revisión',
        'Dañado / Defectuoso',
    ];

    public const ESTADOS_MANUALES = [
        'Nuevo / En perfectas condiciones',
        'Usado / Segunda mano',
        'Dañado / Defectuoso',
    ];

    public const ESTADOS_NO_ASIGNABLES = [
        'Dañado / Defectuoso',
        'En reparación / En revisión',
    ];

    public const ESTADOS_ELIMINABLES = [
        'Dañado / Defectuoso',
    ];

    public const ESTADOS_CORTOS = [
        'Nuevo / En perfectas condiciones' => 'Nuevo',
        'Usado / Segunda mano' => 'Usado',
        'En reparación / En revisión' => 'En mantenimiento',
        'Dañado / Defectuoso' => 'Dañado',
    ];

    public const DISPONIBILIDADES_CORTAS = [
        self::DISPONIBILIDAD_SIN_ASIGNAR => 'Disponible',
        self::DISPONIBILIDAD_ASIGNADO => 'Asignado',
        self::DISPONIBILIDAD_NO_APLICA => 'No asignable',
    ];

    public const ESTADOS_CLASES = [
        'Nuevo / En perfectas condiciones' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'Usado / Segunda mano' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
        'En reparación / En revisión' => 'bg-purple-50 text-purple-700 ring-purple-600/20',
        'Dañado / Defectuoso' => 'bg-red-50 text-red-700 ring-red-600/20',
    ];

    public const DISPONIBILIDADES_CLASES = [
        self::DISPONIBILIDAD_SIN_ASIGNAR => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        self::DISPONIBILIDAD_ASIGNADO => 'bg-brand-navy-50 text-brand-navy ring-brand-navy/20',
        self::DISPONIBILIDAD_NO_APLICA => 'bg-gray-100 text-gray-600 ring-gray-500/20',
    ];

    public static function esEstadoAsignable(string $estado): bool
    {
        return ! in_array($estado, self::ESTADOS_NO_ASIGNABLES, true);
    }

    public static function calcularDisponibilidad(
        string $estado,
        bool $esAreaComun = false,
        bool $tieneAsignacionActiva = false
    ): string {
        if ($tieneAsignacionActiva) {
            return self::DISPONIBILIDAD_ASIGNADO;
        }

        if (! self::esEstadoAsignable($estado) || $esAreaComun) {
            return self::DISPONIBILIDAD_NO_APLICA;
        }

        return self::DISPONIBILIDAD_SIN_ASIGNAR;
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'id_referencia')
            ->where('tipo', static::TIPO_ASIGNACION);
    }

    public function asignacionesActivas(): HasMany
    {
        return $this->asignaciones()->whereDoesntHave('devolucion');
    }

    public function asignacionDetalles(): HasMany
    {
        $foreignKey = static::TIPO_ASIGNACION === Asignacion::TIPO_MOBILIARIO ? 'mobiliario_id' : 'dispositivo_id';

        return $this->hasMany(AsignacionDetalle::class, $foreignKey)
            ->where('tipo', static::TIPO_ASIGNACION);
    }

    public function asignacionDetallesActivos(): HasMany
    {
        return $this->asignacionDetalles()
            ->where('estado_custodia', AsignacionDetalle::CUSTODIA_EN_CUSTODIA)
            ->whereHas('asignacion', fn (Builder $q) => $q->whereNull('deleted_at'));
    }

    public function asignacionActivaActual(array $with = []): ?Asignacion
    {
        $directa = $this->asignacionesActivas()
            ->when(! empty($with), fn (Builder $q) => $q->with($with))
            ->latest('id')
            ->first();

        if ($directa) {
            return $directa;
        }

        $detalle = $this->asignacionDetallesActivos()
            ->with(! empty($with) ? ['asignacion' => fn ($q) => $q->with($with)] : ['asignacion'])
            ->latest('id')
            ->first();

        return $detalle?->asignacion;
    }

    public function dadoDeBajaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'baja_por_user_id');
    }

    public function reactivadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reactivado_por_user_id');
    }

    public function estaAsignado(): bool
    {
        $tieneDirecta = array_key_exists('asignaciones_activas_count', $this->attributes)
            ? (int) $this->attributes['asignaciones_activas_count'] > 0
            : $this->asignacionesActivas()->exists();

        if ($tieneDirecta) {
            return true;
        }

        if (array_key_exists('asignacion_detalles_activos_count', $this->attributes)) {
            return (int) $this->attributes['asignacion_detalles_activos_count'] > 0;
        }

        if (! $this->exists) {
            return false;
        }

        return $this->asignacionDetallesActivos()->exists();
    }

    public function tieneHistorialAsignaciones(): bool
    {
        $tieneDirecta = array_key_exists('asignaciones_count', $this->attributes)
            ? (int) $this->attributes['asignaciones_count'] > 0
            : $this->asignaciones()->exists();

        if ($tieneDirecta) {
            return true;
        }

        if (array_key_exists('asignacion_detalles_count', $this->attributes)) {
            return (int) $this->attributes['asignacion_detalles_count'] > 0;
        }

        if (! $this->exists) {
            return false;
        }

        return $this->asignacionDetalles()
            ->whereHas('asignacion')
            ->exists();
    }

    public function esEstadoDescartable(): bool
    {
        return in_array((string) $this->estado, self::ESTADOS_ELIMINABLES, true);
    }

    public function getPuedeDarseDeBajaAttribute(): bool
    {
        $enMantenimiento = method_exists($this, 'estaEnMantenimiento') && $this->estaEnMantenimiento();

        return ! $this->estaAsignado() && ! $enMantenimiento && $this->esEstadoDescartable();
    }

    public function getMotivoNoBajaAttribute(): ?string
    {
        $etiquetaBien = static::ETIQUETA_BIEN;

        if ($this->estaAsignado()) {
            return "Este {$etiquetaBien} tiene una asignación activa actualmente. Debe registrar primero su devolución antes de darlo de baja.";
        }

        if (method_exists($this, 'estaEnMantenimiento') && $this->estaEnMantenimiento()) {
            return "Este {$etiquetaBien} se encuentra actualmente en taller / mantenimiento. Debe finalizar o cancelar el mantenimiento antes de darlo de baja.";
        }

        if (! $this->esEstadoDescartable()) {
            return "No se puede dar de baja un {$etiquetaBien} en estado «{$this->estado}». Solo se pueden dar de baja bienes en estado «Dañado / Defectuoso».";
        }

        return null;
    }

    public function getDisponibilidadRealAttribute(): string
    {
        if ($this->estaAsignado()) {
            return self::DISPONIBILIDAD_ASIGNADO;
        }

        if (
            $this->disponibilidad === self::DISPONIBILIDAD_NO_APLICA
            || ! self::esEstadoAsignable((string) $this->estado)
        ) {
            return self::DISPONIBILIDAD_NO_APLICA;
        }

        return self::DISPONIBILIDAD_SIN_ASIGNAR;
    }

    public function esEquipoAreaComun(): bool
    {
        return $this->disponibilidad === self::DISPONIBILIDAD_NO_APLICA
            && self::esEstadoAsignable((string) $this->estado);
    }

    public function getEstadoCortoAttribute(): string
    {
        return self::ESTADOS_CORTOS[$this->estado] ?? (string) $this->estado;
    }

    public function getDisponibilidadCortaAttribute(): string
    {
        if ($this->estaAsignado()) {
            return self::DISPONIBILIDADES_CORTAS[self::DISPONIBILIDAD_ASIGNADO];
        }

        if ($this->esEquipoAreaComun()) {
            return 'Área Común';
        }

        return self::DISPONIBILIDADES_CORTAS[$this->disponibilidad_real] ?? $this->disponibilidad_real;
    }

    public function getPuedeAsignarseAttribute(): bool
    {
        $enMantenimiento = method_exists($this, 'estaEnMantenimiento') && $this->estaEnMantenimiento();

        return ! $this->estaAsignado() && ! $enMantenimiento && self::esEstadoAsignable((string) $this->estado);
    }

    public function puedeAsignarseA(string $destino): bool
    {
        if (! $this->puede_asignarse) {
            return false;
        }

        if ($destino === 'empleado' && $this->esEquipoAreaComun()) {
            return false;
        }

        return true;
    }

    public function getClaseEstadoAttribute(): string
    {
        return self::ESTADOS_CLASES[$this->estado] ?? 'bg-gray-100 text-gray-700 ring-gray-600/20';
    }

    public function getClaseDisponibilidadAttribute(): string
    {
        if ($this->estaAsignado()) {
            return self::DISPONIBILIDADES_CLASES[self::DISPONIBILIDAD_ASIGNADO];
        }

        if ($this->esEquipoAreaComun()) {
            return 'bg-amber-50 text-amber-800 ring-amber-600/20';
        }

        return self::DISPONIBILIDADES_CLASES[$this->disponibilidad_real] ?? 'bg-gray-100 text-gray-600 ring-gray-500/20';
    }

    public function scopeAsignables(Builder $query): Builder
    {
        return $query->whereNotIn('estado', self::ESTADOS_NO_ASIGNABLES);
    }

    public function scopeAsignados(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('disponibilidad', self::DISPONIBILIDAD_ASIGNADO)
                ->orWhereHas('asignacionesActivas')
                ->orWhereHas('asignacionDetallesActivos');
        });
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->asignables()
            ->where('disponibilidad', '!=', self::DISPONIBILIDAD_ASIGNADO)
            ->whereDoesntHave('asignacionesActivas')
            ->whereDoesntHave('asignacionDetallesActivos');
    }

    public function scopeNoAsignables(Builder $query): Builder
    {
        return $query->where('disponibilidad', '!=', self::DISPONIBILIDAD_ASIGNADO)
            ->whereDoesntHave('asignacionesActivas')
            ->whereDoesntHave('asignacionDetallesActivos')
            ->where(function (Builder $q): void {
                $q->whereIn('estado', self::ESTADOS_NO_ASIGNABLES);
            });
    }
}
