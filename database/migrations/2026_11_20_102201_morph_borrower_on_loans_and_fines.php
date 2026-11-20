<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['loans', 'fines'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->nullableMorphs('borrower');
            });

            DB::table($table)->whereNull('borrower_id')->orderBy('id')->chunkById(500, function ($rows) use ($table): void {
                DB::table($table)->whereIn('id', $rows->pluck('id'))->update([
                    'borrower_type' => 'App\\Models\\User',
                    'borrower_id' => DB::raw('user_id'),
                ]);
            });

            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                if ($table === 'loans') {
                    $blueprint->dropIndex(['user_id', 'status']);
                } else {
                    $blueprint->dropIndex(['user_id']);
                }

                $blueprint->dropForeign(['user_id']);
                $blueprint->dropColumn('user_id');
            });
        }
    }

    public function down(): void
    {
        foreach (['loans', 'fines'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->foreignId('user_id')->nullable()->after('id');
            });

            DB::table($table)->orderBy('id')->chunkById(500, function ($rows) use ($table): void {
                DB::table($table)->whereIn('id', $rows->pluck('id'))->update([
                    'user_id' => DB::raw("case when borrower_type = 'App\\Models\\User' then borrower_id else null end"),
                ]);
            });

            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                if ($table === 'loans') {
                    $blueprint->index(['user_id', 'status']);
                } else {
                    $blueprint->index('user_id');
                }

                $blueprint->dropMorphs('borrower');
            });
        }
    }
};
