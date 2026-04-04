<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni', function (Blueprint $table) {
            $table->id();                                                                   // auto-increment primary key
            $table->string('name');                                                        // full name
            $table->string('email')->unique();                                             // email address (must be unique)
            $table->enum('strand', ['STEM', 'ABM', 'HUMSS', 'GAS', 'TVL']);              // academic strand
            $table->unsignedSmallInteger('year_graduated');                                // e.g. 2023
            $table->text('achievements')->nullable();                                      // honors, awards, remarks
            $table->timestamps();                                                          // created_at & updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni');
    }
};