<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strands', function (Blueprint $table) {
            $table->id();                                                       
            $table->string('code', 20)->unique();                              
            $table->string('name');                                            
            $table->unsignedInteger('graduates')->default(0);                 
            $table->string('icon', 100)->default('fa-graduation-cap');        
            $table->timestamps();                                             
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strands');
    }
};