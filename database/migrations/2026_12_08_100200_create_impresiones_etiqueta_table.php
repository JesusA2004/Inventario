<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impresiones_etiqueta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('plantilla_etiqueta_id')->nullable()->constrained('plantillas_etiqueta')->nullOnDelete();
            // Copia de la plantilla tal como se imprimió: permite reimprimir
            // idéntico aunque la plantilla se edite o se elimine después.
            $table->json('plantilla_snapshot');
            $table->string('formato', 10); // pdf | html | svg | zpl
            $table->string('modo', 10)->default('hoja'); // hoja | etiqueta
            $table->unsignedInteger('cantidad');
            $table->unsignedSmallInteger('copias')->default(1);
            $table->json('activos'); // public_id de cada activo
            $table->unsignedSmallInteger('posicion_inicial')->default(1);
            $table->string('motivo', 500)->nullable();
            $table->foreignId('reimpresion_de_id')->nullable()->constrained('impresiones_etiqueta')->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impresiones_etiqueta');
    }
};
