<?php

namespace App\Actions;

use App\Enums\TrainingSessionStatus;
use App\Models\Participant;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListAttendanceHistory
{
    public function forUser(User $user, array $filters): LengthAwarePaginator
    {
        return $this->paginate($user->participant()->withTrashed()->first(), $filters);
    }

    public function paginate(?Participant $participant, array $filters): LengthAwarePaginator
    {
        return TrainingSession::query()
            ->where('status', TrainingSessionStatus::Completed)
            ->whereHas('attendances', fn ($query) => $query
                ->where('participant_id', $participant?->id)
                ->whereNull('withdrawn_at'))
            ->orderByDesc('starts_at')->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20, ['*'], 'page', $filters['page'] ?? 1)
            ->appends($filters);
    }
}
