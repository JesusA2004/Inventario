<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consumibles', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('sku', 50);
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->string('categoria', 100)->nullable();
            $table->string('unidad', 30)->default('pieza');
            $table->string('marca', 100)->nullable();
            $table->decimal('stock_minimo', 14, 3)->default(0);
            $table->decimal('stock_maximo', 14, 3)->nullable();
            $table->decimal('costo_promedio', 14, 4)->default(0);
            $table->boolean('activo')->default(true);
            $table->boolean('needs_label')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'sku'], 'consumibles_company_sku_unique');
            $table->index('categoria');
            $table->index('nombre');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumibles');
    }
};
