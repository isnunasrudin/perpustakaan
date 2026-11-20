<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publishers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->unique();
            $table->timestamps();
        });

        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('publisher_id')
                ->nullable()
                ->after('publish_place')
                ->constrained()
                ->nullOnDelete();
        });

        $names = DB::table('books')
            ->select('publisher')
            ->whereNotNull('publisher')
            ->where('publisher', '<>', '')
            ->distinct()
            ->pluck('publisher');

        foreach ($names as $name) {
            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            $publisherId = DB::table('publishers')->where('name', $name)->value('id')
                ?? DB::table('publishers')->insertGetId([
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('books')->where('publisher', $name)->update(['publisher_id' => $publisherId]);
        }

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('publisher');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('publisher', 255)->nullable()->after('publish_place');
        });

        DB::table('books')->orderBy('id')->chunk(500, function ($books): void {
            foreach ($books as $book) {
                $name = $book->publisher_id
                    ? DB::table('publishers')->where('id', $book->publisher_id)->value('name')
                    : null;

                DB::table('books')->where('id', $book->id)->update(['publisher' => $name]);
            }
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('publisher_id');
        });

        Schema::dropIfExists('publishers');
    }
};
