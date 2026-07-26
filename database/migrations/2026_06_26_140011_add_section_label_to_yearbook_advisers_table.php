<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yearbook_advisers', function (Blueprint $table) {
            $table->string('section_label', 60)->nullable()->after('strand');
        });
    }

    public function down(): void
    {
        Schema::table('yearbook_advisers', function (Blueprint $table) {
            $table->dropColumn('section_label');
        });
    }
};