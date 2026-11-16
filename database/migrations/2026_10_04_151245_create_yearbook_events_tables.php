<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yearbook_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('batch_year')->index();
            $table->string('title', 150);
            $table->date('event_date')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('yearbook_event_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('yearbook_event_id')
                  ->constrained('yearbook_events')
                  ->onDelete('cascade');
            $table->string('path');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearbook_event_photos');
        Schema::dropIfExists('yearbook_events');
    }
};
