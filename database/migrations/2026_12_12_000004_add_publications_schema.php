<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('publicaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('autor_id')->constrained('users');
            $table->string('categoria', 20);
            $table->string('titulo', 120);
            $table->text('texto');
            $table->timestamp('publicar_en');
            $table->timestamp('vigente_hasta')->nullable();
            $table->boolean('fijada')->default(false);
            $table->boolean('comentarios_activos')->default(true);
            $table->boolean('pide_enterado')->default(false);
            $table->timestamp('evento_en')->nullable();
            $table->string('evento_lugar', 120)->nullable();
            $table->timestamp('editada_en')->nullable();
            $table->timestamp('retirada_en')->nullable();
            $table->timestamps();
            $table->index(['fijada', 'publicar_en']);
        });

        Schema::create('imagenes_publicacion', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('publicacion_id')->constrained('publicaciones')->cascadeOnDelete();
            $table->string('ruta');
            $table->unsignedTinyInteger('orden');
        });

        Schema::create('reacciones', function (Blueprint $table): void {
            $table->foreignId('publicacion_id')->constrained('publicaciones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 10);
            $table->primary(['publicacion_id', 'user_id']);
        });

        Schema::create('enterados', function (Blueprint $table): void {
            $table->foreignId('publicacion_id')->constrained('publicaciones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('confirmado_en');
            $table->primary(['publicacion_id', 'user_id']);
        });

        Schema::create('comentarios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('publicacion_id')->constrained('publicaciones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('respuesta_a_id')->nullable()->constrained('comentarios')->cascadeOnDelete();
            $table->boolean('de_administracion')->default(false);
            $table->string('texto', 1000);
            $table->timestamp('creado_en');
            $table->timestamp('oculto_en')->nullable();
            $table->foreignId('oculto_por')->nullable()->constrained('users');
            $table->index(['publicacion_id', 'oculto_en']);
        });

        Schema::create('reportes_comentario', function (Blueprint $table): void {
            $table->foreignId('comentario_id')->constrained('comentarios')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('motivo', 20);
            $table->string('detalle', 255)->nullable();
            $table->timestamp('creado_en');
            $table->primary(['comentario_id', 'user_id']);
        });

        // No foreign key on actor_id: the trail must survive any account change.
        Schema::create('bitacora', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id');
            $table->string('accion', 40);
            $table->string('objeto_tipo', 40);
            $table->unsignedBigInteger('objeto_id');
            $table->json('valor_anterior')->nullable();
            $table->json('valor_nuevo')->nullable();
            $table->timestamp('creado_en');
            $table->index(['objeto_tipo', 'objeto_id']);
        });

        $this->makeAppendOnly();
    }

    public function down(): void
    {
        foreach (['bitacora', 'reportes_comentario', 'comentarios', 'enterados', 'reacciones', 'imagenes_publicacion', 'publicaciones'] as $table) {
            Schema::dropIfExists($table);
        }
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP FUNCTION IF EXISTS bitacora_solo_insercion()');
        }
    }

    private function makeAppendOnly(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            foreach (['UPDATE', 'DELETE'] as $event) {
                DB::unprepared("CREATE TRIGGER bitacora_no_{$event} BEFORE {$event} ON bitacora BEGIN SELECT RAISE(ABORT, 'bitacora is append only'); END");
            }
        }
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared("CREATE FUNCTION bitacora_solo_insercion() RETURNS trigger AS \$\$ BEGIN RAISE EXCEPTION 'bitacora is append only'; END \$\$ LANGUAGE plpgsql");
            DB::unprepared('CREATE TRIGGER bitacora_solo_insercion BEFORE UPDATE OR DELETE OR TRUNCATE ON bitacora FOR EACH STATEMENT EXECUTE FUNCTION bitacora_solo_insercion()');
        }
    }
};
