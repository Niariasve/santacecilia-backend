<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('categorias_reclamo', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->string('descripcion', 160)->nullable();
            $table->string('clave', 40)->nullable();
            $table->unsignedSmallInteger('plazo_horas');
            $table->boolean('activa')->default(true);
        });

        Schema::create('reclamos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('villa_id')->constrained();
            $table->foreignId('categoria_id')->constrained('categorias_reclamo');
            $table->string('asunto', 80);
            $table->string('descripcion', 1000);
            $table->boolean('en_area_comun');
            $table->string('referencia', 120)->nullable();
            $table->string('estado', 12);
            $table->string('prioridad', 8)->nullable();
            // Copied from the category so later changes apply only to new claims.
            $table->unsignedSmallInteger('plazo_horas');
            $table->timestamp('vence_en');
            $table->timestamp('pausado_en')->nullable();
            $table->string('respuesta', 1000)->nullable();
            $table->string('ruta_evidencia')->nullable();
            $table->unsignedTinyInteger('calificacion')->nullable();
            $table->string('comentario_calificacion', 500)->nullable();
            $table->timestamp('creado_en');
            $table->index(['user_id', 'villa_id']);
            $table->index(['estado', 'vence_en']);
        });

        Schema::create('fotos_reclamo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reclamo_id')->constrained('reclamos')->cascadeOnDelete();
            $table->string('ruta');
            $table->unsignedTinyInteger('orden');
        });

        Schema::create('eventos_reclamo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reclamo_id')->constrained('reclamos')->cascadeOnDelete();
            $table->string('estado', 12);
            $table->string('detalle', 1000)->nullable();
            $table->foreignId('actor_id')->constrained('users');
            $table->timestamp('creado_en');
        });

        Schema::create('mensajes_reclamo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reclamo_id')->constrained('reclamos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->boolean('de_administracion')->default(false);
            $table->string('texto', 1000);
            $table->timestamp('creado_en');
        });

        Schema::create('configuraciones', function (Blueprint $table): void {
            $table->string('clave', 60)->primary();
            $table->string('valor', 500);
        });

        DB::table('categorias_reclamo')->insert(array_map(
            fn (array $row): array => array_combine(['nombre', 'descripcion', 'clave', 'plazo_horas'], $row),
            [
                ['Alumbrado', 'Postes y luminarias de calles y parques', 'alumbrado', 48],
                ['Agua', 'Fugas, presión y cisterna', 'agua', 24],
                ['Áreas verdes', 'Parques, jardines y poda', 'areas_verdes', 72],
                ['Infraestructura', 'Calles, veredas, cerramiento y portones', 'infraestructura', 72],
                ['Convivencia', 'Ruido, mascotas y normas internas', 'convivencia', 48],
                ['Pagos', 'Alícuotas, recibos y cargos', 'pagos', 48],
            ],
        ));
        DB::table('configuraciones')->insert([
            'clave' => 'horario_atencion',
            'valor' => 'Atención: lun a vie, 08:00 – 17:00. Las urgencias se atienden todos los días.',
        ]);
    }

    public function down(): void
    {
        foreach (['configuraciones', 'mensajes_reclamo', 'eventos_reclamo', 'fotos_reclamo', 'reclamos', 'categorias_reclamo'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
