<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $approvalStudentId = 7; // Gajdics Anikó: email-megerősítést és adminjóváhagyást kap.
        $adminId = 3; // A jóváhagyó adminfiók; az összevonás nem törli és nem módosítja.

        $merges = [
            [
                'source_id' => 16, // Kinga vendég: részvételei és befizetései átkerülnek, ez a résztvevő törlődik.
                'target_id' => 25, // kinga oravecz: a megmaradó, regisztrált résztvevő.
                'student_id' => 8, // kinga oravecz fiókja: beceneve a vendég neve (Kinga) lesz.
            ],
            [
                'source_id' => 17, // Nati vendég: részvételei és befizetései átkerülnek, ez a résztvevő törlődik.
                'target_id' => 23, // Nagy Natália: a megmaradó, regisztrált résztvevő.
                'student_id' => 6, // Nagy Natália fiókja: beceneve a vendég neve (Nati) lesz.
            ],
            [
                'source_id' => 18, // Liza vendég: részvételei és befizetései átkerülnek, ez a résztvevő törlődik.
                'target_id' => 26, // Slezák Izabella: a megmaradó, regisztrált résztvevő.
                'student_id' => 9, // Slezák Izabella fiókja: beceneve a vendég neve (Liza) lesz.
            ],
            [
                'source_id' => 19, // Anikó vendég: részvételei és befizetései átkerülnek, ez a résztvevő törlődik.
                'target_id' => 24, // Gajdics Anikó: a megmaradó, regisztrált résztvevő.
                'student_id' => 7, // Gajdics Anikó fiókja: beceneve a vendég neve (Anikó) lesz, majd jóváhagyást kap.
            ],
            [
                'source_id' => 27, // A teljes nevű vendég adatai a 25-öshöz kerülnek, a 27-es törlődik.
                'target_id' => 25, // A 16-os vendégtől átvett becenév megmarad.
                'student_id' => 8, // A 25-ös résztvevő kapcsolt fiókja.
                'keep_nickname' => true,
            ],
            [
                'source_id' => 28, // A teljes nevű vendég adatai a 26-oshoz kerülnek, a 28-as törlődik.
                'target_id' => 26, // A 18-as vendégtől átvett becenév megmarad.
                'student_id' => 9, // A 26-os résztvevő kapcsolt fiókja.
                'keep_nickname' => true,
            ],
        ];

        DB::transaction(function () use ($merges, $approvalStudentId, $adminId): void {
            foreach ($merges as $merge) {
                $this->mergeParticipant($merge['source_id'], $merge['target_id'], $merge['student_id'], $merge['keep_nickname'] ?? false);
            }

            $admin = DB::table('users')->where('id', $adminId)->lockForUpdate()->first();
            if (! $admin || $admin->role !== 'admin' || $admin->approval_status !== 'approved'
                || $admin->email_verified_at === null) {
                throw new RuntimeException('A 3-as jóváhagyó fióknak megerősített, jóváhagyott adminnak kell lennie.');
            }

            $student = DB::table('users')->where('id', $approvalStudentId)->first();
            $now = now();
            DB::table('users')->where('id', $approvalStudentId)->update([
                'email_verified_at' => $student->email_verified_at ?? $now,
                'approval_status' => 'approved',
                'approved_at' => $now,
                'approved_by' => $adminId,
                'updated_at' => $now,
            ]);
        });
    }

    private function mergeParticipant(int $sourceId, int $targetId, int $studentId, bool $keepNickname): void
    {
        $source = DB::table('participants')->where('id', $sourceId)->lockForUpdate()->first();
        $target = DB::table('participants')->where('id', $targetId)->lockForUpdate()->first();
        $student = DB::table('users')->where('id', $studentId)->lockForUpdate()->first();

        if (! $source || $source->user_id !== null || $source->deleted_at !== null
            || ! $target || $target->user_id !== $studentId || $target->deleted_at !== null
            || ($keepNickname && $source->name !== $target->name)
            || ! $student || $student->role !== 'student') {
            throw new RuntimeException('Az adatkorrekcióhoz várt résztvevők vagy a fiókkapcsolat nem megfelelőek.');
        }

        $sourceSessions = DB::table('attendances')->where('participant_id', $sourceId)
            ->select('training_session_id');

        if (DB::table('attendances')->where('participant_id', $targetId)
            ->whereIn('training_session_id', $sourceSessions)->exists()) {
            throw new RuntimeException("A {$sourceId} → {$targetId} összevonásnál közös edzésen van részvétel, kézi egyeztetés szükséges.");
        }

        $now = now();

        DB::table('attendances')->where('participant_id', $sourceId)->update([
            'participant_id' => $targetId,
            'updated_at' => $now,
        ]);
        DB::table('payments')->where('participant_id', $sourceId)->update([
            'participant_id' => $targetId,
            'updated_at' => $now,
        ]);
        if (! $keepNickname) {
            DB::table('users')->where('id', $studentId)->update([
                'nickname' => $source->name,
                'updated_at' => $now,
            ]);
        }
        DB::table('participants')->where('id', $sourceId)->delete();
    }

    public function down(): void
    {
        throw new RuntimeException('Az adatkorrekció automatikusan nem vonható vissza. Visszaállításhoz ellenőrzött mentést használj.');
    }
};
