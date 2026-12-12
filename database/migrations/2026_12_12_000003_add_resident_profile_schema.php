<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('profile_photo_path')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 16)->nullable();
            $table->string('emergency_contact_relationship', 60)->nullable();
        });

        Schema::create('contact_change_challenges', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 5);
            $table->string('destination');
            $table->char('code_hash', 64);
            $table->timestamp('created_at');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->unique(['user_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_change_challenges');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'profile_photo_path', 'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relationship',
        ]));
    }
};
