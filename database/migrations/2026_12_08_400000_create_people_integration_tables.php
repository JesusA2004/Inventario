<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Integración con Mr. Lana People: vínculo de empresas, sucursales y
 * colaboradores con sus IDs en People, bandeja de eventos salientes
 * (outbox con reintentos), bitácora de sincronizaciones y devoluciones de
 * activos generadas por bajas de personal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedBigInteger('people_empresa_id')->nullable()->unique();
            $table->timestamp('people_sincronizado_en')->nullable();
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->unsignedBigInteger('people_sucursal_id')->nullable()->unique();
            $table->timestamp('people_sincronizado_en')->nullable();
        });

        Schema::table('responsible_people', function (Blueprint $table) {
            $table->unsignedBigInteger('people_colaborador_id')->nullable()->unique();
            $table->string('numero_empleado', 30)->nullable()->index();
            $table->string('people_estatus', 30)->nullable();
            $table->date('fecha_baja')->nullable();
            $table->timestamp('people_actualizado_en')->nullable();
            $table->timestamp('people_sincronizado_en')->nullable();
        });

        Schema::create('integracion_estado', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 80)->unique();
            $table->json('valor')->nullable();
            $table->timestamps();
        });

        Schema::create('integracion_sincronizaciones', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 30); // completa | incremental | colaborador | prueba
            $table->string('origen', 30); // programada | manual | webhook | consola
            $table->string('estado', 20)->default('en_curso'); // en_curso | exitosa | con_avisos | fallida
            $table->json('resumen')->nullable();
            $table->json('avisos')->nullable();
            $table->text('error')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('iniciada_en');
            $table->timestamp('terminada_en')->nullable();
            $table->timestamps();
            $table->index(['tipo', 'iniciada_en']);
        });

        Schema::create('integracion_eventos_salida', function (Blueprint $table) {
            $table->id();
            $table->ulid('id_evento')->unique();
            $table->string('destino', 30)->default('people');
            $table->string('tipo', 30);
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('colaborador_id')->nullable();
            $table->json('payload');
            $table->string('estado', 20)->default('pendiente'); // pendiente | enviado | omitido | error | descartado
            $table->string('resultado', 30)->nullable(); // respuesta de People por evento
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->timestamp('proximo_intento_en')->nullable();
            $table->text('ultimo_error')->nullable();
            $table->timestamp('ocurrido_en');
            $table->timestamp('enviado_en')->nullable();
            $table->timestamps();
            $table->index(['destino', 'estado', 'proximo_intento_en'], 'ies_destino_estado_intento_idx');
        });

        Schema::create('integracion_webhooks_recibidos', function (Blueprint $table) {
            $table->id();
            $table->string('id_evento', 64)->unique();
            $table->string('evento', 60);
            $table->unsignedBigInteger('colaborador_id')->nullable();
            $table->json('payload');
            $table->string('estado', 20)->default('recibido'); // recibido | procesado | error
            $table->text('error')->nullable();
            $table->timestamp('procesado_en')->nullable();
            $table->timestamps();
        });

        Schema::create('devoluciones_por_baja', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->nullable()->unique();
            $table->foreignId('responsible_person_id')->constrained('responsible_people')->restrictOnDelete();
            $table->unsignedBigInteger('people_colaborador_id')->nullable()->index();
            $table->date('fecha_baja')->nullable();
            $table->string('origen', 20); // sincronizacion | webhook | manual
            $table->json('activos'); // snapshot: id, public_id, código, nombre, serie
            $table->json('prestamos')->nullable(); // préstamos abiertos al momento de la baja
            $table->string('estado', 20)->default('pendiente'); // pendiente | recibida | con_faltantes
            $table->json('recepcion')->nullable(); // por activo: recibido sí/no, condición, nota
            $table->text('notas')->nullable();
            $table->timestamp('detectada_en');
            $table->timestamp('recibida_en')->nullable();
            $table->foreignId('recibida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['estado', 'detectada_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devoluciones_por_baja');
        Schema::dropIfExists('integracion_webhooks_recibidos');
        Schema::dropIfExists('integracion_eventos_salida');
        Schema::dropIfExists('integracion_sincronizaciones');
        Schema::dropIfExists('integracion_estado');

        Schema::table('responsible_people', function (Blueprint $table) {
            $table->dropUnique(['people_colaborador_id']);
            $table->dropIndex(['numero_empleado']);
            $table->dropColumn(['people_colaborador_id', 'numero_empleado', 'people_estatus', 'fecha_baja', 'people_actualizado_en', 'people_sincronizado_en']);
        });
        Schema::table('branches', function (Blueprint $table) {
            $table->dropUnique(['people_sucursal_id']);
            $table->dropColumn(['people_sucursal_id', 'people_sincronizado_en']);
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->dropUnique(['people_empresa_id']);
            $table->dropColumn(['people_empresa_id', 'people_sincronizado_en']);
        });
    }
};
