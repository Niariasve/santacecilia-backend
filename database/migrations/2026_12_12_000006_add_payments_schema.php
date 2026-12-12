<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    private const DEFAULTS = [
        'alicuota_valor' => '8500',
        'dia_generacion' => '1',
        'dia_vencimiento' => '15',
        'plazo_validacion_horas' => '48',
    ];

    public function up(): void
    {
        Schema::create('cargos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('villa_id')->constrained();
            $table->string('tipo', 16);
            $table->date('periodo');
            $table->string('concepto', 120)->nullable();
            $table->unsignedInteger('valor');
            // Orders payments (oldest first); a past month gets its own month.
            $table->timestamp('generado_en');
            $table->timestamp('vence_en');
            $table->string('estado', 12);
            $table->timestamp('pagado_en')->nullable();
            $table->index(['villa_id', 'generado_en']);
        });
        DB::statement("CREATE UNIQUE INDEX cargos_alicuota_unica ON cargos (villa_id, periodo) WHERE tipo = 'alicuota'");

        Schema::create('valores_villa', function (Blueprint $table): void {
            $table->foreignId('villa_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('valor');
        });

        Schema::create('cuentas_bancarias', function (Blueprint $table): void {
            $table->id();
            $table->string('banco', 60);
            $table->string('tipo', 20);
            $table->string('numero', 30);
            $table->string('titular', 120);
            $table->string('ruc', 13);
            $table->boolean('activa')->default(true);
        });

        Schema::create('pagos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('villa_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('tipo', 14);
            $table->string('ruta_comprobante');
            $table->char('huella', 64)->index();
            $table->string('estado', 12);
            $table->string('motivo', 1000)->nullable();
            $table->timestamp('enviado_en');
            // Frozen when sent: a new setting only applies to later payments (HU-AL-07).
            $table->unsignedSmallInteger('plazo_horas');
            $table->timestamp('decidido_en')->nullable();
            $table->foreignId('decidido_por')->nullable()->constrained('users');
        });

        Schema::create('cargos_pago', function (Blueprint $table): void {
            $table->foreignId('pago_id')->constrained('pagos')->cascadeOnDelete();
            $table->foreignId('cargo_id')->constrained('cargos');
            $table->primary(['pago_id', 'cargo_id']);
        });

        Schema::create('facturas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cargo_id')->unique()->constrained('cargos');
            $table->string('numero', 20);
            $table->date('fecha_emision');
            $table->string('ruta_pdf');
            $table->string('ruta_xml')->nullable();
            $table->foreignId('cargada_por')->constrained('users');
            $table->timestamp('cargada_en');
        });

        foreach (self::DEFAULTS as $clave => $valor) {
            DB::table('configuraciones')->insert(['clave' => $clave, 'valor' => $valor]);
        }
    }

    public function down(): void
    {
        foreach (['facturas', 'cargos_pago', 'pagos', 'cuentas_bancarias', 'valores_villa', 'cargos'] as $table) {
            Schema::dropIfExists($table);
        }
        DB::table('configuraciones')->whereIn('clave', array_keys(self::DEFAULTS))->delete();
    }
};
