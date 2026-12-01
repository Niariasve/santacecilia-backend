<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        DB::transaction(function (): void {
            $phones = [];
            $owners = DB::table('users')
                ->whereExists(fn ($query) => $query->from('villa_ownerships')
                    ->whereColumn('villa_ownerships.user_id', 'users.id')->whereNull('ended_at'))
                ->whereNotExists(fn ($query) => $query->from('user_roles')
                    ->whereColumn('user_roles.user_id', 'users.id'))
                ->select(['id', 'phone'])->orderBy('id')->cursor();

            foreach ($owners as $owner) {
                $phone = preg_replace('/[\s().-]+/', '', $owner->phone ?? '');
                if (preg_match('/^09[0-9]{8}$/D', $phone)) {
                    $phone = '+593'.substr($phone, 1);
                }
                if (! preg_match('/^\+[1-9][0-9]{7,14}$/D', $phone)) {
                    throw new RuntimeException("Cannot normalize the phone for resident ID {$owner->id}.");
                }
                if (isset($phones[$phone])) {
                    throw new RuntimeException("Duplicate phone for resident IDs {$phones[$phone]} and {$owner->id}.");
                }
                $phones[$phone] = $owner->id;
            }

            Schema::table('users', function (Blueprint $table): void {
                $table->string('phone_normalized', 16)->nullable();
                $table->timestamp('deactivated_at')->nullable();
            });
            foreach ($phones as $phone => $id) {
                DB::table('users')->where('id', $id)->update(['phone_normalized' => $phone]);
            }
            DB::statement('CREATE UNIQUE INDEX users_active_resident_phone_unique ON users (phone_normalized) WHERE deactivated_at IS NULL AND phone_normalized IS NOT NULL');

            Schema::create('resident_password_reset_challenges', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->char('code_hash', 64);
                $table->timestamp('created_at');
                $table->timestamp('expires_at');
                $table->unsignedTinyInteger('failed_attempts')->default(0);
            });
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_password_reset_challenges');
        DB::statement('DROP INDEX users_active_resident_phone_unique');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['phone_normalized', 'deactivated_at']));
    }
};
