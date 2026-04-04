<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strands', function (Blueprint $table) {
            $table->id();                                                       // auto-increment primary key
            $table->string('code', 20)->unique();                              // e.g. STEM, ABM, TVL
            $table->string('name');                                            // e.g. Science, Technology, Engineering, Mathematics
            $table->unsignedInteger('graduates')->default(0);                  // total number of graduates
            $table->string('icon', 100)->default('fa-graduation-cap');        // Font Awesome icon class e.g. fa-flask
            $table->timestamps();                                              // created_at & updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strands');
    }
};