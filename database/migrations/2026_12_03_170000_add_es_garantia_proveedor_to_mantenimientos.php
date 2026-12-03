<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['mantenimientos_dispositivos', 'mantenimientos_mobiliarios'] as $tabla) {
            if (Schema::hasTable($tabla) && ! Schema::hasColumn($tabla, 'es_garantia_proveedor')) {
                Schema::table($tabla, function (Blueprint $table) {
                    $table->boolean('es_garantia_proveedor')->default(false)->after('estado');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['mantenimientos_dispositivos', 'mantenimientos_mobiliarios'] as $tabla) {
            if (Schema::hasTable($tabla) && Schema::hasColumn($tabla, 'es_garantia_proveedor')) {
                Schema::table($tabla, function (Blueprint $table) {
                    $table->dropColumn('es_garantia_proveedor');
                });
            }
        }
    }
};
