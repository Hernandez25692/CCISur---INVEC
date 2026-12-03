<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('documentos_garantia')) {
            Schema::create('documentos_garantia', function (Blueprint $table) {
                $table->id();
                $table->string('proveedor', 150);
                $table->string('codigo_factura', 100);
                $table->date('fecha_vencimiento');
                $table->string('ruta_pdf', 255);
                $table->string('nombre_original_pdf', 255);
                $table->foreignId('creado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('actualizado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('codigo_factura', 'idx_doc_garantia_codigo');
                $table->index('proveedor', 'idx_doc_garantia_proveedor');
                $table->index('fecha_vencimiento', 'idx_doc_garantia_vencimiento');
            });
        }

        foreach (['dispositivos', 'mobiliarios'] as $tabla) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                if (! Schema::hasColumn($tabla, 'creado_por_user_id')) {
                    $table->foreignId('creado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn($tabla, 'documento_garantia_id')) {
                    $table->foreignId('documento_garantia_id')->nullable()->constrained('documentos_garantia')->nullOnDelete();
                }
                if (! Schema::hasColumn($tabla, 'garantia_registrada_por_user_id')) {
                    $table->foreignId('garantia_registrada_por_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn($tabla, 'garantia_registrada_at')) {
                    $table->timestamp('garantia_registrada_at')->nullable();
                }
                if (! Schema::hasColumn($tabla, 'garantia_actualizada_por_user_id')) {
                    $table->foreignId('garantia_actualizada_por_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn($tabla, 'garantia_actualizada_at')) {
                    $table->timestamp('garantia_actualizada_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['dispositivos', 'mobiliarios'] as $tabla) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                foreach (['garantia_actualizada_por_user_id', 'garantia_registrada_por_user_id', 'documento_garantia_id', 'creado_por_user_id'] as $fkCol) {
                    if (Schema::hasColumn($tabla, $fkCol)) {
                        $table->dropConstrainedForeignId($fkCol);
                    }
                }
                foreach (['garantia_actualizada_at', 'garantia_registrada_at'] as $tsCol) {
                    if (Schema::hasColumn($tabla, $tsCol)) {
                        $table->dropColumn($tsCol);
                    }
                }
            });
        }

        Schema::dropIfExists('documentos_garantia');
    }
};
