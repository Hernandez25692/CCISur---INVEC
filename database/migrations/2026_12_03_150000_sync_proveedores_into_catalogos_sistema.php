<?php

use App\Models\CatalogoSistema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('catalogos_sistema') || ! Schema::hasTable('documentos_garantia')) {
            return;
        }

        $proveedores = DB::table('documentos_garantia')
            ->whereNotNull('proveedor')
            ->where('proveedor', '!=', '')
            ->distinct()
            ->pluck('proveedor');

        $ahora = now();
        foreach ($proveedores as $raw) {
            $limpio = CatalogoSistema::normalizarNombre((string) $raw);
            if ($limpio === '') {
                continue;
            }

            DB::table('catalogos_sistema')->insertOrIgnore([
                'grupo' => CatalogoSistema::GRUPO_PROVEEDOR,
                'nombre' => $limpio,
                'clave_normalizada' => CatalogoSistema::normalizarClave($limpio),
                'activo' => true,
                'meta' => null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }

    public function down(): void
    {
        // No eliminar proveedores del catálogo al revertir para no perder registros creados manualmente.
    }
};
