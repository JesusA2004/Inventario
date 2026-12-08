<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bitácora inmutable: cada lectura (o marca manual) queda registrada con
     * quién, qué, cuándo y dónde, aunque haya sido duplicada o no reconocida.
     */
    public function up(): void
    {
        Schema::create('ronda_escaneos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ronda_id')->constrained('rondas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('valor_leido', 500)->nullable();
            $table->string('resultado', 30);
            $table->string('origen', 10)->default('camara');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->decimal('precision_m', 8, 1)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['ronda_id', 'created_at'], 'ronda_escaneos_ronda_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ronda_escaneos');
    }
};
