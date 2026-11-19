<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('preliminary_pages', 20)->nullable()->after('pages');
            $table->string('illustration', 50)->nullable()->after('preliminary_pages');
            $table->unsignedTinyInteger('size_cm')->nullable()->after('illustration');
            $table->string('accompanying', 100)->nullable()->after('size_cm');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('collation');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('collation', 150)->nullable()->after('pages');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['preliminary_pages', 'illustration', 'size_cm', 'accompanying']);
        });
    }
};
