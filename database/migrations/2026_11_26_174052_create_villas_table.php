<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('villas', function (Blueprint $table): void {
            $table->id();
            $table->text('stage');
            $table->text('block');
            $table->text('number');
            $table->unique(['stage', 'block', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villas');
    }
};
