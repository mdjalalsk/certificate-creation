<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the employee-profile columns (avatar, phone, department, status)
     * and the admin/user role column used to gate the User CRUD and
     * certificate generation screens.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('password');
            $table->string('phone')->nullable()->after('avatar_path');
            $table->string('department')->nullable()->after('phone');
            $table->enum('status', ['active', 'inactive'])->default('active')->after('department');
            $table->enum('role', ['admin', 'user'])->default('user')->after('status');
        });
    }

    /**
     * Drop the columns added in up().
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['avatar_path', 'phone', 'department', 'status', 'role']);
        });
    }
};
