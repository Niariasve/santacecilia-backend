<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('villas', function (Blueprint $table): void {
            $table->id();
            $table->text('etapa');
            $table->text('manzana');
            $table->text('numero');
            $table->unique(['etapa', 'manzana', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villas');
    }
};
