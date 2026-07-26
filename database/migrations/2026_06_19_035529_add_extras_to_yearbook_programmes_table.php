<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yearbook_programmes', function (Blueprint $table) {
            $table->json('extras')->nullable()->after('presenters');
        });
    }

    public function down(): void
    {
        Schema::table('yearbook_programmes', function (Blueprint $table) {
            $table->dropColumn('extras');
        });
    }
};