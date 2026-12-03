<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CatalogoSistema extends Model
{
    public const GRUPO_TIPO_DISPOSITIVO = 'tipo_dispositivo';

    public const GRUPO_TIPO_MOBILIARIO = 'tipo_mobiliario';

    public const GRUPO_MARCA = 'marca';

    public const GRUPO_GERENCIA = 'gerencia';

    public const GRUPO_ESPACIO_COMUN = 'espacio_comun';

    public const GRUPO_PROVEEDOR = 'proveedor';

    public const GRUPOS = [
        self::GRUPO_TIPO_DISPOSITIVO => [
            'titulo' => 'Tipos de Dispositivo',
            'singular' => 'Tipo de Dispositivo',
            'descripcion' => 'Categorías de equipos tecnológicos y sus especificaciones técnicas configurables.',
            'icono' => 'fa-laptop',
            'color_bg' => 'bg-blue-50',
            'color_text' => 'text-blue-700',
            'color_border' => 'border-blue-200',
            'soporta_especificaciones' => true,
            'soporta_serie_opcional' => true,
            'placeholder' => 'Ej. Celular, Cámara de seguridad, Proyector...',
        ],
        self::GRUPO_TIPO_MOBILIARIO => [
            'titulo' => 'Tipos de Mobiliario',
            'singular' => 'Tipo de Mobiliario',
            'descripcion' => 'Categorías de muebles institucionales y especificaciones opcionales por tipo.',
            'icono' => 'fa-couch',
            'color_bg' => 'bg-amber-50',
            'color_text' => 'text-amber-700',
            'color_border' => 'border-amber-200',
            'soporta_especificaciones' => true,
            'soporta_serie_opcional' => false,
            'placeholder' => 'Ej. Escritorio, Silla, Archivero, Podio...',
        ],
        self::GRUPO_MARCA => [
            'titulo' => 'Marcas de Dispositivos',
            'singular' => 'Marca',
            'descripcion' => 'Fabricantes y marcas seleccionables al registrar o filtrar equipos tecnológicos.',
            'icono' => 'fa-tag',
            'color_bg' => 'bg-emerald-50',
            'color_text' => 'text-emerald-700',
            'color_border' => 'border-emerald-200',
            'soporta_especificaciones' => false,
            'soporta_serie_opcional' => false,
            'placeholder' => 'Ej. HP, Dell, Samsung, Xiaomi, APC...',
        ],
        self::GRUPO_GERENCIA => [
            'titulo' => 'Gerencias y Áreas',
            'singular' => 'Gerencia',
            'descripcion' => 'Gerencias y departamentos institucionales asignables a los colaboradores.',
            'icono' => 'fa-building',
            'color_bg' => 'bg-purple-50',
            'color_text' => 'text-purple-700',
            'color_border' => 'border-purple-200',
            'soporta_especificaciones' => false,
            'soporta_serie_opcional' => false,
            'placeholder' => 'Ej. Gerencia de Operaciones, Gerencia Legal...',
        ],
        self::GRUPO_ESPACIO_COMUN => [
            'titulo' => 'Espacios y Áreas Comunes',
            'singular' => 'Espacio Común',
            'descripcion' => 'Pasillos, salas, recepción y espacios compartidos disponibles al asignar bienes.',
            'icono' => 'fa-door-open',
            'color_bg' => 'bg-teal-50',
            'color_text' => 'text-teal-700',
            'color_border' => 'border-teal-200',
            'soporta_especificaciones' => false,
            'soporta_serie_opcional' => false,
            'placeholder' => 'Ej. Pasillo Segundo Nivel, Sala de Capacitación...',
        ],
        self::GRUPO_PROVEEDOR => [
            'titulo' => 'Proveedores',
            'singular' => 'Proveedor',
            'descripcion' => 'Tiendas y proveedores disponibles al registrar facturas y garantías de bienes.',
            'icono' => 'fa-store',
            'color_bg' => 'bg-indigo-50',
            'color_text' => 'text-indigo-700',
            'color_border' => 'border-indigo-200',
            'soporta_especificaciones' => false,
            'soporta_serie_opcional' => false,
            'placeholder' => 'Ej. Jetstereo, Sycom, Acosa, Office Depot...',
        ],
    ];

    protected $table = 'catalogos_sistema';

    protected $fillable = [
        'grupo',
        'nombre',
        'clave_normalizada',
        'activo',
        'meta',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'meta' => 'array',
    ];

    public static function esGrupoValido(string $grupo): bool
    {
        return array_key_exists($grupo, self::GRUPOS);
    }

    public static function normalizarNombre(string $valor): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $valor));
    }

    public static function normalizarClave(string $valor): string
    {
        return Str::lower(Str::ascii(self::normalizarNombre($valor)));
    }

    public static function generarClaveEspecificacion(string $etiqueta): string
    {
        $slug = Str::slug(self::normalizarNombre($etiqueta), '_');
        $slug = preg_replace('/[^a-z0-9_]/', '', $slug) ?? '';

        return $slug !== '' ? Str::limit($slug, 48, '') : 'campo_'.substr(md5($etiqueta), 0, 8);
    }

    /**
     * Devuelve los nombres activos de un grupo desde la BD, o null si la tabla no está disponible.
     *
     * @return array<int, string>|null
     */
    public static function activosPorGrupo(string $grupo): ?array
    {
        try {
            if (! Schema::hasTable('catalogos_sistema')) {
                return null;
            }

            return self::query()
                ->where('grupo', $grupo)
                ->where('activo', true)
                ->orderBy('nombre')
                ->pluck('nombre')
                ->all();
        } catch (\Throwable $e) {
            if (app()->bound('log')) {
                Log::warning("No se pudo leer catalogos_sistema para grupo {$grupo}.", ['error' => $e->getMessage()]);
            }

            return null;
        }
    }

    /**
     * Devuelve un mapa de claves normalizadas inactivas para un grupo (para no re-inyectarlas desde registros históricos).
     *
     * @return array<string, true>
     */
    public static function clavesInactivasPorGrupo(string $grupo): array
    {
        try {
            if (! Schema::hasTable('catalogos_sistema')) {
                return [];
            }

            $claves = self::query()
                ->where('grupo', $grupo)
                ->where('activo', false)
                ->pluck('clave_normalizada');

            $mapa = [];
            foreach ($claves as $clave) {
                $mapa[(string) $clave] = true;
            }

            return $mapa;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Registra un valor en el catálogo si aún no existe (cuando se crea al vuelo desde un formulario).
     */
    public static function registrarSiNoExiste(string $grupo, string $nombre, array $meta = []): void
    {
        $limpio = self::normalizarNombre($nombre);
        if ($limpio === '' || ! self::esGrupoValido($grupo)) {
            return;
        }

        try {
            if (! Schema::hasTable('catalogos_sistema')) {
                return;
            }

            $clave = self::normalizarClave($limpio);
            $ahora = now();

            DB::table('catalogos_sistema')->insertOrIgnore([
                'grupo' => $grupo,
                'nombre' => $limpio,
                'clave_normalizada' => $clave,
                'activo' => true,
                'meta' => ! empty($meta) ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        } catch (\Throwable $e) {
            if (app()->bound('log')) {
                Log::warning('No se pudo sincronizar catálogo al vuelo.', [
                    'grupo' => $grupo,
                    'nombre' => $limpio,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Devuelve el mapa de especificaciones dinámicas definidas por tipo:
     * ['Celular' => [['clave' => 'imei', 'etiqueta' => 'IMEI', 'placeholder' => '...'], ...]]
     *
     * @return array<string, array<int, array{clave: string, etiqueta: string, placeholder: string}>>
     */
    public static function especificacionesPorTipo(string $grupo): array
    {
        try {
            if (! Schema::hasTable('catalogos_sistema')) {
                return [];
            }

            $registros = self::query()
                ->where('grupo', $grupo)
                ->whereNotNull('meta')
                ->get(['nombre', 'meta']);

            $mapa = [];
            foreach ($registros as $row) {
                $specs = $row->meta['especificaciones'] ?? [];
                if (! is_array($specs) || empty($specs)) {
                    continue;
                }

                $limpias = [];
                foreach ($specs as $sp) {
                    $etiqueta = self::normalizarNombre((string) ($sp['etiqueta'] ?? ''));
                    $clave = (string) ($sp['clave'] ?? '');
                    if ($etiqueta === '' || $clave === '') {
                        continue;
                    }
                    $limpias[] = [
                        'clave' => $clave,
                        'etiqueta' => $etiqueta,
                        'placeholder' => self::normalizarNombre((string) ($sp['placeholder'] ?? '')),
                    ];
                }

                if (! empty($limpias)) {
                    $mapa[$row->nombre] = $limpias;
                }
            }

            return $mapa;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Devuelve un mapa global clave => etiqueta legible de todas las especificaciones dinámicas de un grupo.
     *
     * @return array<string, string>
     */
    public static function etiquetasEspecificaciones(string $grupo): array
    {
        $etiquetas = [];
        foreach (self::especificacionesPorTipo($grupo) as $campos) {
            foreach ($campos as $campo) {
                $etiquetas[$campo['clave']] = $campo['etiqueta'];
            }
        }

        return $etiquetas;
    }

    /**
     * Devuelve la lista de tipos de dispositivo marcados con serie opcional en catálogo.
     *
     * @return array<int, string>
     */
    public static function tiposSerieOpcional(): array
    {
        $base = Dispositivo::TIPOS_SERIE_OPCIONAL;

        try {
            if (! Schema::hasTable('catalogos_sistema')) {
                return $base;
            }

            $registros = self::query()
                ->where('grupo', self::GRUPO_TIPO_DISPOSITIVO)
                ->get(['nombre', 'meta']);

            $resultado = [];
            foreach ($registros as $row) {
                if (! empty($row->meta['serie_opcional'])) {
                    $resultado[] = $row->nombre;
                }
            }

            return array_values(array_unique(array_merge($base, $resultado)));
        } catch (\Throwable) {
            return $base;
        }
    }

    /**
     * Lista de especificaciones configuradas en este ítem de catálogo.
     *
     * @return array<int, array{clave: string, etiqueta: string, placeholder: string}>
     */
    public function getEspecificacionesConfigAttribute(): array
    {
        $specs = $this->meta['especificaciones'] ?? [];
        if (! is_array($specs)) {
            return [];
        }

        return array_values(array_filter(array_map(function ($sp): ?array {
            $etiqueta = self::normalizarNombre((string) ($sp['etiqueta'] ?? ''));
            $clave = (string) ($sp['clave'] ?? '');
            if ($etiqueta === '' || $clave === '') {
                return null;
            }

            return [
                'clave' => $clave,
                'etiqueta' => $etiqueta,
                'placeholder' => self::normalizarNombre((string) ($sp['placeholder'] ?? '')),
            ];
        }, $specs)));
    }

    /**
     * Devuelve las etiquetas de especificaciones base integradas por el sistema para un tipo de dispositivo.
     *
     * @return array<int, string>
     */
    public static function especificacionesBaseDeTipo(string $grupo, string $nombreTipo): array
    {
        if ($grupo !== self::GRUPO_TIPO_DISPOSITIVO) {
            return [];
        }

        return match (Dispositivo::obtenerCategoriaHardware($nombreTipo)) {
            'computadora' => ['Procesador (CPU)', 'Memoria RAM', 'Almacenamiento Principal', 'Sistema Operativo'],
            'red' => ['Cantidad de Puertos', 'Velocidad de Enlace', 'Soporte PoE', 'Gestión / Administración'],
            'pantalla' => ['Tamaño de Pantalla', 'Conectores / Puertos de Video'],
            'impresion' => ['Tecnología de Impresión', 'Conectividad'],
            'ups' => ['Capacidad de Carga'],
            default => [],
        };
    }

    /**
     * Cuenta cuántos registros históricos o activos en el sistema utilizan este ítem del catálogo.
     */
    public function contarUsos(): int
    {
        return match ($this->grupo) {
            self::GRUPO_TIPO_DISPOSITIVO => Dispositivo::withTrashed()->where('tipo', $this->nombre)->count(),
            self::GRUPO_TIPO_MOBILIARIO => Mobiliario::withTrashed()->where('tipo', $this->nombre)->count(),
            self::GRUPO_MARCA => Dispositivo::withTrashed()->where('marca', $this->nombre)->count(),
            self::GRUPO_GERENCIA => Empleado::withTrashed()->where('gerencia', $this->nombre)->count(),
            self::GRUPO_ESPACIO_COMUN => Asignacion::withTrashed()->where('es_area_comun', true)->where('area', $this->nombre)->count(),
            self::GRUPO_PROVEEDOR => DocumentoGarantia::where('proveedor', $this->nombre)->count(),
            default => 0,
        };
    }
}
