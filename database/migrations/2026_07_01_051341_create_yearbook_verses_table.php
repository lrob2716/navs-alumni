<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yearbook_verses', function (Blueprint $table) {
            $table->id();
            $table->integer('batch_year')->unique();
            $table->string('left_title')->nullable();
            $table->text('left_text')->nullable();
            $table->string('right_title')->nullable();
            $table->text('right_text')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearbook_verses');
    }
};