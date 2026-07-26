<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('yearbook_programmes')) {
            return;
        }

        Schema::create('yearbook_programmes', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('batch_year')->unique();
            $table->json('presenters');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearbook_programmes');
    }
};