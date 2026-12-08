<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rondas', function (Blueprint $table) {
            $table->id();
            // Se asigna justo después del insert (RON-000001) a partir del id.
            $table->string('folio', 20)->nullable()->unique();
            $table->string('nombre');
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('responsable_id')->constrained('users')->restrictOnDelete();
            $table->date('programada_para');
            $table->time('hora_inicio_programada')->nullable();
            $table->date('fecha_limite')->nullable();
            $table->string('estado', 20)->default('programada');
            $table->dateTime('iniciada_en')->nullable();
            $table->dateTime('completada_en')->nullable();
            $table->dateTime('cancelada_en')->nullable();
            $table->string('motivo_cancelacion', 500)->nullable();
            $table->text('notas')->nullable();
            $table->string('recurrencia', 20)->default('ninguna');
            $table->foreignId('ronda_origen_id')->nullable()->constrained('rondas')->nullOnDelete();
            $table->json('alcance')->nullable();
            $table->unsignedInteger('total_esperados')->default(0);
            $table->unsignedInteger('total_escaneados')->default(0);
            $table->unsignedInteger('total_no_localizados')->default(0);
            $table->unsignedInteger('total_fuera_de_ruta')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estado', 'programada_para'], 'rondas_estado_programada_idx');
            $table->index(['responsable_id', 'programada_para'], 'rondas_responsable_programada_idx');
            $table->index(['branch_id', 'programada_para'], 'rondas_branch_programada_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rondas');
    }
};
