<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Some migrations were first named with a counter (…_000001_…) instead of a
 * real time. They were renamed to proper timestamps like the ones
 * `php artisan make:migration` creates. A database that already ran them
 * still has the old names in its `migrations` table; this command updates
 * those names so `migrate` does not try to run them a second time.
 *
 * Safe to run any number of times. Runs before `migrate` on deploy.
 */
class RenameLegacyMigrations extends Command
{
    protected $signature = 'migrations:rename-legacy';

    protected $description = 'Update old counter-style migration names in the migrations table';

    /** old name => new name (same order as before) */
    public const RENAMED = [
        '0001_01_01_000000_create_users_table'                         => '2026_03_06_135955_create_users_table',
        '0001_01_01_000001_create_cache_table'                         => '2026_03_06_135956_create_cache_table',
        '0001_01_01_000002_create_jobs_table'                          => '2026_03_06_135957_create_jobs_table',
        '2026_10_04_000001_create_yearbook_contents_table'             => '2026_10_04_151012_create_yearbook_contents_table',
        '2026_10_04_000002_create_yearbook_events_tables'              => '2026_10_04_151245_create_yearbook_events_tables',
        '2026_10_04_000003_make_strand_columns_flexible'               => '2026_10_04_151530_make_strand_columns_flexible',
        '2026_10_14_000001_add_default_strands'                        => '2026_10_14_093418_add_default_strands',
        '2026_11_15_000001_add_publishing_to_yearbook_events'          => '2026_11_15_101522_add_publishing_to_yearbook_events',
        '2026_11_15_000002_add_sender_type_and_yearbook_strand'        => '2026_11_15_191237_add_sender_type_and_yearbook_strand',
        '2026_11_15_000003_add_yearbook_status_and_audit_logs'         => '2026_11_15_201844_add_yearbook_status_and_audit_logs',
        '2026_11_15_000004_add_staff_permissions_and_consent_to_users' => '2026_11_15_224106_add_staff_permissions_and_consent_to_users',
    ];

    public function handle(): int
    {
        if (!Schema::hasTable('migrations')) {
            $this->line('No migrations table yet; nothing to rename.');
            return self::SUCCESS;
        }

        $renamed = 0;
        foreach (self::RENAMED as $old => $new) {
            $renamed += DB::table('migrations')->where('migration', $old)->update(['migration' => $new]);
        }

        $this->info($renamed ? "Renamed {$renamed} migration record(s)." : 'Migration names are already up to date.');
        return self::SUCCESS;
    }
}
