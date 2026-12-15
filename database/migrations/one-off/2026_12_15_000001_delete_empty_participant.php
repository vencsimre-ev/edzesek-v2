<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $participantId = 15;

        $deleted = DB::table('participants')->where('id', $participantId)
            ->whereNull('user_id')
            ->whereNotExists(DB::table('attendances')->where('participant_id', $participantId))
            ->whereNotExists(DB::table('payments')->where('participant_id', $participantId))
            ->delete();

        if (! $deleted && DB::table('participants')->where('id', $participantId)->exists()) {
            throw new RuntimeException('A 15-ös résztvevőhöz fiók, részvétel vagy befizetés tartozik.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('A törölt résztvevő mentésből állítható vissza.');
    }
};
