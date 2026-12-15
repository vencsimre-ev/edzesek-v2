<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $studentId = 5;
        $adminId = 3;
        $sourceId = 15;
        $targetId = 22;
        $timestamp = '2026-12-14 22:59:59'; // UTC, Budapesten 23:59:59.

        DB::transaction(function () use ($studentId, $adminId, $sourceId, $targetId, $timestamp): void {
            $now = now();
            DB::table('attendances')->where('participant_id', $sourceId)->update([
                'participant_id' => $targetId,
                'updated_at' => $now,
            ]);
            DB::table('payments')->where('participant_id', $sourceId)->update([
                'participant_id' => $targetId,
                'updated_at' => $now,
            ]);
            DB::table('users')->where('id', $studentId)->update([
                'email_verified_at' => $timestamp,
                'approval_status' => 'approved',
                'approved_at' => $timestamp,
                'approved_by' => $adminId,
                'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Az adatkorrekció automatikusan nem vonható vissza. Visszaállításhoz ellenőrzött mentést használj.');
    }
};
