<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ronda_activos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ronda_id')->constrained('rondas')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            // false = el activo no estaba en el alcance, pero se encontró en la ronda.
            $table->boolean('esperado')->default(true);
            $table->string('estado', 20)->default('pendiente');
            $table->string('condicion', 20)->nullable();
            $table->string('comentario', 1000)->nullable();
            $table->dateTime('escaneado_en')->nullable();
            $table->foreignId('escaneado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->decimal('precision_m', 8, 1)->nullable();
            $table->timestamps();

            $table->unique(['ronda_id', 'asset_id'], 'ronda_activos_ronda_asset_unique');
            $table->index(['ronda_id', 'estado'], 'ronda_activos_ronda_estado_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ronda_activos');
    }
};
