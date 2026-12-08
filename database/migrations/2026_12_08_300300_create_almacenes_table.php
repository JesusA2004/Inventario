<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('almacenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            // Una sucursal puede funcionar como bodega; es opcional porque
            // también existen almacenes que no son una sucursal formal.
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nombre');
            $table->string('clave', 30);
            $table->string('ubicacion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'clave'], 'almacenes_company_clave_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('almacenes');
    }
};
