<?php

namespace App\Actions;

use App\Enums\TrainingSessionStatus;
use App\Models\Attendance;
use App\Models\Participant;
use App\Models\Payment;

class CalculateParticipantBalance
{
    public function calculate(?Participant $participant): array
    {
        $payments = $participant?->payments()->whereNull('voided_at')->orderBy('occurred_on')->orderBy('id')->get() ?? collect();
        $remaining = $payments->pluck('quantity', 'id')->all();
        $settlements = [];
        $used = 0;
        $reserved = 0;
        $unsettled = 0;
        $attendances = $participant ? $participant->attendances()->with('trainingSession')
            ->whereNull('withdrawn_at')
            ->whereHas('trainingSession', fn ($query) => $query->where('status', '!=', TrainingSessionStatus::Cancelled))
            ->get()->sortBy(fn (Attendance $attendance) => [$attendance->trainingSession->starts_at->format('Y-m-d H:i:s.u'), $attendance->training_session_id])
            : collect();

        // A payment recorded on the roster is dedicated to that attendance first.
        foreach ($payments->whereNotNull('attendance_id') as $payment) {
            $attendance = $attendances->firstWhere('id', $payment->attendance_id);
            if ($attendance) {
                $isCompleted = $attendance->trainingSession->status === TrainingSessionStatus::Completed;
                $remaining[$payment->id]--;
                $used += (int) $isCompleted;
                $reserved += (int) ! $isCompleted;
                $settlements[$attendance->id] = $this->settlement($payment, $isCompleted ? 'settled' : 'reserved');
            }
        }
        foreach ($attendances as $attendance) {
            if ($attendance->trainingSession->status !== TrainingSessionStatus::Completed || isset($settlements[$attendance->id])) {
                continue;
            }
            $payment = $payments->first(fn ($payment) => $remaining[$payment->id] > 0);
            if ($payment) {
                $remaining[$payment->id]--;
                $used++;
                $settlements[$attendance->id] = $this->settlement($payment, 'settled');
            } else {
                $unsettled++;
                $settlements[$attendance->id] = ['state' => 'unsettled', 'payment_id' => null, 'type' => null, 'source' => null, 'label' => 'Rendezetlen alkalom'];
            }
        }

        return [
            'available' => array_sum($remaining),
            'used' => $used,
            'reserved' => $reserved,
            'unsettled' => $unsettled,
            'settlements' => $settlements,
            'session_settlements' => $attendances->filter(fn ($attendance) => isset($settlements[$attendance->id]))
                ->mapWithKeys(fn ($attendance) => [$attendance->training_session_id => $settlements[$attendance->id]])->all(),
        ];
    }

    public function rosterStates(iterable $attendances): array
    {
        $balances = [];
        $states = [];
        foreach ($attendances as $attendance) {
            $participant = $attendance->participant;
            $balance = $balances[$participant->id] ??= $this->calculate($participant);
            $session = $attendance->trainingSession;
            if ($attendance->withdrawn_at || $session->status === TrainingSessionStatus::Cancelled) {
                $states[$attendance->id] = ['label' => 'Nincs alkalomfelhasználás', 'can_pay' => false];

                continue;
            }
            $settlement = $balance['settlements'][$attendance->id] ?? null;
            $covered = $settlement && $settlement['state'] !== 'unsettled';
            $hasCredit = $session->status === TrainingSessionStatus::Scheduled && $balance['available'] > 0;
            $states[$attendance->id] = [
                'label' => $settlement['label'] ?? ($hasCredit ? 'Van felhasználható alkalom' : 'Befizetésre vár'),
                'can_pay' => ! $participant->trashed() && ! $covered && ! $hasCredit,
            ];
        }

        return $states;
    }

    private function settlement(Payment $payment, string $state): array
    {
        return [
            'state' => $state,
            'payment_id' => $payment->id,
            'type' => $payment->type->value,
            'source' => $payment->source,
            'label' => $state === 'reserved' ? 'Egyszeri befizetés rögzítve' : 'Rendezve · '.$payment->type->label(),
        ];
    }
}
