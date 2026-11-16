<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Protection for minors' data (Data Privacy Act; DepEd child protection):
 * - users.registered_as_minor / guardian_name / guardian_consent_at: a graduate
 *   under 18 registers with a parent or guardian's consent.
 * - alumni.show_photo_to_batch: whether the photo appears in the batch's
 *   "Browse Graduates" list (off by default for minors; anyone can change it).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'registered_as_minor')) {
                $table->boolean('registered_as_minor')->default(false)->after('privacy_consent_at');
                $table->string('guardian_name', 150)->nullable()->after('registered_as_minor');
                $table->timestamp('guardian_consent_at')->nullable()->after('guardian_name');
            }
        });

        Schema::table('alumni', function (Blueprint $table) {
            if (!Schema::hasColumn('alumni', 'show_photo_to_batch')) {
                $table->boolean('show_photo_to_batch')->default(true)->after('photo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn(['registered_as_minor', 'guardian_name', 'guardian_consent_at']));
        Schema::table('alumni', fn(Blueprint $t) => $t->dropColumn('show_photo_to_batch'));
    }
};
