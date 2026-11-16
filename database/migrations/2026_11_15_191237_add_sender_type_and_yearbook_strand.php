<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. messages.sender_type tells apart who wrote a support-chat message on the
 *    school's side: 'ai' (automatic AI reply), 'system' (automatic notice such
 *    as "your yearbook is ready") or NULL (a real admin typed it).
 * 2. yearbooks.strand records the strand of a strand edition ("Yearbook 2024 –
 *    STEM"), so only that strand's alumni see it. NULL = whole batch.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('messages', 'sender_type')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->string('sender_type', 10)->nullable()->after('sender_role');
            });
        }

        if (!Schema::hasColumn('yearbooks', 'strand')) {
            Schema::table('yearbooks', function (Blueprint $table) {
                $table->string('strand', 20)->nullable()->after('batch_year');
            });
        }

        // Existing automatic notices, recognised by their fixed wording.
        $notices = [
            'Good news! Your requested Yearbook%',
            'Your yearbook request for Batch % has been%',
            'Your yearbook request for Batch % was not approved%',
            'Your Batch % yearbook is now ready%',
        ];
        foreach ($notices as $pattern) {
            DB::table('messages')->where('sender_role', 'admin')->whereNull('sender_type')
                ->where('body', 'like', $pattern)->update(['sender_type' => 'system']);
        }

        // Existing AI replies: an admin-side message saved within a few seconds
        // of the alumnus message right before it (a person can't type that fast).
        $rows = DB::table('messages')->orderBy('conversation_id')->orderBy('id')
            ->get(['id', 'conversation_id', 'sender_role', 'sender_type', 'created_at']);
        $prev = null;
        $aiIds = [];
        foreach ($rows as $row) {
            if ($prev && $prev->conversation_id === $row->conversation_id
                && $prev->sender_role === 'alumnus' && $row->sender_role === 'admin' && $row->sender_type === null
                && abs(strtotime($row->created_at) - strtotime($prev->created_at)) <= 5) {
                $aiIds[] = $row->id;
            }
            $prev = $row;
        }
        foreach (array_chunk($aiIds, 500) as $chunk) {
            DB::table('messages')->whereIn('id', $chunk)->update(['sender_type' => 'ai']);
        }

        // Strand editions published by the builder: "Yearbook 2024 – STEM".
        foreach (DB::table('yearbooks')->whereNull('strand')->get(['id', 'title']) as $yb) {
            if (preg_match('/^Yearbook \d{4} \S+ (.+)$/u', $yb->title, $m)) {
                $code = trim($m[1]);
                if (DB::table('strands')->where('code', $code)->exists()) {
                    DB::table('yearbooks')->where('id', $yb->id)->update(['strand' => $code]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('messages', fn(Blueprint $t) => $t->dropColumn('sender_type'));
        Schema::table('yearbooks', fn(Blueprint $t) => $t->dropColumn('strand'));
    }
};
