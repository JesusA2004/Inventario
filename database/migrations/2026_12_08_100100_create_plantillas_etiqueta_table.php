<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plantillas_etiqueta', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('descripcion', 500)->nullable();
            $table->decimal('ancho_mm', 6, 2);
            $table->decimal('alto_mm', 6, 2);
            // Radio de las esquinas del troquel (sólo se usa para la vista previa y las guías).
            $table->decimal('radio_mm', 5, 2)->default(0);
            // Elementos, estilo del QR, fondo y borde. Ver LabelTemplateService::normalizeDiseno().
            $table->json('diseno');
            // Papel, márgenes, separaciones y retícula. Ver LabelTemplateService::normalizeHoja().
            $table->json('hoja');
            $table->boolean('es_predeterminada')->default(false);
            $table->boolean('activo')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['activo', 'nombre'], 'plantillas_etiqueta_activo_nombre_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plantillas_etiqueta');
    }
};
