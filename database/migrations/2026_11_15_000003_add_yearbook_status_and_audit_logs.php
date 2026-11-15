<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. yearbooks.status: 'published' (alumni can open it) or 'unpublished'
 *    (withdrawn by an admin; kept in the library, hidden from alumni).
 * 2. audit_logs: who did what, for publishing, deleting, approving and other
 *    sensitive actions (requirements §8 and §12).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('yearbooks', 'status')) {
            Schema::table('yearbooks', function (Blueprint $table) {
                $table->string('status', 20)->default('published')->after('strand')->index();
                $table->timestamp('published_at')->nullable()->after('status');
            });
            DB::table('yearbooks')->update(['status' => 'published', 'published_at' => DB::raw('updated_at')]);
        }

        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name')->nullable();          // kept if the account is deleted later
                $table->string('action', 60)->index();             // e.g. yearbook.published
                $table->string('entity_type', 40)->nullable();
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->string('description', 500);
                $table->json('details')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
                $table->index(['entity_type', 'entity_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::table('yearbooks', fn(Blueprint $t) => $t->dropColumn(['status', 'published_at']));
    }
};
