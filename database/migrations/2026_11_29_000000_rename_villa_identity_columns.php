<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        $this->renameIdentity(
            ['etapa' => 'stage', 'manzana' => 'block', 'numero' => 'number'],
            'villas_etapa_manzana_numero_unique',
            'villas_stage_block_number_unique',
        );
    }

    public function down(): void
    {
        $this->renameIdentity(
            ['stage' => 'etapa', 'block' => 'manzana', 'number' => 'numero'],
            'villas_stage_block_number_unique',
            'villas_etapa_manzana_numero_unique',
        );
    }

    private function renameIdentity(array $columns, string $oldUnique, string $newUnique): void
    {
        DB::transaction(function () use ($columns, $oldUnique, $newUnique): void {
            foreach ($columns as $from => $to) {
                Schema::table('villas', fn (Blueprint $table) => $table->renameColumn($from, $to));
            }

            Schema::table('villas', function (Blueprint $table) use ($columns, $oldUnique, $newUnique): void {
                $table->unique(array_values($columns), $newUnique);
                $table->dropUnique($oldUnique);
            });
        });
    }
};
