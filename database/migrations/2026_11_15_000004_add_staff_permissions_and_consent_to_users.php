<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - can_publish: an editor may publish/unpublish/delete official content only
 *   when an administrator grants it (requirements §1.1 and §2.2).
 * - privacy_consent_at: when the user agreed to the privacy notice (RA 10173).
 * - last_login_at: shown on the Staff page.
 *
 * Roles in users.role: admin | editor | alumnus. Statuses in users.status:
 * active | pending (waiting for approval) | rejected | inactive (deactivated).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'can_publish')) {
                $table->boolean('can_publish')->default(false)->after('status');
            }
            if (!Schema::hasColumn('users', 'privacy_consent_at')) {
                $table->timestamp('privacy_consent_at')->nullable()->after('can_publish');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('privacy_consent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn(['can_publish', 'privacy_consent_at', 'last_login_at']));
    }
};
