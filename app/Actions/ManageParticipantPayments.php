<?php

namespace App\Actions;

use App\Enums\PaymentType;
use App\Enums\TrainingSessionStatus;
use App\Models\Attendance;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ManageParticipantPayments
{
    public function paginate(?Participant $participant, int $perPage = 20, int $page = 1, string $pageName = 'page'): LengthAwarePaginator
    {
        return Payment::query()->where('participant_id', $participant?->id)->orderByDesc('occurred_on')->orderByDesc('id')
            ->paginate($perPage, ['*'], $pageName, $page);
    }

    public function create(Participant $participant, array $data, User $admin): Payment
    {
        Gate::forUser($admin)->authorize('create', [Payment::class, $participant]);

        return DB::transaction(function () use ($participant, $data, $admin) {
            $this->serializeWrites($participant);
            $existing = Payment::query()->where('submission_id', $data['submission_id'])->first();
            if ($existing) {
                if ($existing->participant_id !== $participant->id || $existing->type->value !== $data['type']
                    || $existing->occurred_on->format('Y-m-d') !== $data['occurred_on'] || $existing->source !== $data['source']
                    || $existing->notes !== ($data['notes'] ?? null)
                    || ($existing->type === PaymentType::Carryover && $existing->quantity !== (int) $data['quantity'])) {
                    throw new ConflictHttpException('Ezzel a küldésazonosítóval már másik tételt rögzítettek.');
                }

                return $existing;
            }
            $current = $participant->fresh();
            if (! $current || $current->trashed()) {
                throw new ConflictHttpException('Archivált résztvevőhöz nem rögzíthető befizetés.');
            }
            $type = PaymentType::from($data['type']);
            if ($type === PaymentType::Pass && ! $current->user_id) {
                throw ValidationException::withMessages(['type' => 'Bérlet csak regisztrált fiókhoz kapcsolt résztvevőnek rögzíthető.']);
            }

            return $this->record($participant, $data, $type, $admin);
        }, 5);
    }

    public function settle(TrainingSession $session, Attendance $attendance, User $admin): Payment
    {
        Gate::forUser($admin)->authorize('update', $session);
        abort_unless($attendance->training_session_id === $session->id, 404);
        Gate::forUser($admin)->authorize('create', [Payment::class, $attendance->participant]);

        return DB::transaction(function () use ($session, $attendance, $admin) {
            $this->serializeWrites($attendance->participant);
            $current = Attendance::query()->with(['trainingSession', 'participant'])->findOrFail($attendance->id);
            abort_unless($current->training_session_id === $session->id, 404);
            if ($current->withdrawn_at || $current->trainingSession->status === TrainingSessionStatus::Cancelled || $current->participant->trashed()) {
                throw new ConflictHttpException('Visszavont, elmaradt vagy archivált részvételhez nem rögzíthető befizetés.');
            }
            $existing = $current->payments()->whereNull('voided_at')->first();
            if ($existing) {
                return $existing;
            }
            $balance = app(CalculateParticipantBalance::class)->calculate($current->participant);
            if (isset($balance['settlements'][$current->id]) && $balance['settlements'][$current->id]['state'] !== 'unsettled') {
                throw new ConflictHttpException('Ezt a részvételt már fedezi egy korábbi jóváírás.');
            }
            if ($current->trainingSession->status === TrainingSessionStatus::Scheduled && $balance['available'] > 0) {
                throw new ConflictHttpException('A résztvevőnek már van felhasználható alkalma.');
            }

            return $this->record($current->participant, [
                'occurred_on' => now(config('training.timezone'))->format('Y-m-d'),
                'source' => 'Edzés névsorában rögzített egyszeri befizetés',
                'submission_id' => (string) Str::uuid(),
            ], PaymentType::Single, $admin, $current);
        }, 5);
    }

    public function cancel(Participant $participant, Payment $payment, string $reason, User $admin): Payment
    {
        abort_unless($payment->participant_id === $participant->id, 404);
        Gate::forUser($admin)->authorize('cancel', $payment);

        return DB::transaction(function () use ($participant, $payment, $reason, $admin) {
            $this->serializeWrites($participant);
            Payment::query()->whereKey($payment->id)->whereNull('voided_at')->update([
                'voided_at' => now(), 'voided_by' => $admin->id, 'void_reason' => $reason,
            ]);

            return $payment->fresh();
        }, 5);
    }

    private function serializeWrites(Participant $participant): void
    {
        // SQLite: acquire the write lock before reading balances or idempotency keys.
        Participant::withTrashed()->whereKey($participant->id)->update(['updated_at' => now()]);
    }

    private function record(Participant $participant, array $data, PaymentType $type, User $admin, ?Attendance $attendance = null): Payment
    {
        $payment = new Payment;
        $payment->participant_id = $participant->id;
        $payment->attendance_id = $attendance?->id;
        $payment->type = $type;
        $payment->occurred_on = $data['occurred_on'];
        $payment->source = $data['source'];
        $payment->quantity = match ($type) {
            PaymentType::Single => 1,
            PaymentType::Pass => config('payments.pass_quantity'),
            PaymentType::Carryover => (int) $data['quantity'],
        };
        $payment->amount_huf = match ($type) {
            PaymentType::Single => config('payments.single_price_huf'),
            PaymentType::Pass => config('payments.pass_price_huf'),
            PaymentType::Carryover => null,
        };
        $payment->notes = $data['notes'] ?? null;
        $payment->submission_id = $data['submission_id'];
        $payment->recorded_by = $admin->id;
        $payment->save();

        return $payment;
    }
}
