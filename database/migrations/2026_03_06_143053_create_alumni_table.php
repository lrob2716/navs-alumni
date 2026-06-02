<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni', function (Blueprint $table) {
            $table->id();                                                                  
            $table->string('name');                                                        
            $table->string('email')->unique();                                            
            $table->enum('strand', ['STEM', 'ABM', 'HUMSS', 'GAS', 'TVL']);              
            $table->unsignedSmallInteger('year_graduated');                               
            $table->text('achievements')->nullable();                                      
            $table->timestamps();                                                          
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni');
    }
};