<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('categoria', 12);
            $table->string('titulo', 120);
            $table->string('mensaje', 255);
            $table->foreignId('villa_id')->nullable()->constrained();
            $table->string('objeto_tipo', 20)->nullable();
            $table->unsignedBigInteger('objeto_id')->nullable();
            $table->timestamp('creado_en');
            $table->timestamp('leida_en')->nullable();
            $table->index(['user_id', 'creado_en']);
            $table->index(['user_id', 'leida_en']);
        });

        // A publication is announced once, when it becomes visible (RF-NT-01).
        Schema::table('publicaciones', function (Blueprint $table): void {
            $table->timestamp('notificada_en')->nullable();
        });
        // Publications that already exist were visible before this module: do not announce them.
        DB::table('publicaciones')->update(['notificada_en' => DB::raw('publicar_en')]);
    }

    public function down(): void
    {
        Schema::table('publicaciones', fn (Blueprint $table) => $table->dropColumn('notificada_en'));
        Schema::dropIfExists('notificaciones');
    }
};
