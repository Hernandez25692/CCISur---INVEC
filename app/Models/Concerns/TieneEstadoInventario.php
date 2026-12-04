<?php

namespace App\Models\Concerns;

use App\Models\Asignacion;
use App\Models\AsignacionDetalle;
use App\Models\DocumentoGarantia;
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

    public const DIAS_HABILES_REACTIVACION_ADMIN = 3;

    public const DIAS_HABILES_REACTIVACION_SUPERADMIN = 10;

    public const DIAS_HABILES_AVISO_POR_VENCER = 1;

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

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_user_id');
    }

    public function documentoGarantia(): BelongsTo
    {
        return $this->belongsTo(DocumentoGarantia::class, 'documento_garantia_id');
    }

    public function garantiaRegistradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'garantia_registrada_por_user_id');
    }

    public function garantiaActualizadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'garantia_actualizada_por_user_id');
    }

    public function actaDescarteDetalles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        $fk = $this instanceof \App\Models\Mobiliario ? 'mobiliario_id' : 'dispositivo_id';

        return $this->hasMany(\App\Models\ActaDescarteDetalle::class, $fk);
    }

    public function actaDescarteActiva(): ?\App\Models\ActaDescarte
    {
        if (! $this->exists) {
            return null;
        }

        if ($this->relationLoaded('actaDescarteDetalles')) {
            foreach ($this->actaDescarteDetalles as $det) {
                $acta = $det->relationLoaded('actaDescarte') ? $det->actaDescarte : $det->actaDescarte()->first();
                if ($acta && $acta->estaActiva()) {
                    return $acta;
                }
            }

            return null;
        }

        $detalle = $this->actaDescarteDetalles()
            ->whereHas('actaDescarte', fn (Builder $q) => $q->where('estado', \App\Models\ActaDescarte::ESTADO_ACTIVA))
            ->with('actaDescarte')
            ->latest('id')
            ->first();

        return $detalle?->actaDescarte;
    }

    public function tieneActaDescarteActiva(): bool
    {
        return $this->actaDescarteActiva() !== null;
    }

    public function tieneGarantia(): bool
    {
        return $this->documento_garantia_id !== null;
    }

    public function getGarantiaFechaVencimientoEfectivaAttribute(): ?\Illuminate\Support\Carbon
    {
        if (! $this->documento_garantia_id) {
            return null;
        }

        if ($this->garantia_fecha_vencimiento !== null) {
            return $this->garantia_fecha_vencimiento->copy();
        }

        $doc = $this->relationLoaded('documentoGarantia')
            ? $this->documentoGarantia
            : $this->documentoGarantia()->first();

        return $doc?->fecha_vencimiento?->copy();
    }

    public function getDiasRestantesGarantiaAttribute(): ?int
    {
        $fecha = $this->garantia_fecha_vencimiento_efectiva;
        if (! $fecha) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($fecha->copy()->startOfDay(), false);
    }

    public function getEstadoGarantiaAttribute(): ?string
    {
        $dias = $this->dias_restantes_garantia;
        if ($dias === null) {
            return null;
        }

        if ($dias < 0) {
            return 'vencida';
        }

        if ($dias <= DocumentoGarantia::DIAS_POR_VENCER) {
            return 'por_vencer';
        }

        return 'vigente';
    }

    public function getEtiquetaEstadoGarantiaAttribute(): ?string
    {
        $dias = $this->dias_restantes_garantia;
        if ($dias === null) {
            return null;
        }

        if ($dias < 0) {
            return 'Vencida';
        }

        if ($dias === 0) {
            return 'Vence hoy';
        }

        if ($dias <= DocumentoGarantia::DIAS_POR_VENCER) {
            return "Por vencer ({$dias} ".($dias === 1 ? 'día' : 'días').')';
        }

        return 'Vigente';
    }

    public function tieneGarantiaVigente(): bool
    {
        $dias = $this->dias_restantes_garantia;

        return $dias !== null && $dias >= 0;
    }

    /**
     * Filtra bienes por estado de garantía ('vigente', 'por_vencer', 'vencida', 'sin_garantia').
     */
    public function scopeConFiltroGarantia(Builder $query, string $filtro): Builder
    {
        $hoy = now()->toDateString();
        $limitePorVencer = now()->addDays(DocumentoGarantia::DIAS_POR_VENCER)->toDateString();

        return match ($filtro) {
            'sin_garantia' => $query->whereNull('documento_garantia_id'),
            'vigente' => $query->whereNotNull('documento_garantia_id')
                ->where(function (Builder $q) use ($limitePorVencer): void {
                    $q->whereDate('garantia_fecha_vencimiento', '>', $limitePorVencer)
                        ->orWhere(function (Builder $sub) use ($limitePorVencer): void {
                            $sub->whereNull('garantia_fecha_vencimiento')
                                ->whereHas('documentoGarantia', fn (Builder $dq) => $dq->whereDate('fecha_vencimiento', '>', $limitePorVencer));
                        });
                }),
            'por_vencer' => $query->whereNotNull('documento_garantia_id')
                ->where(function (Builder $q) use ($hoy, $limitePorVencer): void {
                    $q->where(function (Builder $sub) use ($hoy, $limitePorVencer): void {
                        $sub->whereDate('garantia_fecha_vencimiento', '>=', $hoy)
                            ->whereDate('garantia_fecha_vencimiento', '<=', $limitePorVencer);
                    })->orWhere(function (Builder $sub) use ($hoy, $limitePorVencer): void {
                        $sub->whereNull('garantia_fecha_vencimiento')
                            ->whereHas('documentoGarantia', fn (Builder $dq) => $dq->whereDate('fecha_vencimiento', '>=', $hoy)->whereDate('fecha_vencimiento', '<=', $limitePorVencer));
                    });
                }),
            'vencida' => $query->whereNotNull('documento_garantia_id')
                ->where(function (Builder $q) use ($hoy): void {
                    $q->whereDate('garantia_fecha_vencimiento', '<', $hoy)
                        ->orWhere(function (Builder $sub) use ($hoy): void {
                            $sub->whereNull('garantia_fecha_vencimiento')
                                ->whereHas('documentoGarantia', fn (Builder $dq) => $dq->whereDate('fecha_vencimiento', '<', $hoy));
                        });
                }),
            default => $query,
        };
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

    /**
     * Cantidad de días hábiles permitidos para reactivar el bien según el rol del usuario.
     */
    public function diasHabilesReactivacionPara(?User $user = null): int
    {
        $user = $user ?? auth()->user();

        return $user?->esSuperAdmin()
            ? self::DIAS_HABILES_REACTIVACION_SUPERADMIN
            : self::DIAS_HABILES_REACTIVACION_ADMIN;
    }

    /**
     * Fecha y hora límite en que el usuario indicado puede reactivar este bien dado de baja.
     */
    public function fechaLimiteReactivacion(?User $user = null): ?\Illuminate\Support\Carbon
    {
        if (! $this->trashed() || ! $this->deleted_at) {
            return null;
        }

        return $this->deleted_at->copy()->addWeekdays($this->diasHabilesReactivacionPara($user));
    }

    /**
     * Indica si ya venció el plazo de reactivación para el usuario indicado.
     */
    public function plazoReactivacionExpirado(?User $user = null): bool
    {
        $limite = $this->fechaLimiteReactivacion($user);

        if (! $limite) {
            return false;
        }

        return now()->greaterThan($limite);
    }

    /**
     * Indica si el plazo estándar de Administrador (3 días hábiles) ya venció.
     */
    public function plazoReactivacionAdminExpirado(): bool
    {
        if (! $this->trashed() || ! $this->deleted_at) {
            return false;
        }

        return now()->greaterThan($this->deleted_at->copy()->addWeekdays(self::DIAS_HABILES_REACTIVACION_ADMIN));
    }

    /**
     * Indica si el bien sigue dentro del plazo de reactivación y le queda 1 día hábil o menos para vencer.
     */
    public function plazoReactivacionPorVencer(?User $user = null): bool
    {
        if ($this->tieneActaDescarteActiva()) {
            return false;
        }

        $limite = $this->fechaLimiteReactivacion($user);

        if (! $limite || now()->greaterThan($limite)) {
            return false;
        }

        return now()->copy()->addWeekdays(self::DIAS_HABILES_AVISO_POR_VENCER)->greaterThanOrEqualTo($limite);
    }

    /**
     * Cantidad de días hábiles restantes (redondeado hacia arriba) para reactivar el bien.
     */
    public function diasHabilesRestantesReactivacion(?User $user = null): int
    {
        $limite = $this->fechaLimiteReactivacion($user);

        if (! $limite || now()->greaterThan($limite)) {
            return 0;
        }

        $cursor = now()->copy();
        $dias = 0;

        while ($cursor->lessThan($limite)) {
            $cursor->addWeekday();
            $dias++;

            if ($dias >= self::DIAS_HABILES_REACTIVACION_SUPERADMIN + 1) {
                break;
            }
        }

        return $dias;
    }

    /**
     * Etiqueta legible del tiempo restante para reactivar el bien.
     */
    public function etiquetaTiempoRestanteReactivacion(?User $user = null): ?string
    {
        $limite = $this->fechaLimiteReactivacion($user);

        if (! $limite) {
            return null;
        }

        if (now()->greaterThan($limite)) {
            return 'Plazo vencido';
        }

        if ($limite->isSameDay(now())) {
            return 'Vence hoy · '.$limite->format('h:i A');
        }

        $dias = $this->diasHabilesRestantesReactivacion($user);

        return $dias === 1
            ? 'Queda 1 día hábil'
            : "Quedan {$dias} días hábiles";
    }

    /**
     * Mensaje descriptivo cuando el plazo de reactivación del bien ya expiró.
     */
    public function motivoPlazoReactivacionVencido(?User $user = null): ?string
    {
        $user = $user ?? auth()->user();

        if (! $this->plazoReactivacionExpirado($user)) {
            return null;
        }

        $limite = $this->fechaLimiteReactivacion($user);
        $etiquetaBien = static::ETIQUETA_BIEN;
        $plazo = $user?->esSuperAdmin()
            ? self::DIAS_HABILES_REACTIVACION_SUPERADMIN.' días hábiles (Superadministrador)'
            : self::DIAS_HABILES_REACTIVACION_ADMIN.' días hábiles (Administrador)';
        $limiteTexto = $limite ? $limite->format('d/m/Y h:i A') : 'fecha límite';

        return "El plazo para reactivar este {$etiquetaBien} ha expirado ({$plazo}, venció el {$limiteTexto}).";
    }
}
