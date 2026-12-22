<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_rules', function (Blueprint $table): void {
            $table->unsignedBigInteger('fine_per_day')->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('loan_rules', function (Blueprint $table): void {
            $table->unsignedBigInteger('fine_per_day')->default(500)->change();
        });
    }
};
