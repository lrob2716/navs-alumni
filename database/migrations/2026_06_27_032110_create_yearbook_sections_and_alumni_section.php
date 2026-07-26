<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yearbook_sections', function (Blueprint $table) {
            $table->id();
            $table->integer('batch_year');
            $table->string('strand', 50);
            $table->string('name', 80);
            $table->string('adviser_name')->nullable();
            $table->string('adviser_title')->nullable();
            $table->text('adviser_message')->nullable();
            $table->integer('sort')->default(0);
            $table->timestamps();
            $table->unique(['batch_year', 'strand', 'name']);
        });

        Schema::table('alumni', function (Blueprint $table) {
            if (!Schema::hasColumn('alumni', 'section')) {
                $table->string('section', 80)->nullable()->after('strand');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearbook_sections');

        Schema::table('alumni', function (Blueprint $table) {
            if (Schema::hasColumn('alumni', 'section')) {
                $table->dropColumn('section');
            }
        });
    }
};