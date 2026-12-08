<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mantenimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->string('tipo', 20);
            $table->string('estado', 20)->default('programado');
            $table->date('programado_para');
            $table->date('realizado_en')->nullable();
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->string('tecnico')->nullable();
            $table->decimal('costo', 14, 2)->nullable();
            $table->text('descripcion')->nullable();
            $table->text('diagnostico')->nullable();
            $table->text('solucion')->nullable();
            $table->date('siguiente_mantenimiento')->nullable();
            // Estatus del activo antes de iniciar el mantenimiento, para
            // restaurarlo al completarlo o cancelarlo.
            $table->string('estado_previo', 30)->nullable();
            $table->timestamp('iniciado_en')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estado', 'programado_para']);
            $table->index('asset_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenimientos');
    }
};
