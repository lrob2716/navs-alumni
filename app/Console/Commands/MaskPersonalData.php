<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Replaces personal data with fake values in a COPY of the database used for
 * testing or staging (data masking in non-production environments).
 *
 *   DB_DATABASE=navs_alumni_test php artisan data:mask
 *
 * Refuses to run in production or on a protected database name
 * (MASK_PROTECTED_DATABASES, default "navs_alumni"). Files are never touched:
 * photo paths are cleared in the copy, the images themselves stay.
 */
class MaskPersonalData extends Command
{
    protected $signature = 'data:mask
        {--password=Test-Password-2026 : Password given to every masked account}
        {--keep= : Comma-separated emails to leave unchanged (e.g. your test accounts)}
        {--yes : Do not ask for confirmation}';

    protected $description = 'Replace personal data with fake values in a test/staging copy of the database';

    public function handle(): int
    {
        $db = (string) config('database.connections.' . config('database.default') . '.database');
        $protected = array_filter(array_map('trim', explode(',', (string) config('app.mask_protected_databases', 'navs_alumni'))));

        if (app()->environment('production') || in_array($db, $protected, true)) {
            $this->error("Refusing to mask \"{$db}\": it is production or a protected database. Point DB_DATABASE at a copy.");
            return self::FAILURE;
        }
        if (!$this->option('yes') && !$this->confirm("Replace all personal data in \"{$db}\" with fake values?")) {
            return self::FAILURE;
        }

        $keep = array_filter(array_map(fn($e) => strtolower(trim($e)), explode(',', (string) $this->option('keep'))));
        $hash = Hash::make((string) $this->option('password'));
        $first = ['Ana', 'Ben', 'Carla', 'Dino', 'Ella', 'Felix', 'Gina', 'Hugo', 'Ivy', 'Jon', 'Kaye', 'Leo', 'Mia', 'Noel', 'Olga', 'Paolo'];
        $last  = ['Santos', 'Reyes', 'Cruz', 'Bautista', 'Garcia', 'Mendoza', 'Torres', 'Flores', 'Ramos', 'Aquino'];
        $fake  = fn(int $id) => [$first[$id % count($first)], $last[intdiv($id, count($first)) % count($last)] . " {$id}"];

        DB::transaction(function () use ($keep, $hash, $fake) {
            $userMap = [];   // old email => new email, so alumni stay linked
            foreach (DB::table('users')->get() as $u) {
                if (in_array(strtolower($u->email), $keep, true)) continue;
                [$f, $l] = $fake($u->id);
                $email = "user{$u->id}@example.test";
                $userMap[strtolower($u->email)] = $email;
                DB::table('users')->where('id', $u->id)->update([
                    'name' => "{$f} {$l}", 'email' => $email, 'password' => $hash, 'remember_token' => null,
                    'guardian_name' => $u->guardian_name ? 'Guardian ' . $l : null,
                ]);
            }

            foreach (DB::table('alumni')->get() as $a) {
                if (in_array(strtolower($a->email), $keep, true)) continue;
                [$f, $l] = $fake(1000 + $a->id);
                DB::table('alumni')->where('id', $a->id)->update([
                    'name' => "{$f} {$l}",
                    'email' => $userMap[strtolower($a->email)] ?? "alumni{$a->id}@example.test",
                    'address' => null, 'birthdate' => null, 'parent_guardian' => null, 'photo' => null,
                    'motto' => $a->motto ? 'Keep moving forward.' : null, 'ambition' => $a->ambition ? 'To serve others.' : null,
                ]);
                DB::table('alumnus_profiles')->where('alumni_id', $a->id)->update([
                    'first_name' => $f, 'last_name' => $l,
                    'email' => $userMap[strtolower($a->email)] ?? "alumni{$a->id}@example.test",
                    'date_of_birth' => null, 'student_id' => null, 'mobile' => null, 'alt_number' => null,
                    'address' => null, 'company' => null, 'position' => null, 'photo' => null,
                ]);
            }

            // Row by row so it works on MySQL and SQLite alike.
            DB::table('messages')->orderBy('id')->chunkById(500, function ($rows) {
                foreach ($rows as $r) DB::table('messages')->where('id', $r->id)->update(['body' => "Sample message {$r->id}", 'attachment_path' => null, 'attachment_name' => null]);
            });
            DB::table('admin_ai_messages')->orderBy('id')->chunkById(500, function ($rows) {
                foreach ($rows as $r) DB::table('admin_ai_messages')->where('id', $r->id)->update(['content' => "Sample assistant message {$r->id}"]);
            });
            DB::table('yearbook_requests')->update(['note' => 'Sample request note']);
            DB::table('audit_logs')->orderBy('id')->chunkById(500, function ($rows) {
                foreach ($rows as $r) DB::table('audit_logs')->where('id', $r->id)->update(['user_name' => null, 'ip' => null, 'details' => null, 'description' => "{$r->action} (masked)"]);
            });
            DB::table('settings')->whereIn('key', ['dpo_name', 'dpo_email', 'admin_email', 'contact_number'])->update(['value' => '']);
            DB::table('sessions')->delete();
            DB::table('password_reset_tokens')->delete();
        });

        $this->info("Masked \"{$db}\". Every changed account now uses the password given with --password.");
        return self::SUCCESS;
    }
}
