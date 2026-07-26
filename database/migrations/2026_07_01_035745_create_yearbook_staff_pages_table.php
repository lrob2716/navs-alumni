<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yearbook_staff_pages', function (Blueprint $table) {
            $table->id();
            $table->integer('batch_year')->unique();
            $table->text('poem_text')->nullable();
            $table->string('moderator1_name')->nullable();
            $table->string('moderator2_name')->nullable();
            $table->string('moderator_label')->default('Handumanan Moderators');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearbook_staff_pages');
    }
};