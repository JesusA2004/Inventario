<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos financieros y de garantía del activo. Todos son opcionales: los
 * activos existentes siguen siendo válidos sin capturarlos, y la
 * depreciación solo se calcula cuando hay valor de adquisición y vida útil
 * (propia del activo o heredada de su tipo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->decimal('valor_adquisicion', 14, 2)->nullable();
            $table->string('moneda', 3)->default('MXN');
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->string('numero_factura', 100)->nullable();
            $table->date('garantia_hasta')->nullable();
            $table->unsignedSmallInteger('vida_util_meses')->nullable();
            $table->decimal('valor_residual', 14, 2)->nullable();
            $table->string('metodo_depreciacion', 30)->default('linea_recta');

            $table->index('garantia_hasta');
        });

        Schema::table('asset_types', function (Blueprint $table) {
            $table->unsignedSmallInteger('vida_util_meses')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('asset_types', function (Blueprint $table) {
            $table->dropColumn('vida_util_meses');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropIndex(['garantia_hasta']);
            $table->dropConstrainedForeignId('proveedor_id');
            $table->dropColumn([
                'valor_adquisicion', 'moneda', 'numero_factura', 'garantia_hasta',
                'vida_util_meses', 'valor_residual', 'metodo_depreciacion',
            ]);
        });
    }
};
