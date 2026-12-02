<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertas_reactivacion_silenciadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo_entidad', 32);
            $table->unsignedBigInteger('entidad_id');
            $table->timestamp('fecha_baja');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'tipo_entidad', 'entidad_id', 'fecha_baja'], 'uq_alerta_reactivacion_silenciada');
            $table->index(['user_id', 'tipo_entidad'], 'idx_alerta_reactivacion_user_tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas_reactivacion_silenciadas');
    }
};
