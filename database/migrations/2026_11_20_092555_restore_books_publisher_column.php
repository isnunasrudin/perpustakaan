<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('publisher', 255)->nullable()->after('publish_place');
        });

        // Kembalikan data penerbit dari pivot ke kolom teks (digabung bila lebih dari satu).
        $publishers = DB::table('book_publisher')
            ->join('publishers', 'publishers.id', '=', 'book_publisher.publisher_id')
            ->orderBy('publishers.name')
            ->get(['book_publisher.book_id', 'publishers.name'])
            ->groupBy('book_id');

        foreach ($publishers as $bookId => $rows) {
            DB::table('books')
                ->where('id', $bookId)
                ->update(['publisher' => $rows->pluck('name')->implode(', ')]);
        }

        Schema::dropIfExists('book_publisher');
        Schema::dropIfExists('publishers');
    }

    public function down(): void
    {
        Schema::create('publishers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->unique();
            $table->timestamps();
        });

        Schema::create('book_publisher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['book_id', 'publisher_id']);
        });

        DB::table('books')->whereNotNull('publisher')->where('publisher', '<>', '')
            ->orderBy('id')->chunk(500, function ($books): void {
                foreach ($books as $book) {
                    $publisherId = DB::table('publishers')->where('name', $book->publisher)->value('id')
                        ?? DB::table('publishers')->insertGetId([
                            'name' => $book->publisher,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                    DB::table('book_publisher')->insertOrIgnore([
                        'book_id' => $book->id,
                        'publisher_id' => $publisherId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('publisher');
        });
    }
};
