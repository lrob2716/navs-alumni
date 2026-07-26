<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->date('birthdate')->nullable()->after('motto');
            $table->string('address')->nullable()->after('birthdate');
            $table->string('parent_guardian')->nullable()->after('address');
            $table->string('ambition')->nullable()->after('parent_guardian');
        });
    }

    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->dropColumn(['birthdate', 'address', 'parent_guardian', 'ambition']);
        });
    }
}; 