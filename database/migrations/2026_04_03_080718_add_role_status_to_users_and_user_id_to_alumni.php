<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add role + status to users
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('alumnus')->after('email');   // 'admin' | 'alumnus'
            $table->string('status')->default('active')->after('role');   // 'active' | 'pending'
        });

        // Add user_id FK to alumni
        Schema::table('alumni', function (Blueprint $table) {
            $table->foreignId('user_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('users')
                  ->onDelete('set null');
        });

        // Make the seeded test user an admin
        DB::table('users')->where('email', 'test@example.com')
            ->update(['role' => 'admin', 'status' => 'active']);
    }

    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'status']);
        });
    }
};