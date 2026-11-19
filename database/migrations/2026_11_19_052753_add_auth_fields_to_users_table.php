<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('name');
            $table->string('role', 20)->default(Role::Siswa->value)->index()->after('password');
            $table->string('nis_nip', 30)->nullable()->unique()->after('role');
            $table->string('phone', 20)->nullable()->after('nis_nip');
            $table->boolean('is_active')->default(true)->after('phone');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('must_change_password');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'role',
                'nis_nip',
                'phone',
                'is_active',
                'must_change_password',
                'last_login_at',
                'deleted_at',
            ]);
        });
    }
};
