<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Asignacion extends Model
{
    use SoftDeletes;

    public const TIPO_MOBILIARIO = 'mobiliario';

    public const TIPO_DISPOSITIVO = 'dispositivo';

    public const TIPO_MULTIPLE = 'multiple';

    public const CODIGO_BLOQUEO_NO_PERMITIDO = 'no_permitido';

    public const CODIGO_BLOQUEO_BIEN_INEXISTENTE = 'bien_inexistente';

    public const CODIGO_BLOQUEO_ASIGNACION_ACTIVA = 'asignacion_activa';

    public const CODIGO_BLOQUEO_EN_TALLER = 'en_taller';

    public const CODIGO_BLOQUEO_ESTADO_NO_ASIGNABLE = 'estado_no_asignable';

    public const CODIGO_BLOQUEO_COLABORADOR_BAJA = 'colaborador_baja';

    public const CODIGO_BLOQUEO_SEDE_DISTINTA = 'sede_distinta';

    public const CODIGO_BLOQUEO_PLAZO_VENCIDO = 'plazo_vencido';

    public const DIAS_HABILES_REACTIVACION_ADMIN = 1;

    public const DIAS_HABILES_REACTIVACION_SUPERADMIN = 3;

    public const ESPACIOS_COMUNES_BASE = [
        'Sala de Juntas Principal',
        'Recepción y Lobby',
        'Salón de Eventos CCISur',
        'Área de Cómputo / Servidores',
        'Presidencia',
        'Dirección Ejecutiva',
        'Pasillos y Áreas Generales',
    ];

    public const ETIQUETAS_BLOQUEO_REACTIVACION = [
        self::CODIGO_BLOQUEO_PLAZO_VENCIDO => 'Plazo vencido',
        self::CODIGO_BLOQUEO_ASIGNACION_ACTIVA => 'Ya asignado',
        self::CODIGO_BLOQUEO_EN_TALLER => 'En taller',
        self::CODIGO_BLOQUEO_BIEN_INEXISTENTE => 'Bien inexistente',
        self::CODIGO_BLOQUEO_ESTADO_NO_ASIGNABLE => 'Estado no asignable',
        self::CODIGO_BLOQUEO_COLABORADOR_BAJA => 'Colaborador de baja',
        self::CODIGO_BLOQUEO_SEDE_DISTINTA => 'Sede distinta',
        self::CODIGO_BLOQUEO_NO_PERMITIDO => 'No reactivable',
    ];

    /**
     * Cache temporal en memoria para evitar recálculos en la misma petición/renderizado.
     */
    public ?string $motivo_no_reactivable_temp = null;

    public ?string $codigo_no_reactivable_temp = null;

    protected $fillable = [
        'tipo',
        'id_referencia',
        'mobiliario_id',
        'dispositivo_id',
        'empleado_id',
        'es_area_comun',
        'area',
        'observaciones',
        'fecha_entrega',
        'entregado_por',
        'anulado_por_user_id',
        'motivo_anulacion',
    ];

    protected $casts = [
        'fecha_entrega' => 'date',
        'es_area_comun' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    /**
     * Devuelve el catálogo dinámico de espacios comunes (base predefinida + los ya registrados en BD),
     * deduplicado sin distinguir mayúsculas ni tildes.
     *
     * @return array<int, string>
     */
    public static function espaciosComunesDisponibles(): array
    {
        $desdeCatalogo = CatalogoSistema::activosPorGrupo(CatalogoSistema::GRUPO_ESPACIO_COMUN);
        $inactivas = CatalogoSistema::clavesInactivasPorGrupo(CatalogoSistema::GRUPO_ESPACIO_COMUN);
        $base = $desdeCatalogo ?? self::ESPACIOS_COMUNES_BASE;

        $mapa = [];

        foreach ($base as $itemBase) {
            $clave = Str::lower(Str::ascii($itemBase));
            if (! isset($inactivas[$clave])) {
                $mapa[$clave] = $itemBase;
            }
        }

        try {
            $registrados = self::query()
                ->where('es_area_comun', true)
                ->whereNotNull('area')
                ->where('area', '!=', '')
                ->distinct()
                ->pluck('area');

            foreach ($registrados as $area) {
                $limpio = trim((string) preg_replace('/\s+/', ' ', (string) $area));
                if ($limpio === '') {
                    continue;
                }
                $clave = Str::lower(Str::ascii($limpio));
                if (isset($inactivas[$clave])) {
                    continue;
                }
                if (! isset($mapa[$clave])) {
                    $mapa[$clave] = $limpio;
                }
            }
        } catch (\Throwable) {
            // En entornos sin BD (ej. tests unitarios en memoria), retornar únicamente el catálogo base
        }

        return array_values($mapa);
    }

    /**
     * Normaliza el nombre de un espacio común:
     * - Si ya existe (insensible a mayúsculas y tildes), devuelve el nombre canónico existente.
     * - Si es nuevo, colapsa espacios y formatea en Title Case respetando conectores y siglas institucionales.
     */
    public static function normalizarAreaComun(string $valor): string
    {
        $limpio = trim((string) preg_replace('/\s+/', ' ', $valor));
        if ($limpio === '') {
            return '';
        }

        $claveBuscada = Str::lower(Str::ascii($limpio));

        foreach (self::espaciosComunesDisponibles() as $existente) {
            if (Str::lower(Str::ascii($existente)) === $claveBuscada) {
                return $existente;
            }
        }

        $conectores = ['de', 'del', 'la', 'las', 'los', 'y', 'e', 'en', 'a', 'para', 'por', 'con', 'al'];
        $siglas = [
            'ccisur' => 'CCISur',
            'ti' => 'TI',
            'it' => 'IT',
            'rrhh' => 'RRHH',
            'vip' => 'VIP',
            'ups' => 'UPS',
        ];

        $palabras = explode(' ', mb_strtolower($limpio, 'UTF-8'));
        $formateadas = [];

        foreach ($palabras as $indice => $palabra) {
            $clavePalabra = Str::lower(Str::ascii($palabra));
            if (isset($siglas[$clavePalabra])) {
                $formateadas[] = $siglas[$clavePalabra];
            } elseif ($indice > 0 && in_array($clavePalabra, $conectores, true)) {
                $formateadas[] = $palabra;
            } else {
                $formateadas[] = mb_strtoupper(mb_substr($palabra, 0, 1, 'UTF-8'), 'UTF-8')
                    .mb_substr($palabra, 1, null, 'UTF-8');
            }
        }

        return implode(' ', $formateadas);
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereHas('detalles', fn ($d) => $d->where('estado_custodia', AsignacionDetalle::CUSTODIA_EN_CUSTODIA))
                ->orWhere(function ($fallback) {
                    $fallback->whereDoesntHave('detalles')->whereDoesntHave('devolucion');
                });
        });
    }

    public function scopeConcluidas(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereDoesntHave('detalles', fn ($d) => $d->where('estado_custodia', AsignacionDetalle::CUSTODIA_EN_CUSTODIA))
                ->where(function ($sub) {
                    $sub->whereHas('detalles', fn ($d) => $d->where('estado_custodia', AsignacionDetalle::CUSTODIA_DEVUELTO))
                        ->orWhereHas('devolucion');
                });
        });
    }

    public function detalles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AsignacionDetalle::class, 'asignacion_id');
    }

    public function detallesEnCustodia(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AsignacionDetalle::class, 'asignacion_id')
            ->where('estado_custodia', AsignacionDetalle::CUSTODIA_EN_CUSTODIA);
    }

    public function devoluciones(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Devolucion::class, 'asignacion_id');
    }

    public function devolucion(): HasOne
    {
        return $this->hasOne(Devolucion::class, 'asignacion_id')->latestOfMany();
    }

    public function esMultiple(): bool
    {
        if ($this->tipo === self::TIPO_MULTIPLE) {
            return true;
        }

        return $this->relationLoaded('detalles')
            ? $this->detalles->count() > 1
            : $this->detalles()->count() > 1;
    }

    public function totalBienes(): int
    {
        return $this->relationLoaded('detalles')
            ? $this->detalles->count()
            : $this->detalles()->count();
    }

    public function totalEnCustodia(): int
    {
        return $this->relationLoaded('detalles')
            ? $this->detalles->where('estado_custodia', AsignacionDetalle::CUSTODIA_EN_CUSTODIA)->count()
            : $this->detalles()->where('estado_custodia', AsignacionDetalle::CUSTODIA_EN_CUSTODIA)->count();
    }

    public function totalDevueltos(): int
    {
        return $this->relationLoaded('detalles')
            ? $this->detalles->where('estado_custodia', AsignacionDetalle::CUSTODIA_DEVUELTO)->count()
            : $this->detalles()->where('estado_custodia', AsignacionDetalle::CUSTODIA_DEVUELTO)->count();
    }

    public function estadoCustodiaTexto(): string
    {
        $enCustodia = $this->totalEnCustodia();
        $devueltos = $this->totalDevueltos();

        if ($enCustodia > 0 && $devueltos > 0) {
            return 'Parcialmente devuelta';
        }

        if ($enCustodia === 0 && $devueltos > 0) {
            return 'Devuelta totalmente';
        }

        return 'En custodia activa';
    }

    public function mobiliario(): BelongsTo
    {
        return $this->belongsTo(Mobiliario::class, 'mobiliario_id')->withTrashed();
    }

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class, 'dispositivo_id')->withTrashed();
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class)->withTrashed();
    }

    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por_user_id');
    }

    public function cambiosHardware(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HistorialCambioHardware::class, 'asignacion_id');
    }

    public function cambiosHardwareVigentes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HistorialCambioHardware::class, 'asignacion_id')
            ->where('revertido', false)
            ->where(function (\Illuminate\Database\Eloquent\Builder $q): void {
                $q->whereNull('motivo')
                    ->orWhere(function (\Illuminate\Database\Eloquent\Builder $sub): void {
                        $sub->where('motivo', 'not like', '%Corrección de captura%')
                            ->where('motivo', 'not like', '%Error al ingresar datos%');
                    });
            });
    }

    public function mantenimientos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MantenimientoDispositivo::class, 'asignacion_id');
    }

    public function mantenimientosMobiliario(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MantenimientoMobiliario::class, 'asignacion_id');
    }

    public function getNombreBienAttribute(): string
    {
        if ($this->esMultiple()) {
            $nombres = $this->detalles->map(fn ($d) => $d->bien?->nombre)->filter()->values();

            return $nombres->isNotEmpty() ? $nombres->join(', ') : 'N/A';
        }

        $bien = $this->tipo === self::TIPO_MOBILIARIO ? $this->mobiliario : $this->dispositivo;

        return $bien?->nombre ?? 'N/A';
    }

    public function getEtiquetaBienAttribute(): string
    {
        if ($this->esMultiple()) {
            $etiquetas = $this->detalles->map(fn ($d) => $d->bien?->etiqueta)->filter()->values();

            return $etiquetas->isNotEmpty() ? $etiquetas->join(', ') : 'N/A';
        }

        $bien = $this->tipo === self::TIPO_MOBILIARIO ? $this->mobiliario : $this->dispositivo;

        return $bien?->etiqueta ?? 'N/A';
    }

    public function getDestinatarioTextoAttribute(): string
    {
        if ($this->es_area_comun) {
            return 'Área Común: '.$this->area;
        }

        return $this->empleado?->nombre_completo ?? 'N/A';
    }

    public function getColaboradorAttribute(): string
    {
        return $this->destinatario_texto;
    }

    /**
     * Calcula la fecha y hora límite para anular esta asignación según el rol del usuario.
     * - Administrador: 1 día hábil (24 horas hábiles excluyendo sábados y domingos).
     * - Superadministrador: 3 días hábiles (72 horas hábiles excluyendo sábados y domingos).
     */
    public function fechaLimiteAnulacion(?User $user = null): ?\Carbon\Carbon
    {
        $user = $user ?? auth()->user();
        if (! $user || ! $this->created_at) {
            return null;
        }

        $diasHabiles = $user->esSuperAdmin() ? 3 : 1;

        return $this->created_at->copy()->addWeekdays($diasHabiles);
    }

    /**
     * Determina si el acta aún se encuentra dentro del plazo de anulación permitido.
     */
    public function puedeSerAnuladaPor(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user || ! $user->estaActivo() || ! $user->esAdministrador()) {
            return false;
        }

        if ($this->trashed() || $this->devolucion()->exists()) {
            return false;
        }

        $limite = $this->fechaLimiteAnulacion($user);
        if (! $limite) {
            return false;
        }

        return now()->lessThanOrEqualTo($limite);
    }

    /**
     * Motivo explicativo de por qué no se puede anular esta asignación.
     */
    public function motivoNoAnulable(?User $user = null): ?string
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return 'Usuario no autenticado.';
        }

        if ($this->trashed()) {
            return 'Esta asignación ya se encuentra anulada.';
        }

        if ($this->devolucion()->exists()) {
            return 'No se puede anular: ya cuenta con un acta de devolución formal registrada.';
        }

        $limite = $this->fechaLimiteAnulacion($user);
        if ($limite && now()->greaterThan($limite)) {
            $plazo = $user->esSuperAdmin() ? '3 días hábiles (Superadministrador)' : '24 horas hábiles (Administrador)';

            return "El plazo de gracia para anulación ha expirado ({$plazo}, venció el {$limite->format('d/m/Y H:i')}). Para revertir este registro, proceda formalmente con un Acta de Devolución.";
        }

        return null;
    }

    /**
     * Devuelve el código estructurado de bloqueo o null si es reactivable.
     */
    public function codigoNoReactivable(?User $user = null, ?bool $tieneAsignacionActiva = null): ?string
    {
        if ($this->codigo_no_reactivable_temp !== null) {
            return $this->codigo_no_reactivable_temp ?: null;
        }

        $this->evaluarReactivabilidad($user, $tieneAsignacionActiva);

        return $this->codigo_no_reactivable_temp ?: null;
    }

    /**
     * Devuelve el motivo por el cual esta asignación anulada no puede ser reactivada por el usuario,
     * o null si es completamente válida para reactivación.
     */
    public function motivoNoReactivable(?User $user = null, ?bool $tieneAsignacionActiva = null): ?string
    {
        if ($this->motivo_no_reactivable_temp !== null) {
            return $this->motivo_no_reactivable_temp ?: null;
        }

        $this->evaluarReactivabilidad($user, $tieneAsignacionActiva);

        return $this->motivo_no_reactivable_temp ?: null;
    }

    /**
     * Calcula la fecha y hora límite para reactivar esta asignación anulada según el rol del usuario.
     * - Administrador: 1 día hábil desde su anulación (deleted_at).
     * - Superadministrador: 3 días hábiles desde su anulación (deleted_at).
     */
    public function fechaLimiteReactivacion(?User $user = null): ?\Carbon\Carbon
    {
        $user = $user ?? auth()->user();
        if (! $user || ! $this->deleted_at) {
            return null;
        }

        $diasHabiles = $user->esSuperAdmin() ? self::DIAS_HABILES_REACTIVACION_SUPERADMIN : self::DIAS_HABILES_REACTIVACION_ADMIN;

        return $this->deleted_at->copy()->addWeekdays($diasHabiles);
    }

    /**
     * Retorna los días hábiles/calendario restantes para reactivar (null si no aplica o no hay límite).
     */
    public function diasRestantesReactivacion(?User $user = null): ?int
    {
        $limite = $this->fechaLimiteReactivacion($user);
        if (! $limite) {
            return null;
        }

        return max(0, (int) ceil(now()->floatDiffInDays($limite, false)));
    }

    /**
     * Determina si para el usuario ya venció el plazo de reactivación.
     */
    public function plazoReactivacionExpirado(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user || ! $this->deleted_at) {
            return false;
        }

        $limite = $this->fechaLimiteReactivacion($user);

        return $limite ? now()->greaterThan($limite) : false;
    }

    /**
     * Determina si ya venció el plazo regular de 1 día hábil para Administradores.
     */
    public function plazoReactivacionAdminExpirado(): bool
    {
        if (! $this->deleted_at) {
            return false;
        }

        return now()->greaterThan($this->deleted_at->copy()->addWeekdays(self::DIAS_HABILES_REACTIVACION_ADMIN));
    }

    /**
     * Determina si la asignación anulada es apta para ser reactivada.
     */
    public function puedeSerReactivadaPor(?User $user = null): bool
    {
        return $this->motivoNoReactivable($user) === null;
    }

    public function puedeReactivarse(?User $user = null): bool
    {
        return $this->puedeSerReactivadaPor($user);
    }

    /**
     * Observaciones oficiales del acta para PDF y vista limpia, excluyendo notas internas de reactivación.
     */
    public function getObservacionesPdfAttribute(): ?string
    {
        if (empty($this->observaciones)) {
            return null;
        }

        $limpio = preg_replace('/(\r?\n)?\[Reactivación [^\]]+\]:?[^\r\n]*/u', '', $this->observaciones);
        $limpio = trim((string) $limpio);

        return $limpio !== '' ? $limpio : null;
    }

    /**
     * Notas internas de reactivación del acta para consulta en la vista de detalle.
     */
    public function getNotasReactivacionAttribute(): array
    {
        if (empty($this->observaciones)) {
            return [];
        }

        preg_match_all('/\[Reactivación [^\]]+\]:?[^\r\n]*/u', $this->observaciones, $matches);

        return $matches[0] ?? [];
    }

    /**
     * Evalúa las reglas de reactivabilidad y memoiza el resultado en la instancia.
     */
    public function evaluarReactivabilidad(?User $user = null, ?bool $tieneAsignacionActiva = null): void
    {
        $user = $user ?? auth()->user();

        if (! $this->trashed()) {
            $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_NO_PERMITIDO;
            $this->motivo_no_reactivable_temp = 'Esta asignación se encuentra activa y no requiere reactivación.';

            return;
        }

        if (! $user || ! $user->estaActivo() || ! $user->esAdministrador()) {
            $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_NO_PERMITIDO;
            $this->motivo_no_reactivable_temp = 'No tiene privilegios administrativos para reactivar esta asignación.';

            return;
        }

        if ($this->plazoReactivacionExpirado($user)) {
            $limite = $this->fechaLimiteReactivacion($user);
            $plazo = $user->esSuperAdmin() ? '3 días hábiles (Superadministrador)' : '1 día hábil (Administrador)';
            $limiteTexto = $limite ? $limite->format('d/m/Y H:i') : 'fecha límite';
            $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_PLAZO_VENCIDO;
            $this->motivo_no_reactivable_temp = "El plazo para reactivar esta asignación ha expirado ({$plazo}, venció el {$limiteTexto}).";

            return;
        }

        // Si es acta múltiple o cuenta con detalles registrados
        if ($this->esMultiple() || ($this->id_referencia === null && $this->detalles()->exists())) {
            $detalles = $this->relationLoaded('detalles')
                ? $this->detalles
                : $this->detalles()->with(['dispositivo' => fn ($q) => $q->withTrashed(), 'mobiliario' => fn ($q) => $q->withTrashed()])->get();

            if ($detalles->isEmpty()) {
                $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_BIEN_INEXISTENTE;
                $this->motivo_no_reactivable_temp = 'El acta múltiple no tiene bienes asociados registrados.';

                return;
            }

            foreach ($detalles as $detalle) {
                $itemDet = $detalle->bien;

                if (! $itemDet || $itemDet->trashed()) {
                    $etiqueta = $itemDet?->etiqueta ?? 'Sin etiqueta';
                    $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_BIEN_INEXISTENTE;
                    $this->motivo_no_reactivable_temp = "Uno de los bienes asociados ({$etiqueta}) ya no existe o fue dado de baja definitivamente.";

                    return;
                }

                if ($itemDet->estaAsignado()) {
                    $etiqueta = $itemDet->etiqueta ?? 'Sin etiqueta';
                    $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_ASIGNACION_ACTIVA;
                    $this->motivo_no_reactivable_temp = "El bien ({$etiqueta}) ya cuenta con una asignación activa en el inventario.";

                    return;
                }

                if ($itemDet->estaEnMantenimiento()) {
                    $etiqueta = $itemDet->etiqueta ?? 'Sin etiqueta';
                    $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_EN_TALLER;
                    $this->motivo_no_reactivable_temp = "El bien ({$etiqueta}) se encuentra actualmente en taller o mantenimiento activo.";

                    return;
                }

                if (! $itemDet::esEstadoAsignable($itemDet->estado)) {
                    $etiqueta = $itemDet->etiqueta ?? 'Sin etiqueta';
                    $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_ESTADO_NO_ASIGNABLE;
                    $this->motivo_no_reactivable_temp = "El bien ({$etiqueta}) se encuentra en un estado físico no asignable ({$itemDet->estado}).";

                    return;
                }
            }

            // Validar colaborador y compatibilidad de sede
            if (! $this->es_area_comun && $this->empleado_id) {
                $empleado = $this->relationLoaded('empleado')
                    ? $this->empleado
                    : Empleado::withTrashed()->find($this->empleado_id);

                if (! $empleado || $empleado->trashed()) {
                    $nombreColaborador = $this->destinatario_texto;
                    $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_COLABORADOR_BAJA;
                    $this->motivo_no_reactivable_temp = "El colaborador ({$nombreColaborador}) asociado a esta asignación fue dado de baja en la institución.";

                    return;
                }

                foreach ($detalles as $detalle) {
                    $itemDet = $detalle->bien;
                    if ($itemDet && $itemDet->ubicacion !== $empleado->ubicacion) {
                        $etiqueta = $itemDet->etiqueta ?? 'Sin etiqueta';
                        $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_SEDE_DISTINTA;
                        $this->motivo_no_reactivable_temp = "El bien ({$etiqueta}) pertenece a la Sede {$itemDet->ubicacion} y el colaborador a la Sede {$empleado->ubicacion}.";

                        return;
                    }
                }
            }

            $this->codigo_no_reactivable_temp = '';
            $this->motivo_no_reactivable_temp = '';

            return;
        }

        $item = $this->tipo === self::TIPO_MOBILIARIO
            ? ($this->relationLoaded('mobiliario') ? $this->mobiliario : Mobiliario::withTrashed()->find($this->id_referencia))
            : ($this->relationLoaded('dispositivo') ? $this->dispositivo : Dispositivo::withTrashed()->find($this->id_referencia));

        if (! $item || $item->trashed()) {
            $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_BIEN_INEXISTENTE;
            $this->motivo_no_reactivable_temp = 'El bien asociado ya no existe o fue dado de baja definitivamente en el inventario.';

            return;
        }

        // 1. Verificar si el bien ya cuenta con una asignación activa actualmente
        $asignado = $tieneAsignacionActiva !== null
            ? $tieneAsignacionActiva
            : $item->estaAsignado();

        if ($asignado) {
            $etiqueta = $item->etiqueta ?? 'Sin etiqueta';
            $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_ASIGNACION_ACTIVA;
            $this->motivo_no_reactivable_temp = "El bien ({$etiqueta}) ya cuenta con una asignación activa en el inventario.";

            return;
        }

        // 2. Verificar si está en taller / mantenimiento activo
        $enMantenimiento = $item->relationLoaded('mantenimientoActivo')
            ? ($item->mantenimientoActivo !== null)
            : $item->estaEnMantenimiento();

        if ($enMantenimiento) {
            $etiqueta = $item->etiqueta ?? 'Sin etiqueta';
            $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_EN_TALLER;
            $this->motivo_no_reactivable_temp = "El bien ({$etiqueta}) se encuentra actualmente en taller o mantenimiento activo.";

            return;
        }

        // 3. Estado físico asignable
        if (! $item::esEstadoAsignable($item->estado)) {
            $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_ESTADO_NO_ASIGNABLE;
            $this->motivo_no_reactivable_temp = "El bien se encuentra en un estado físico no asignable ({$item->estado}).";

            return;
        }

        // 4. Colaborador y sede (si no es área común)
        if (! $this->es_area_comun && $this->empleado_id) {
            $empleado = $this->relationLoaded('empleado')
                ? $this->empleado
                : Empleado::withTrashed()->find($this->empleado_id);

            if (! $empleado || $empleado->trashed()) {
                $nombreColaborador = $this->destinatario_texto;
                $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_COLABORADOR_BAJA;
                $this->motivo_no_reactivable_temp = "El colaborador ({$nombreColaborador}) asociado a esta asignación fue dado de baja en la institución.";

                return;
            }

            if ($item->ubicacion !== $empleado->ubicacion) {
                $this->codigo_no_reactivable_temp = self::CODIGO_BLOQUEO_SEDE_DISTINTA;
                $this->motivo_no_reactivable_temp = "El bien pertenece a la Sede {$item->ubicacion} y el colaborador a la Sede {$empleado->ubicacion}.";

                return;
            }
        }

        $this->codigo_no_reactivable_temp = '';
        $this->motivo_no_reactivable_temp = '';
    }
}
