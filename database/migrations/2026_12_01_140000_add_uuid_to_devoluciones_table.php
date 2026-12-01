<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('devoluciones', 'uuid')) {
            Schema::table('devoluciones', function (Blueprint $table): void {
                $table->string('uuid', 36)->nullable()->unique()->after('id');
            });
        }

        // Rellenar UUID en devoluciones existentes
        DB::table('devoluciones')
            ->whereNull('uuid')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('devoluciones')
                        ->where('id', $row->id)
                        ->update(['uuid' => Str::uuid()->toString()]);
                }
            });

        // Asegurar que todas las asignaciones existentes también tengan UUID
        if (Schema::hasColumn('asignacions', 'uuid')) {
            DB::table('asignacions')
                ->whereNull('uuid')
                ->orderBy('id')
                ->chunkById(200, function ($rows): void {
                    foreach ($rows as $row) {
                        DB::table('asignacions')
                            ->where('id', $row->id)
                            ->update(['uuid' => Str::uuid()->toString()]);
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('devoluciones', 'uuid')) {
            Schema::table('devoluciones', function (Blueprint $table): void {
                $table->dropUnique(['uuid']);
                $table->dropColumn('uuid');
            });
        }
    }
};
