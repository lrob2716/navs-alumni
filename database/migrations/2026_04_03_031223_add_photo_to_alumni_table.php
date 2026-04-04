<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('achievements');
        });

        Schema::table('alumnus_profiles', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->dropColumn('photo');
        });
        Schema::table('alumnus_profiles', function (Blueprint $table) {
            $table->dropColumn('photo');
        });
    }
};