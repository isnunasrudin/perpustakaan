<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_rules', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20)->index();
            $table->foreignId('category_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('max_books')->default(3);
            $table->unsignedSmallInteger('loan_days')->default(7);
            $table->unsignedTinyInteger('max_extensions')->default(1);
            $table->unsignedInteger('fine_per_day')->default(500);
            $table->unsignedSmallInteger('fine_max_percent')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['role', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_rules');
    }
};
