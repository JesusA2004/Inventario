<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kardex de consumibles. Los movimientos son inmutables: no tienen
 * updated_at ni se borran; una corrección se registra como un ajuste con
 * motivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_consumible', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumible_id')->constrained('consumibles')->restrictOnDelete();
            $table->foreignId('almacen_id')->constrained('almacenes')->restrictOnDelete();
            $table->string('tipo', 30);
            $table->decimal('cantidad', 14, 3);
            $table->decimal('costo_unitario', 14, 4)->nullable();
            $table->decimal('saldo_resultante', 14, 3);
            $table->string('referencia', 100)->nullable();
            $table->foreignId('responsable_id')->nullable()->constrained('responsible_people')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->text('motivo')->nullable();
            $table->uuid('transferencia_uuid')->nullable();
            $table->string('clave_idempotencia', 100)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['consumible_id', 'created_at']);
            $table->index(['almacen_id', 'created_at']);
            $table->index('tipo');
            $table->index('transferencia_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_consumible');
    }
};
