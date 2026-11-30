<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('villa_ownerships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('villa_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
        });

        DB::statement('CREATE UNIQUE INDEX villa_ownerships_active_villa_unique ON villa_ownerships (villa_id) WHERE ended_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('villa_ownerships');
    }
};
