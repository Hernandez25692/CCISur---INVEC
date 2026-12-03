<?php

namespace App\Models;

use App\Models\Concerns\TieneEstadoInventario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mobiliario extends Model
{
    use SoftDeletes;
    use TieneEstadoInventario;

    public const TIPO_ASIGNACION = Asignacion::TIPO_MOBILIARIO;

    public const ETIQUETA_BIEN = 'mueble';

    public const UBICACIONES = Empleado::UBICACIONES;

    public const TIPOS = [
        'Escritorio',
        'Silla',
        'Archivador',
        'Mesa',
        'Estantería',
        'Gabinete',
        'Banco',
    ];

    public static function tiposDisponibles(): array
    {
        $desdeCatalogo = CatalogoSistema::activosPorGrupo(CatalogoSistema::GRUPO_TIPO_MOBILIARIO);
        $inactivas = CatalogoSistema::clavesInactivasPorGrupo(CatalogoSistema::GRUPO_TIPO_MOBILIARIO);
        $base = $desdeCatalogo ?? self::TIPOS;

        try {
            $enBd = self::withTrashed()
                ->whereNotNull('tipo')
                ->where('tipo', '!=', '')
                ->where('tipo', '!=', 'Otro')
                ->distinct()
                ->pluck('tipo')
                ->all();
        } catch (\Throwable) {
            $enBd = [];
        }

        $tiposMap = [];
        foreach (array_merge($base, $enBd) as $t) {
            $tTrim = trim($t);
            if ($tTrim === '') {
                continue;
            }
            $clave = CatalogoSistema::normalizarClave($tTrim);
            if (isset($inactivas[$clave])) {
                continue;
            }
            if (! isset($tiposMap[$clave])) {
                $tiposMap[$clave] = $tTrim;
            }
        }

        $tipos = array_values($tiposMap);
        natcasesort($tipos);

        return array_values($tipos);
    }

    public static function normalizarTipo(?string $tipo): string
    {
        $tipo = trim((string) $tipo);
        if ($tipo === '') {
            return '';
        }

        $tipoLower = mb_strtolower($tipo);

        foreach (self::tiposDisponibles() as $conocido) {
            if (mb_strtolower($conocido) === $tipoLower) {
                return $conocido;
            }
        }

        $palabras = explode(' ', $tipo);
        $resultado = [];

        foreach ($palabras as $p) {
            $pTrim = trim($p);
            if ($pTrim === '') {
                continue;
            }
            if (in_array(mb_strtolower($pTrim), ['de', 'del', 'la', 'el', 'en', 'para', 'y', 'o', 'a'], true)) {
                $resultado[] = mb_strtolower($pTrim);
            } else {
                $resultado[] = mb_convert_case($pTrim, MB_CASE_TITLE, 'UTF-8');
            }
        }

        return ucfirst(implode(' ', $resultado));
    }

    public const MOTIVOS_BAJA_SUGERIDOS = [
        'Daño irreparable / Falla técnica definitiva',
        'Obsolescencia técnica / Fin de vida útil',
        'Pérdida / Extravío o Robo reportado',
        'Donación o Descarte formal',
        'Reemplazo por renovación institucional',
    ];

    protected $fillable = [
        'nombre',
        'tipo',
        'ubicacion',
        'estado',
        'disponibilidad',
        'especificaciones',
        'fecha_registro',
        'etiqueta',
        'motivo_baja',
        'baja_por_user_id',
        'reactivado_por_user_id',
        'creado_por_user_id',
        'documento_garantia_id',
        'garantia_fecha_vencimiento',
        'garantia_registrada_por_user_id',
        'garantia_registrada_at',
        'garantia_actualizada_por_user_id',
        'garantia_actualizada_at',
    ];

    protected $casts = [
        'fecha_registro' => 'date',
        'especificaciones' => 'array',
        'garantia_fecha_vencimiento' => 'date',
        'garantia_registrada_at' => 'datetime',
        'garantia_actualizada_at' => 'datetime',
    ];

    public function getEspecificacionesTextoAttribute(): ?string
    {
        $esp = $this->especificaciones;
        if (! is_array($esp) || empty($esp)) {
            return null;
        }

        $etiquetas = CatalogoSistema::etiquetasEspecificaciones(CatalogoSistema::GRUPO_TIPO_MOBILIARIO);
        $partes = [];

        foreach ($esp as $clave => $valor) {
            $val = trim((string) $valor);
            if ($val === '') {
                continue;
            }
            $label = $etiquetas[$clave] ?? ucfirst(str_replace('_', ' ', (string) $clave));
            $partes[] = "{$label}: {$val}";
        }

        return empty($partes) ? null : implode(' · ', $partes);
    }

    public function getTieneEspecificacionesAttribute(): bool
    {
        return ! empty($this->especificaciones_texto);
    }

    public function mantenimientos(): HasMany
    {
        return $this->hasMany(MantenimientoMobiliario::class, 'mobiliario_id')->latest('fecha_inicio')->latest('id');
    }

    public function mantenimientoActivo(): HasOne
    {
        return $this->hasOne(MantenimientoMobiliario::class, 'mobiliario_id')
            ->where('estado', MantenimientoMobiliario::ESTADO_EN_PROCESO)
            ->latest('id');
    }

    public function estaEnMantenimiento(): bool
    {
        if ($this->relationLoaded('mantenimientoActivo')) {
            return $this->mantenimientoActivo !== null;
        }

        return $this->mantenimientoActivo()->exists();
    }
}
