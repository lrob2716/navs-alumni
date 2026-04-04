<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yearbooks', function (Blueprint $table) {
            $table->id();
            $table->string('title');                        // e.g. Yearbook 2023
            $table->unsignedSmallInteger('batch_year');     // e.g. 2023
            $table->string('file_path');                    // storage path
            $table->string('file_name');                    // original filename
            $table->unsignedBigInteger('file_size');        // size in bytes
            $table->unsignedInteger('downloads')->default(0); // download counter
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearbooks');
    }
};