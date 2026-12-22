<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_rules', function (Blueprint $table): void {
            $table->unsignedBigInteger('max_books')->default(3)->change();
            $table->unsignedBigInteger('loan_days')->default(7)->change();
            $table->unsignedBigInteger('max_extensions')->default(1)->change();
            $table->unsignedBigInteger('fine_per_day')->default(500)->change();
            $table->unsignedBigInteger('fine_max_percent')->default(100)->change();
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->unsignedBigInteger('extensions_count')->default(0)->change();
        });

        Schema::table('fines', function (Blueprint $table): void {
            $table->unsignedBigInteger('amount')->default(0)->change();
            $table->unsignedBigInteger('paid_amount')->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('fines', function (Blueprint $table): void {
            $table->unsignedInteger('amount')->default(0)->change();
            $table->unsignedInteger('paid_amount')->default(0)->change();
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->unsignedTinyInteger('extensions_count')->default(0)->change();
        });

        Schema::table('loan_rules', function (Blueprint $table): void {
            $table->unsignedTinyInteger('max_books')->default(3)->change();
            $table->unsignedSmallInteger('loan_days')->default(7)->change();
            $table->unsignedTinyInteger('max_extensions')->default(1)->change();
            $table->unsignedInteger('fine_per_day')->default(500)->change();
            $table->unsignedSmallInteger('fine_max_percent')->default(100)->change();
        });
    }
};
