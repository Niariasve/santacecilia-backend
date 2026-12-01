<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 64)->nullable();
        });

        Schema::create('resident_registration_challenges', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('villa_invitation_id')->unique()->constrained()->cascadeOnDelete();
            $table->char('code_hash', 64);
            $table->timestamp('created_at');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('failed_attempts')->default(0);
        });

        Schema::create('user_legal_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('terms_version');
            $table->string('privacy_version');
            $table->timestamp('accepted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_legal_acceptances');
        Schema::dropIfExists('resident_registration_challenges');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('phone'));
    }
};
