<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->unique();
            $table->timestamps();
        });

        Schema::create('book_author', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['book_id', 'author_id']);
        });

        // Pindahkan kolom teks "author" ke tabel authors + pivot.
        $cache = [];

        DB::table('books')
            ->select(['id', 'author'])
            ->whereNotNull('author')
            ->where('author', '<>', '')
            ->orderBy('id')
            ->chunk(500, function ($books) use (&$cache): void {
                $rows = [];

                foreach ($books as $book) {
                    $names = collect(preg_split('/\s*;\s*/', trim((string) $book->author)))
                        ->map(fn (string $name): string => Str::limit(trim($name), 255, ''))
                        ->filter()
                        ->unique();

                    foreach ($names as $name) {
                        if (! isset($cache[$name])) {
                            $cache[$name] = DB::table('authors')->where('name', $name)->value('id')
                                ?? DB::table('authors')->insertGetId([
                                    'name' => $name,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                        }

                        $rows[] = [
                            'book_id' => $book->id,
                            'author_id' => $cache[$name],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }

                if ($rows !== []) {
                    DB::table('book_author')->insertOrIgnore($rows);
                }
            });

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('author');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('author')->nullable()->after('title');
        });

        DB::table('books')->orderBy('id')->chunk(500, function ($books): void {
            foreach ($books as $book) {
                $names = DB::table('book_author')
                    ->join('authors', 'authors.id', '=', 'book_author.author_id')
                    ->where('book_author.book_id', $book->id)
                    ->orderBy('authors.name')
                    ->pluck('authors.name')
                    ->implode('; ');

                DB::table('books')->where('id', $book->id)->update(['author' => $names ?: null]);
            }
        });

        Schema::dropIfExists('book_author');
        Schema::dropIfExists('authors');
    }
};
