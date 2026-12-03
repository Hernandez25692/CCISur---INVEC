<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('documentos_garantia') && Schema::hasColumn('documentos_garantia', 'fecha_vencimiento')) {
            Schema::table('documentos_garantia', function (Blueprint $table) {
                $table->date('fecha_vencimiento')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // No revertir a NOT NULL destructivamente para no fallar si ya existen facturas sin fecha base.
    }
};
