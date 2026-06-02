<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni_requests', function (Blueprint $table) {
            $table->id();                                                        
            $table->string('alumni_id')->unique();                              
            $table->string('name');                                              
            $table->string('email');                                             
            $table->enum('status', ['pending', 'approved', 'rejected'])
                  ->default('pending');                                          
            $table->timestamps();                                               
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_requests');
    }
};