<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ActaDescarte extends Model
{
    public const ESTADO_ACTIVA = 'activa';

    public const ESTADO_ANULADA = 'anulada';

    public const TIPO_DISPOSITIVOS = 'dispositivos';

    public const TIPO_MOBILIARIO = 'mobiliario';

    public const TIPO_MIXTO = 'mixto';

    public const DIAS_HABILES_ANULACION_ADMIN = 1;

    public const DIAS_HABILES_ANULACION_SUPERADMIN = 3;

    public const MOTIVO_DEFAULT = 'Los bienes detallados presentan daños que impiden su funcionamiento normal, quedando inservibles para el uso al que estaban destinados.';

    public const DISPOSICIONES_DEFAULT = 'A partir de la fecha de la presente acta, los bienes descritos dejan de formar parte de los activos en uso de CCISUR. El área responsable del control de inventario deberá actualizar los registros correspondientes y resguardar los bienes hasta su disposición final, conforme a los procedimientos internos de la institución.';

    protected $table = 'actas_descarte';

    protected $fillable = [
        'codigo',
        'ciudad',
        'fecha_acta',
        'tipo_contenido',
        'motivo',
        'disposiciones',
        'firmante_1_nombre',
        'firmante_1_cargo',
        'firmante_2_nombre',
        'firmante_2_cargo',
        'firmante_3_nombre',
        'firmante_3_cargo',
        'estado',
        'user_id',
        'ruta_pdf_firmado',
        'nombre_original_pdf_firmado',
        'pdf_firmado_subido_por_user_id',
        'pdf_firmado_subido_at',
        'pdf_firmado_actualizado_por_user_id',
        'pdf_firmado_actualizado_at',
        'pdf_firmado_motivo_cambio',
        'anulada_por_user_id',
        'anulada_at',
        'motivo_anulacion',
    ];

    protected $casts = [
        'fecha_acta' => 'date',
        'pdf_firmado_subido_at' => 'datetime',
        'pdf_firmado_actualizado_at' => 'datetime',
        'anulada_at' => 'datetime',
    ];

    public function detalles(): HasMany
    {
        return $this->hasMany(ActaDescarteDetalle::class, 'acta_descarte_id')->orderBy('id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function anuladaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulada_por_user_id');
    }

    public function pdfFirmadoSubidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pdf_firmado_subido_por_user_id');
    }

    public function pdfFirmadoActualizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pdf_firmado_actualizado_por_user_id');
    }

    public function estaActiva(): bool
    {
        return $this->estado === self::ESTADO_ACTIVA;
    }

    public function estaAnulada(): bool
    {
        return $this->estado === self::ESTADO_ANULADA;
    }

    public function tienePdfFirmado(): bool
    {
        return ! empty($this->ruta_pdf_firmado);
    }

    /**
     * Genera el siguiente correlativo único: ACTA-DESC-YYYY-0001.
     */
    public static function generarSiguienteCodigo(?int $anio = null): string
    {
        $anio = $anio ?? (int) now()->format('Y');
        $prefijo = "ACTA-DESC-{$anio}-";

        $ultimo = self::query()
            ->where('codigo', 'like', "{$prefijo}%")
            ->orderByDesc('codigo')
            ->lockForUpdate()
            ->value('codigo');

        $secuencia = 1;
        if ($ultimo && preg_match('/(\d+)$/', (string) $ultimo, $m)) {
            $secuencia = ((int) $m[1]) + 1;
        }

        return sprintf('%s%04d', $prefijo, $secuencia);
    }

    /**
     * Plazo límite de anulación según rol (1 día hábil Admin, 3 días hábiles Superadmin).
     */
    public function fechaLimiteAnulacion(?User $user): ?Carbon
    {
        if (! $user || ! $user->esAdministrador() || ! $this->created_at) {
            return null;
        }

        $diasHabiles = $user->esSuperAdmin()
            ? self::DIAS_HABILES_ANULACION_SUPERADMIN
            : self::DIAS_HABILES_ANULACION_ADMIN;

        return self::sumarDiasHabiles($this->created_at->copy(), $diasHabiles);
    }

    public function puedeAnularsePor(?User $user): bool
    {
        if (! $this->estaActiva() || ! $user || ! $user->esAdministrador()) {
            return false;
        }

        $limite = $this->fechaLimiteAnulacion($user);

        return $limite !== null && now()->lte($limite);
    }

    public function motivoBloqueoAnulacion(?User $user): ?string
    {
        if ($this->estaAnulada()) {
            return 'Esta acta ya fue anulada previamente.';
        }

        if (! $user || ! $user->esAdministrador()) {
            return 'Solo un administrador o superadministrador puede anular actas de descarte.';
        }

        $limite = $this->fechaLimiteAnulacion($user);
        if (! $limite || now()->gt($limite)) {
            $dias = $user->esSuperAdmin()
                ? self::DIAS_HABILES_ANULACION_SUPERADMIN
                : self::DIAS_HABILES_ANULACION_ADMIN;

            return "El plazo de anulación ({$dias} ".($dias === 1 ? 'día hábil' : 'días hábiles').") venció el {$limite?->format('d/m/Y h:i A')}.";
        }

        return null;
    }

    private static function sumarDiasHabiles(Carbon $inicio, int $diasHabiles): Carbon
    {
        $fecha = $inicio->copy();
        $agregados = 0;

        while ($agregados < $diasHabiles) {
            $fecha->addDay();
            if (! $fecha->isWeekend()) {
                $agregados++;
            }
        }

        return $fecha;
    }
}
