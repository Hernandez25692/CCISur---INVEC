<?php

use App\Models\Asignacion;
use App\Models\Dispositivo;
use App\Models\Empleado;
use App\Models\Mobiliario;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('catalogos_sistema')) {
            Schema::create('catalogos_sistema', function (Blueprint $table) {
                $table->id();
                $table->string('grupo', 40);
                $table->string('nombre', 150);
                $table->string('clave_normalizada', 160);
                $table->boolean('activo')->default(true);
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->unique(['grupo', 'clave_normalizada'], 'uq_catalogo_grupo_clave');
                $table->index(['grupo', 'activo'], 'idx_catalogo_grupo_activo');
            });
        }

        if (Schema::hasTable('mobiliarios') && ! Schema::hasColumn('mobiliarios', 'especificaciones')) {
            Schema::table('mobiliarios', function (Blueprint $table) {
                $table->json('especificaciones')->nullable()->after('disponibilidad');
            });
        }

        $this->poblarCatalogosIniciales();
    }

    public function down(): void
    {
        if (Schema::hasTable('mobiliarios') && Schema::hasColumn('mobiliarios', 'especificaciones')) {
            Schema::table('mobiliarios', function (Blueprint $table) {
                $table->dropColumn('especificaciones');
            });
        }

        Schema::dropIfExists('catalogos_sistema');
    }

    private function poblarCatalogosIniciales(): void
    {
        $ahora = now();
        $filas = [];
        $vistos = [];

        $agregar = function (string $grupo, string $nombre, ?array $meta = null) use (&$filas, &$vistos, $ahora): void {
            $limpio = trim((string) preg_replace('/\s+/', ' ', $nombre));
            if ($limpio === '') {
                return;
            }
            $clave = Str::lower(Str::ascii($limpio));
            $idUnico = "{$grupo}|{$clave}";
            if (isset($vistos[$idUnico])) {
                return;
            }
            $vistos[$idUnico] = true;

            $filas[] = [
                'grupo' => $grupo,
                'nombre' => $limpio,
                'clave_normalizada' => $clave,
                'activo' => true,
                'meta' => $meta !== null ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        };

        // 1. Tipos de Dispositivo (base + existentes en BD)
        foreach (Dispositivo::TIPOS as $tipo) {
            $agregar('tipo_dispositivo', $tipo, [
                'serie_opcional' => in_array($tipo, Dispositivo::TIPOS_SERIE_OPCIONAL, true),
                'especificaciones' => [],
            ]);
        }
        if (Schema::hasTable('dispositivos')) {
            foreach (DB::table('dispositivos')->whereNotNull('tipo')->where('tipo', '!=', '')->distinct()->pluck('tipo') as $tipoDb) {
                $agregar('tipo_dispositivo', (string) $tipoDb, [
                    'serie_opcional' => in_array((string) $tipoDb, Dispositivo::TIPOS_SERIE_OPCIONAL, true),
                    'especificaciones' => [],
                ]);
            }
        }

        // 2. Tipos de Mobiliario (base + existentes en BD)
        foreach (Mobiliario::TIPOS as $tipo) {
            $agregar('tipo_mobiliario', $tipo, ['especificaciones' => []]);
        }
        if (Schema::hasTable('mobiliarios')) {
            foreach (DB::table('mobiliarios')->whereNotNull('tipo')->where('tipo', '!=', '')->distinct()->pluck('tipo') as $tipoDb) {
                $agregar('tipo_mobiliario', (string) $tipoDb, ['especificaciones' => []]);
            }
        }

        // 3. Marcas de Dispositivos (base + existentes en BD)
        foreach (Dispositivo::MARCAS_COMUNES as $marca) {
            $agregar('marca', $marca);
        }
        if (Schema::hasTable('dispositivos')) {
            foreach (DB::table('dispositivos')->whereNotNull('marca')->where('marca', '!=', '')->distinct()->pluck('marca') as $marcaDb) {
                $agregar('marca', (string) $marcaDb);
            }
        }

        // 4. Gerencias (base + existentes en BD)
        foreach (Empleado::GERENCIAS as $gerencia) {
            $agregar('gerencia', $gerencia);
        }
        if (Schema::hasTable('empleados')) {
            foreach (DB::table('empleados')->whereNotNull('gerencia')->where('gerencia', '!=', '')->distinct()->pluck('gerencia') as $gerDb) {
                $agregar('gerencia', (string) $gerDb);
            }
        }

        // 5. Espacios Comunes (base + existentes en BD)
        foreach (Asignacion::ESPACIOS_COMUNES_BASE as $espacio) {
            $agregar('espacio_comun', $espacio);
        }
        if (Schema::hasTable('asignacions')) {
            $espaciosDb = DB::table('asignacions')
                ->where('es_area_comun', true)
                ->whereNotNull('area')
                ->where('area', '!=', '')
                ->distinct()
                ->pluck('area');
            foreach ($espaciosDb as $espDb) {
                $agregar('espacio_comun', (string) $espDb);
            }
        }

        if (! empty($filas)) {
            foreach (array_chunk($filas, 100) as $lote) {
                DB::table('catalogos_sistema')->insertOrIgnore($lote);
            }
        }
    }
};
