<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Event archive: every event gets a category and its own publishing status, so
 * editing an event (or adding pictures to it) no longer shows it to alumni
 * straight away. Pictures can carry a caption for the events album.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yearbook_events', function (Blueprint $table) {
            $table->string('category', 40)->nullable()->after('title')->index();
            $table->string('status', 20)->default('draft')->after('description')->index();
            $table->timestamp('published_at')->nullable()->after('status');
            $table->index('event_date');
        });

        Schema::table('yearbook_event_photos', function (Blueprint $table) {
            $table->string('caption', 200)->nullable()->after('path');
        });

        // Events that existed before this change were already visible to alumni.
        DB::table('yearbook_events')->update(['status' => 'published', 'published_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('yearbook_event_photos', function (Blueprint $table) {
            $table->dropColumn('caption');
        });

        Schema::table('yearbook_events', function (Blueprint $table) {
            $table->dropIndex(['event_date']);
            $table->dropIndex(['category']);
            $table->dropIndex(['status']);
            $table->dropColumn(['category', 'status', 'published_at']);
        });
    }
};
