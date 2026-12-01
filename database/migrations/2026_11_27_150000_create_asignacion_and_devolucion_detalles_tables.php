<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabla de detalles de asignación (Bienes individuales dentro de un acta)
        Schema::create('asignacion_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asignacion_id')->constrained('asignacions')->cascadeOnDelete();
            $table->string('tipo', 50); // dispositivo, mobiliario
            $table->foreignId('dispositivo_id')->nullable()->constrained('dispositivos')->nullOnDelete();
            $table->foreignId('mobiliario_id')->nullable()->constrained('mobiliarios')->nullOnDelete();
            $table->string('estado_entregado', 100)->nullable();
            $table->string('estado_custodia', 50)->default('en_custodia'); // en_custodia, devuelto
            $table->timestamps();
            $table->softDeletes();

            $table->index(['asignacion_id', 'estado_custodia']);
            $table->index(['tipo', 'dispositivo_id']);
            $table->index(['tipo', 'mobiliario_id']);
        });

        // 2. Tabla de detalles de devolución (Bienes devueltos con su estado individual)
        Schema::create('devolucion_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devolucion_id')->constrained('devoluciones')->cascadeOnDelete();
            $table->foreignId('asignacion_detalle_id')->constrained('asignacion_detalles')->cascadeOnDelete();
            $table->string('tipo', 50); // dispositivo, mobiliario
            $table->foreignId('dispositivo_id')->nullable()->constrained('dispositivos')->nullOnDelete();
            $table->foreignId('mobiliario_id')->nullable()->constrained('mobiliarios')->nullOnDelete();
            $table->string('estado_devuelto', 100);
            $table->string('estado_anterior', 100)->nullable();
            $table->string('destino', 50)->default('bodega'); // bodega, taller, baja
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['devolucion_id', 'destino']);
        });

        // 3. Permitir múltiples devoluciones (parciales) para una misma asignación e id_referencia nullable
        try {
            DB::statement('ALTER TABLE asignacions MODIFY COLUMN id_referencia BIGINT UNSIGNED NULL');
        } catch (\Throwable) {}

        try {
            Schema::table('devoluciones', function (Blueprint $table) {
                $table->dropIndex('uq_devoluciones_active_asignacion');
            });
        } catch (\Throwable) {}

        if (Schema::hasColumn('devoluciones', 'active_asignacion_id')) {
            try {
                Schema::table('devoluciones', function (Blueprint $table) {
                    $table->dropColumn('active_asignacion_id');
                });
            } catch (\Throwable) {}
        }

        // 4. Migración de datos existentes: transformar asignaciones 1-a-1 en maestro-detalle
        $asignaciones = DB::table('asignacions')->get();
        foreach ($asignaciones as $asig) {
            $dispId = $asig->tipo === 'dispositivo' ? ($asig->dispositivo_id ?: $asig->id_referencia) : null;
            $mobId = $asig->tipo === 'mobiliario' ? ($asig->mobiliario_id ?: $asig->id_referencia) : null;

            // Determinar si ya tiene devolución activa registrada
            $tieneDevolucion = DB::table('devoluciones')
                ->where('asignacion_id', $asig->id)
                ->whereNull('deleted_at')
                ->exists();

            $detalleId = DB::table('asignacion_detalles')->insertGetId([
                'asignacion_id' => $asig->id,
                'tipo' => $asig->tipo ?: 'dispositivo',
                'dispositivo_id' => $dispId,
                'mobiliario_id' => $mobId,
                'estado_entregado' => 'Usado / Segunda mano',
                'estado_custodia' => $tieneDevolucion ? 'devuelto' : 'en_custodia',
                'created_at' => $asig->created_at ?: now(),
                'updated_at' => $asig->updated_at ?: now(),
                'deleted_at' => $asig->deleted_at,
            ]);

            // Migrar devoluciones asociadas
            $devolucionesAsig = DB::table('devoluciones')->where('asignacion_id', $asig->id)->get();
            foreach ($devolucionesAsig as $dev) {
                $destino = 'bodega';
                if ($dev->estado_devuelto === 'Dañado / Defectuoso') {
                    $destino = 'baja';
                } elseif ($dev->estado_devuelto === 'En reparación / En revisión') {
                    $destino = 'taller';
                }

                DB::table('devolucion_detalles')->insert([
                    'devolucion_id' => $dev->id,
                    'asignacion_detalle_id' => $detalleId,
                    'tipo' => $asig->tipo ?: 'dispositivo',
                    'dispositivo_id' => $dispId,
                    'mobiliario_id' => $mobId,
                    'estado_devuelto' => $dev->estado_devuelto,
                    'estado_anterior' => $dev->estado_anterior,
                    'destino' => $destino,
                    'observaciones' => $dev->observaciones,
                    'created_at' => $dev->created_at ?: now(),
                    'updated_at' => $dev->updated_at ?: now(),
                    'deleted_at' => $dev->deleted_at,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devolucion_detalles');
        Schema::dropIfExists('asignacion_detalles');

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE devoluciones ADD COLUMN active_asignacion_id BIGINT GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN asignacion_id ELSE NULL END) VIRTUAL, ADD UNIQUE KEY uq_devoluciones_active_asignacion (active_asignacion_id)');
        }
    }
};
