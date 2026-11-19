<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->unsignedInteger('slims_biblio_id')->nullable()->unique()->after('id');
        });

        Schema::table('book_copies', function (Blueprint $table) {
            $table->unsignedInteger('slims_item_id')->nullable()->unique()->after('id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('slims_member_id', 30)->nullable()->unique()->after('id');
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->unsignedInteger('slims_loan_id')->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('books', fn (Blueprint $table) => $table->dropColumn('slims_biblio_id'));
        Schema::table('book_copies', fn (Blueprint $table) => $table->dropColumn('slims_item_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('slims_member_id'));
        Schema::table('loans', fn (Blueprint $table) => $table->dropColumn('slims_loan_id'));
    }
};
