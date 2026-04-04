<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni_requests', function (Blueprint $table) {
            $table->id();                                                        // auto-increment primary key
            $table->string('alumni_id')->unique();                               // e.g. ALM-2024-001
            $table->string('name');                                              // full name
            $table->string('email');                                             // email address
            $table->enum('status', ['pending', 'approved', 'rejected'])
                  ->default('pending');                                          // request status
            $table->timestamps();                                                // created_at & updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_requests');
    }
};