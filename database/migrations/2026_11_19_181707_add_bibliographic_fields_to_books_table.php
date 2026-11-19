<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('publish_place', 100)->nullable()->after('publisher');
            $table->string('collation', 150)->nullable()->after('pages');
            $table->string('call_number', 60)->nullable()->index()->after('ddc_code');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['publish_place', 'collation', 'call_number']);
        });
    }
};
