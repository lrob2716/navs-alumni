<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The strand columns were ENUMs limited to the five seeded strands, so a strand
// added on the Strands page could never be assigned to an alumnus.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->string('strand', 20)->change();
        });

        Schema::table('alumnus_profiles', function (Blueprint $table) {
            $table->string('strand', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->enum('strand', ['STEM', 'ABM', 'HUMSS', 'GAS', 'TVL'])->change();
        });

        Schema::table('alumnus_profiles', function (Blueprint $table) {
            $table->enum('strand', ['STEM', 'ABM', 'HUMSS', 'GAS', 'TVL'])->nullable()->change();
        });
    }
};
