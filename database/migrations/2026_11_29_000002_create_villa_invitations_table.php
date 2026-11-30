<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('villa_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('villa_id')->constrained();
            $table->foreignId('created_by')->constrained('users');
            $table->string('name');
            $table->string('phone', 64);
            $table->string('email');
            $table->text('encrypted_code');
            $table->char('code_hash', 64)->unique();
            $table->timestamp('created_at');
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->index(['villa_id', 'consumed_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villa_invitations');
    }
};
