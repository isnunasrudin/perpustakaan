<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->string('promotion_action', 20)->default('none')->after('major_id');
            $table->foreignId('promotion_target_id')->nullable()->after('promotion_action')
                ->constrained('classes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropForeign(['promotion_target_id']);
            $table->dropColumn(['promotion_action', 'promotion_target_id']);
        });
    }
};
