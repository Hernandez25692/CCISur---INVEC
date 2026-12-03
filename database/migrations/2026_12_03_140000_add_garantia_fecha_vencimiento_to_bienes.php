<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['dispositivos', 'mobiliarios'] as $tabla) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            if (! Schema::hasColumn($tabla, 'garantia_fecha_vencimiento')) {
                Schema::table($tabla, function (Blueprint $table) {
                    $table->date('garantia_fecha_vencimiento')->nullable()->after('documento_garantia_id');
                    $table->index('garantia_fecha_vencimiento', 'idx_'.$table->getTable().'_garantia_venc');
                });
            }

            // Backfill: copiar fecha de vencimiento actual de documentos_garantia a los bienes ya vinculados
            if (Schema::hasTable('documentos_garantia')) {
                DB::table($tabla)
                    ->join('documentos_garantia', "{$tabla}.documento_garantia_id", '=', 'documentos_garantia.id')
                    ->whereNull("{$tabla}.garantia_fecha_vencimiento")
                    ->update([
                        "{$tabla}.garantia_fecha_vencimiento" => DB::raw('documentos_garantia.fecha_vencimiento'),
                    ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['dispositivos', 'mobiliarios'] as $tabla) {
            if (! Schema::hasTable($tabla) || ! Schema::hasColumn($tabla, 'garantia_fecha_vencimiento')) {
                continue;
            }

            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                $table->dropIndex('idx_'.$tabla.'_garantia_venc');
                $table->dropColumn('garantia_fecha_vencimiento');
            });
        }
    }
};
