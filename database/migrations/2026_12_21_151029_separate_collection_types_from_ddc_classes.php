<?php

use App\Models\Category;
use App\Models\CollectionType;
use App\Services\DdcClassification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->foreignId('collection_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('subjects')->nullable();
            $table->index('category_id');
        });

        Schema::table('loan_rules', function (Blueprint $table): void {
            $table->foreignId('collection_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->index(['role', 'collection_type_id']);
        });

        DB::transaction(function (): void {
            $ddc = app(DdcClassification::class);
            $now = now();
            $legacy = DB::table('categories')->get();

            foreach (Category::DDC_CLASSES as $code => $name) {
                DB::table('categories')->insertOrIgnore(['code' => (string) $code, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
            }

            foreach ($legacy as $category) {
                if (! array_key_exists($category->code, Category::DDC_CLASSES)) {
                    DB::table('collection_types')->insertOrIgnore(['code' => $category->code, 'name' => $category->name, 'description' => $category->description, 'created_at' => $now, 'updated_at' => $now]);
                }
            }

            foreach (CollectionType::DEFAULTS as $code => $name) {
                DB::table('collection_types')->insertOrIgnore(['code' => $code, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
            }

            $classes = DB::table('categories')->pluck('id', 'code');
            $types = DB::table('collection_types')->pluck('id', 'code');
            $oldCodes = $legacy->pluck('code', 'id');

            DB::table('books')->select(['id', 'category_id', 'ddc_code'])->chunkById(400, function ($books) use ($ddc, $classes, $types, $oldCodes): void {
                foreach ($books as $book) {
                    $code = $oldCodes->get($book->category_id);
                    DB::table('books')->where('id', $book->id)->update([
                        'category_id' => $classes[$ddc->classCode($book->ddc_code)],
                        'collection_type_id' => $types[$code] ?? $types[CollectionType::DEFAULT_CODE],
                    ]);
                }
            });

            foreach ($legacy as $category) {
                if (isset($types[$category->code])) {
                    DB::table('loan_rules')->where('category_id', $category->id)->update([
                        'category_id' => null,
                        'collection_type_id' => $types[$category->code],
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Restore legacy category associations for special collection types.
        foreach (DB::table('collection_types')->get() as $type) {
            $categoryId = DB::table('categories')->where('code', $type->code)->value('id');
            if ($categoryId === null) {
                $categoryId = DB::table('categories')->insertGetId(['code' => $type->code, 'name' => $type->name, 'description' => $type->description, 'created_at' => now(), 'updated_at' => now()]);
            }
            if ($type->code !== CollectionType::DEFAULT_CODE) {
                DB::table('books')->where('collection_type_id', $type->id)->update(['category_id' => $categoryId]);
            }
            DB::table('loan_rules')->where('collection_type_id', $type->id)->update(['category_id' => $categoryId]);
        }

        Schema::table('loan_rules', function (Blueprint $table): void {
            $table->dropIndex(['role', 'collection_type_id']);
            $table->dropConstrainedForeignId('collection_type_id');
        });
        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex(['category_id']);
            $table->dropConstrainedForeignId('collection_type_id');
            $table->dropColumn('subjects');
        });
        Schema::dropIfExists('collection_types');
    }
};
