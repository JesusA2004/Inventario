<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('existencias_consumible', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumible_id')->constrained('consumibles')->restrictOnDelete();
            $table->foreignId('almacen_id')->constrained('almacenes')->restrictOnDelete();
            $table->decimal('cantidad', 14, 3)->default(0);
            $table->timestamps();

            $table->unique(['consumible_id', 'almacen_id'], 'existencias_consumible_almacen_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('existencias_consumible');
    }
};
