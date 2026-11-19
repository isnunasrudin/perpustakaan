<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('inventory_code', 50)->unique();
            $table->string('source', 20)->default('pembelian');
            $table->date('acquired_at')->nullable();
            $table->unsignedInteger('price')->nullable();
            $table->string('shelf_location', 50)->nullable();
            $table->string('status', 20)->default('tersedia')->index();
            $table->string('condition_note')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['book_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
