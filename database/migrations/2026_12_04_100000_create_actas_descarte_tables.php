<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('firmantes_acta_descarte')) {
            Schema::create('firmantes_acta_descarte', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('orden')->unique();
                $table->string('nombre', 150);
                $table->string('cargo', 150);
                $table->foreignId('actualizado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            $ahora = now();
            DB::table('firmantes_acta_descarte')->insert([
                [
                    'orden' => 1,
                    'nombre' => 'Lic. Sindy Mendieta',
                    'cargo' => 'Autorizado por / GSEA',
                    'actualizado_por_user_id' => null,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ],
                [
                    'orden' => 2,
                    'nombre' => 'Lic. Sayda Galo',
                    'cargo' => 'Administración / Contabilidad',
                    'actualizado_por_user_id' => null,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ],
                [
                    'orden' => 3,
                    'nombre' => 'Ing. José Hernandez',
                    'cargo' => 'Revisado por / Encargado IT',
                    'actualizado_por_user_id' => null,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ],
            ]);
        }

        if (! Schema::hasTable('actas_descarte')) {
            Schema::create('actas_descarte', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('ciudad', 100)->default('Choluteca');
                $table->date('fecha_acta');
                $table->string('tipo_contenido', 20)->default('dispositivos'); // dispositivos | mobiliario | mixto
                $table->text('motivo');
                $table->text('disposiciones')->nullable();

                // Snapshot histórico de los 3 firmantes al momento de emitir el acta
                $table->string('firmante_1_nombre', 150);
                $table->string('firmante_1_cargo', 150);
                $table->string('firmante_2_nombre', 150);
                $table->string('firmante_2_cargo', 150);
                $table->string('firmante_3_nombre', 150);
                $table->string('firmante_3_cargo', 150);

                $table->string('estado', 20)->default('activa'); // activa | anulada
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

                // Copia escaneada firmada (opcional, almacenamiento privado) + auditoría de reemplazo
                $table->string('ruta_pdf_firmado', 255)->nullable();
                $table->string('nombre_original_pdf_firmado', 255)->nullable();
                $table->foreignId('pdf_firmado_subido_por_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('pdf_firmado_subido_at')->nullable();
                $table->foreignId('pdf_firmado_actualizado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('pdf_firmado_actualizado_at')->nullable();
                $table->text('pdf_firmado_motivo_cambio')->nullable();

                // Trazabilidad de anulación (permanente, no reactivable)
                $table->foreignId('anulada_por_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('anulada_at')->nullable();
                $table->text('motivo_anulacion')->nullable();

                $table->timestamps();

                $table->index('estado', 'idx_actas_descarte_estado');
                $table->index('fecha_acta', 'idx_actas_descarte_fecha');
                $table->index('tipo_contenido', 'idx_actas_descarte_tipo');
            });
        }

        if (! Schema::hasTable('acta_descarte_detalles')) {
            Schema::create('acta_descarte_detalles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('acta_descarte_id')->constrained('actas_descarte')->cascadeOnDelete();
                $table->foreignId('dispositivo_id')->nullable()->constrained('dispositivos')->nullOnDelete();
                $table->foreignId('mobiliario_id')->nullable()->constrained('mobiliarios')->nullOnDelete();
                $table->string('observacion', 255)->nullable();
                $table->timestamps();

                $table->index(['acta_descarte_id', 'dispositivo_id'], 'idx_add_acta_disp');
                $table->index(['acta_descarte_id', 'mobiliario_id'], 'idx_add_acta_mob');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('acta_descarte_detalles');
        Schema::dropIfExists('actas_descarte');
        Schema::dropIfExists('firmantes_acta_descarte');
    }
};
