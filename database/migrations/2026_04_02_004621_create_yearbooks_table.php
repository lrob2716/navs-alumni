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
            $table->string('title');                        
            $table->unsignedSmallInteger('batch_year');    
            $table->string('file_path');                   
            $table->string('file_name');                    
            $table->unsignedBigInteger('file_size');        
            $table->unsignedInteger('downloads')->default(0); 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearbooks');
    }
};