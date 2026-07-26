<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yearbook_advisers', function (Blueprint $table) {
            $table->id();
            $table->integer('batch_year');
            $table->string('strand', 50);
            $table->string('name')->nullable();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
            $table->unique(['batch_year', 'strand']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearbook_advisers');
    }
};