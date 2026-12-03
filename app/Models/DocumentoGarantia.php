<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DocumentoGarantia extends Model
{
    public const DIAS_POR_VENCER = 30;

    protected $table = 'documentos_garantia';

    protected $fillable = [
        'proveedor',
        'codigo_factura',
        'fecha_vencimiento',
        'ruta_pdf',
        'nombre_original_pdf',
        'creado_por_user_id',
        'actualizado_por_user_id',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
    ];

    public function dispositivos(): HasMany
    {
        return $this->hasMany(Dispositivo::class, 'documento_garantia_id');
    }

    public function mobiliarios(): HasMany
    {
        return $this->hasMany(Mobiliario::class, 'documento_garantia_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_user_id');
    }

    public function actualizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por_user_id');
    }

    public function estaVigente(): bool
    {
        if (! $this->fecha_vencimiento) {
            return false;
        }

        return $this->fecha_vencimiento->endOfDay()->greaterThanOrEqualTo(now());
    }

    public function estaPorVencer(): bool
    {
        if (! $this->estaVigente()) {
            return false;
        }

        return now()->diffInDays($this->fecha_vencimiento->endOfDay(), false) <= self::DIAS_POR_VENCER;
    }

    public function getEstadoGarantiaAttribute(): string
    {
        if (! $this->estaVigente()) {
            return 'vencida';
        }

        return $this->estaPorVencer() ? 'por_vencer' : 'vigente';
    }

    public function getEtiquetaEstadoAttribute(): string
    {
        return match ($this->estado_garantia) {
            'vigente' => 'Garantía vigente',
            'por_vencer' => 'Garantía por vencer',
            default => 'Garantía vencida',
        };
    }

    public function totalBienesVinculados(): int
    {
        return Dispositivo::withTrashed()->where('documento_garantia_id', $this->id)->count()
            + Mobiliario::withTrashed()->where('documento_garantia_id', $this->id)->count();
    }

    /**
     * Lista resumida de todos los bienes (dispositivos y mobiliario) vinculados a esta factura.
     *
     * @return array<int, array{tipo: string, etiqueta: string, nombre: string, id: int, url: string}>
     */
    public function bienesVinculadosResumen(): array
    {
        $lista = [];

        $disps = Dispositivo::withTrashed()
            ->where('documento_garantia_id', $this->id)
            ->orderBy('etiqueta')
            ->get(['id', 'etiqueta', 'nombre']);

        foreach ($disps as $d) {
            $lista[] = [
                'tipo' => 'dispositivo',
                'tipo_label' => 'Dispositivo',
                'id' => (int) $d->id,
                'etiqueta' => (string) $d->etiqueta,
                'nombre' => (string) $d->nombre,
                'url' => route('dispositivos.historial', $d->id),
            ];
        }

        $mobs = Mobiliario::withTrashed()
            ->where('documento_garantia_id', $this->id)
            ->orderBy('etiqueta')
            ->get(['id', 'etiqueta', 'nombre']);

        foreach ($mobs as $m) {
            $lista[] = [
                'tipo' => 'mobiliario',
                'tipo_label' => 'Mobiliario',
                'id' => (int) $m->id,
                'etiqueta' => (string) $m->etiqueta,
                'nombre' => (string) $m->nombre,
                'url' => route('mobiliario.historial', $m->id),
            ];
        }

        return $lista;
    }

    /**
     * Elimina el archivo PDF en disco y el registro si ya ningún bien lo referencia.
     */
    public function limpiarSiHuerfano(): void
    {
        if ($this->totalBienesVinculados() > 0) {
            return;
        }

        $ruta = $this->ruta_pdf;
        $this->delete();

        if ($ruta) {
            DB::afterCommit(static function () use ($ruta): void {
                if (Storage::disk('local')->exists($ruta)) {
                    Storage::disk('local')->delete($ruta);
                }
            });
        }
    }

    /**
     * Lista de proveedores activos (Catálogo del Sistema + históricos no desactivados en documentos_garantia),
     * ordenados alfabéticamente y deduplicados por clave normalizada.
     *
     * @return array<int, string>
     */
    public static function proveedoresDisponibles(): array
    {
        try {
            $activosCatalogo = CatalogoSistema::activosPorGrupo(CatalogoSistema::GRUPO_PROVEEDOR) ?? [];
            $inactivosCatalogo = CatalogoSistema::clavesInactivasPorGrupo(CatalogoSistema::GRUPO_PROVEEDOR);

            $enBd = [];
            if (Schema::hasTable('documentos_garantia')) {
                $enBd = self::query()
                    ->whereNotNull('proveedor')
                    ->where('proveedor', '!=', '')
                    ->distinct()
                    ->pluck('proveedor')
                    ->all();
            }

            $mapa = [];
            foreach (array_merge($activosCatalogo, $enBd) as $p) {
                $limpio = CatalogoSistema::normalizarNombre((string) $p);
                if ($limpio === '') {
                    continue;
                }
                $clave = CatalogoSistema::normalizarClave($limpio);
                if (isset($inactivosCatalogo[$clave])) {
                    continue;
                }
                if (! isset($mapa[$clave])) {
                    $mapa[$clave] = $limpio;
                }
            }

            $lista = array_values($mapa);
            natcasesort($lista);

            return array_values($lista);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Normaliza el nombre del proveedor: si ya existe (insensible a mayúsculas/tildes), retorna el canónico existente.
     */
    public static function normalizarProveedor(?string $valor): string
    {
        $limpio = CatalogoSistema::normalizarNombre((string) $valor);
        if ($limpio === '') {
            return '';
        }

        $clave = CatalogoSistema::normalizarClave($limpio);
        foreach (self::proveedoresDisponibles() as $existente) {
            if (CatalogoSistema::normalizarClave($existente) === $clave) {
                return $existente;
            }
        }

        return $limpio;
    }

    public static function normalizarCodigoFactura(string $codigo): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $codigo));
    }

    public static function existeCodigoFactura(string $codigo, ?int $ignorarId = null): bool
    {
        $limpio = self::normalizarCodigoFactura($codigo);
        if ($limpio === '') {
            return false;
        }

        $query = self::query()
            ->whereRaw('LOWER(codigo_factura) = ?', [mb_strtolower($limpio, 'UTF-8')]);

        if ($ignorarId !== null) {
            $query->where('id', '!=', $ignorarId);
        }

        return $query->exists();
    }

    /**
     * Listado serializado de facturas/garantías existentes para el selector reutilizable de los formularios.
     * Incluye únicamente facturas vigentes (por fecha base o por al menos un bien vinculado vigente).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listadoParaSelector(): array
    {
        try {
            if (! Schema::hasTable('documentos_garantia')) {
                return [];
            }

            $hoy = now()->toDateString();

            $docs = self::query()
                ->where(function ($q) use ($hoy): void {
                    $q->whereDate('fecha_vencimiento', '>=', $hoy)
                        ->orWhereHas('dispositivos', fn ($dq) => $dq->withTrashed()->whereDate('garantia_fecha_vencimiento', '>=', $hoy))
                        ->orWhereHas('mobiliarios', fn ($mq) => $mq->withTrashed()->whereDate('garantia_fecha_vencimiento', '>=', $hoy))
                        ->orWhere(function ($sinBienes): void {
                            $sinBienes->whereDoesntHave('dispositivos', fn ($dq) => $dq->withTrashed())
                                ->whereDoesntHave('mobiliarios', fn ($mq) => $mq->withTrashed());
                        });
                })
                ->with([
                    'dispositivos' => fn ($q) => $q->withTrashed()->select(['id', 'documento_garantia_id', 'garantia_fecha_vencimiento', 'etiqueta', 'nombre']),
                    'mobiliarios' => fn ($q) => $q->withTrashed()->select(['id', 'documento_garantia_id', 'garantia_fecha_vencimiento', 'etiqueta', 'nombre']),
                ])
                ->latest('id')
                ->get();

            return $docs->map(function (self $doc): array {
                $bienes = [];
                foreach ($doc->dispositivos as $d) {
                    $vence = $d->garantia_fecha_vencimiento ?? $doc->fecha_vencimiento;
                    $bienes[] = [
                        'tipo' => 'Dispositivo',
                        'etiqueta' => (string) $d->etiqueta,
                        'nombre' => (string) $d->nombre,
                        'vence' => $vence?->format('d/m/Y') ?? '',
                    ];
                }
                foreach ($doc->mobiliarios as $m) {
                    $vence = $m->garantia_fecha_vencimiento ?? $doc->fecha_vencimiento;
                    $bienes[] = [
                        'tipo' => 'Mobiliario',
                        'etiqueta' => (string) $m->etiqueta,
                        'nombre' => (string) $m->nombre,
                        'vence' => $vence?->format('d/m/Y') ?? '',
                    ];
                }

                $sinFechaBase = $doc->fecha_vencimiento === null;

                return [
                    'id' => (int) $doc->id,
                    'proveedor' => (string) $doc->proveedor,
                    'codigo_factura' => (string) $doc->codigo_factura,
                    'fecha_vencimiento' => $doc->fecha_vencimiento?->format('Y-m-d') ?? '',
                    'fecha_vencimiento_texto' => $doc->fecha_vencimiento?->format('d/m/Y') ?? 'Según cada bien',
                    'estado' => $sinFechaBase ? 'disponible' : $doc->estado_garantia,
                    'etiqueta_estado' => $sinFechaBase ? 'Disponible' : $doc->etiqueta_estado,
                    'nombre_pdf' => (string) $doc->nombre_original_pdf,
                    'url_pdf' => route('garantias.pdf', $doc->id),
                    'total_bienes' => count($bienes),
                    'bienes' => $bienes,
                ];
            })->all();
        } catch (\Throwable $e) {
            if (app()->bound('log')) {
                Log::warning('No se pudo cargar el listado de documentos_garantia.', ['error' => $e->getMessage()]);
            }

            return [];
        }
    }
}
