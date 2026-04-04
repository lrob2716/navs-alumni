<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumnus_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumni_id')->constrained('alumni')->onDelete('cascade');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['Male', 'Female', 'Prefer not to say'])->nullable();
            $table->enum('strand', ['STEM', 'ABM', 'HUMSS', 'GAS', 'TVL'])->nullable();
            $table->unsignedSmallInteger('year_graduated')->nullable();
            $table->string('student_id', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('mobile', 30)->nullable();
            $table->string('alt_number', 30)->nullable();
            $table->text('address')->nullable();
            $table->enum('employment_status', [
                'Employed', 'Self-employed', 'Unemployed', 'Student', 'Others'
            ])->nullable();
            $table->string('company')->nullable();
            $table->string('position')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumnus_profiles');
    }
};