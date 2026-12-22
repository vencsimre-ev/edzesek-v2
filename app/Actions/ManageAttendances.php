<?php

namespace App\Actions;

use App\Enums\AttendanceEventType;
use App\Enums\Role;
use App\Enums\TrainingSessionStatus;
use App\Models\Attendance;
use App\Models\Participant;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ManageAttendances
{
    private const CHECK_IN_BUFFER_HOURS = 2;

    public function paginate(TrainingSession $session, int $perPage = 20, int $page = 1): LengthAwarePaginator
    {
        return $session->attendances()->withCount('payments')->with(['participant:id,name,deleted_at', 'creator:id,name', 'events.performer:id,name'])
            ->orderBy('id')->paginate($perPage, ['*'], 'page', $page);
    }

    public function candidates(TrainingSession $session, ?string $search = null, int $page = 1): LengthAwarePaginator
    {
        return Participant::query()->select(['id', 'name'])
            ->when(filled($search), fn ($query) => $query->whereRaw('instr(lower(name), lower(?)) > 0', [$search]))
            ->whereDoesntHave('attendances', fn ($query) => $query->where('training_session_id', $session->id))
            ->orderBy('name')->orderBy('id')->paginate(20, ['*'], 'participants_page', $page);
    }

    public function add(TrainingSession $session, array $data, ?User $creator): Attendance
    {
        try {
            return DB::transaction(function () use ($session, $data, $creator) {
                $current = TrainingSession::query()->findOrFail($session->id);
                if ($current->status === TrainingSessionStatus::Cancelled) {
                    throw new ConflictHttpException('Elmaradt edzéshez nem adható részvétel.');
                }
                $submissionId = $data['submission_id'] ?? null;
                if ($submissionId && Attendance::query()->where('submission_id', $submissionId)->exists()) {
                    throw new ConflictHttpException('Ezt a vendéget ezzel az űrlappal már hozzáadtad.');
                }
                if (isset($data['participant_id'])) {
                    $participant = Participant::query()->find($data['participant_id']);
                    if (! $participant) {
                        throw ValidationException::withMessages(['participant_id' => 'Csak meglévő, aktív résztvevő választható.']);
                    }
                } else {
                    $participant = app(ManageParticipants::class)->create(['name' => $data['name']]);
                }
                $attendance = new Attendance;
                $attendance->training_session_id = $current->id;
                $attendance->participant_id = $participant->id;
                $attendance->created_by = $creator?->id;
                $attendance->submission_id = $submissionId;
                $attendance->save();

                return $attendance->load('participant:id,name,deleted_at');
            }, 5);
        } catch (UniqueConstraintViolationException) {
            throw new ConflictHttpException('A résztvevő már szerepel az edzés névsorában, vagy ezt a vendégűrlapot már elküldted.');
        }
    }

    public function remove(TrainingSession $session, Attendance $attendance): void
    {
        abort_unless($attendance->training_session_id === $session->id, 404);
        if (! Attendance::query()->whereKey($attendance->id)->whereNull('withdrawn_at')->whereDoesntHave('events')->whereDoesntHave('payments')->delete()) {
            Attendance::query()->findOrFail($attendance->id);
            throw new ConflictHttpException('A részvételi vagy befizetési előzmény megmarad, nem törölhető.');
        }
    }

    public function restore(TrainingSession $session, Attendance $attendance, User $admin): Attendance
    {
        Gate::forUser($admin)->authorize('update', $session);
        abort_unless($attendance->training_session_id === $session->id, 404);

        return DB::transaction(function () use ($session, $attendance, $admin) {
            $currentSession = TrainingSession::query()->findOrFail($session->id);
            if ($currentSession->status === TrainingSessionStatus::Cancelled) {
                throw new ConflictHttpException('Elmaradt edzésre nem állítható vissza részvétel.');
            }
            $current = $currentSession->attendances()->whereKey($attendance->id)->firstOrFail();
            $this->recordRestoration($current, $admin);

            return $current->fresh()->load(['participant:id,name,deleted_at', 'events.performer:id,name']);
        }, 5);
    }

    public function checkInSessions(bool $includeCancelled = false): Builder
    {
        $now = now(config('training.timezone'));
        $today = $now->copy()->startOfDay()->utc()->format('Y-m-d H:i:s');
        $recentEnd = $now->copy()->utc()->subHours(self::CHECK_IN_BUFFER_HOURS)->format('Y-m-d H:i:s');

        return TrainingSession::query()->when(! $includeCancelled, fn ($query) => $query->where('status', '!=', TrainingSessionStatus::Cancelled))
            ->where(fn ($query) => $query->where('starts_at', '>=', $today)->orWhere('ends_at', '>=', $recentEnd))
            ->where('starts_at', '<=', $now->copy()->utc()->addWeeks(8)->format('Y-m-d H:i:s.u'));
    }

    public function publicSessions(?User $user): array
    {
        $sessions = $this->checkInSessions(includeCancelled: true)
            ->orderBy('starts_at')->orderBy('id')->get(['id', 'starts_at', 'ends_at', 'location', 'status']);
        $participant = $user?->participant()->withTrashed()->first();
        $ownAttendances = $participant?->attendances()->whereIn('training_session_id', $sessions->modelKeys())
            ->get(['training_session_id', 'withdrawn_at'])->keyBy('training_session_id') ?? collect();

        return compact('sessions', 'ownAttendances');
    }

    public function claimCheckInPrompt(?User $user, ?TrainingSession $session = null): ?TrainingSession
    {
        if (! $user || $user->role !== Role::Student || ! $user->hasVerifiedEmail() || ! $user->isApproved()
            || ! $user->participant()->exists()) {
            return null;
        }

        $session ??= $this->checkInSessions()->orderBy('starts_at')->orderBy('id')->get()
            ->first(fn ($session) => $this->checkInWindow($session)['check_in_open']);
        $window = $this->checkInWindow($session);
        if (! $window['check_in_open'] || $session->status === TrainingSessionStatus::Cancelled) {
            return null;
        }

        $key = 'check-in-prompt:'.$user->id.':'.$session->id;

        return Cache::add($key, true, $window['closes_at']->addDay()) ? $session : null;
    }

    public function checkInPage(?int $selectedId, ?User $user, Session $browser): array
    {
        $sessions = $this->checkInSessions()->orderBy('starts_at')->orderBy('id')->get();
        $selected = $selectedId === null
            ? ($sessions->first(fn ($session) => $this->checkInWindow($session)['check_in_open']) ?? $sessions->first())
            : $sessions->find($selectedId);
        if ($selectedId !== null && ! $selected) {
            throw ValidationException::withMessages(['training_session_id' => 'Ez az edzés most nem választható.']);
        }

        $participant = $user?->participant()->withTrashed()->first();
        $attendance = $selected && $participant ? $selected->attendances()->where('participant_id', $participant->id)->first() : null;

        return [
            'sessions' => $sessions,
            'selected' => $selected,
            'name' => $user?->name,
            'already_recorded' => $attendance !== null,
            'withdrawn_at' => $attendance?->withdrawn_at,
            'retry_after' => RateLimiter::availableIn($this->checkInKey($browser)),
        ] + $this->checkInWindow($selected);
    }

    public function checkIn(array $data, ?User $user, Session $browser): array
    {
        $key = $this->checkInKey($browser);

        $result = Cache::lock($key.':lock', 10)->get(function () use ($data, $user, $key) {
            abort_if($user && (! $user->hasVerifiedEmail() || ! $user->isApproved()), 403, 'Megerősített, jóváhagyott fiók szükséges.');
            $participant = $user?->participant()->withTrashed()->first();
            abort_if($participant?->trashed() || ($user && ! $participant && ! $user->isAdmin()),
                403, 'A fiókhoz nem tartozik aktív résztvevő. Kérj segítséget az edzőtől.');

            $result = DB::transaction(function () use ($data, $user, $participant, $key) {
                $selected = $this->checkInSessions()->whereKey($data['training_session_id'])->first();
                if (! $selected) {
                    throw ValidationException::withMessages(['training_session_id' => 'Ez az edzés most nem választható.']);
                }
                $window = $this->checkInWindow($selected);
                if (! $window['check_in_open']) {
                    throw ValidationException::withMessages(['training_session_id' => 'Jelenleg zárva van a részvétel rögzítése. Az edzés előtt és után két órával, valamint az edzés alatt lehetséges.']);
                }
                $attendance = $participant ? $selected->attendances()->where('participant_id', $participant->id)->first() : null;
                $alreadyRecorded = $attendance !== null;
                $restored = false;
                if (! $alreadyRecorded) {
                    $remaining = RateLimiter::availableIn($key);
                    abort_if($remaining > 0, 429, 'Új beküldés előtt várj még '.$remaining.' másodpercet.', ['Retry-After' => (string) $remaining]);
                    if ($user && ! $participant) {
                        $participant = $user->participant()->firstOrCreate([], ['name' => $user->name, 'email' => $user->email]);
                    }
                    $this->add($selected, $participant ? ['participant_id' => $participant->id] : [
                        'name' => $data['name'], 'submission_id' => $data['submission_id'],
                    ], $user);
                } elseif ($user && $attendance->withdrawn_at !== null) {
                    $restored = $this->recordRestoration($attendance, $user);
                    $attendance->refresh();
                }

                return [
                    'selected' => $selected,
                    'already_recorded' => $alreadyRecorded,
                    'withdrawn_at' => $attendance?->withdrawn_at,
                    'message' => match (true) {
                        $restored => 'Újra rögzítettük a részvételedet.',
                        $alreadyRecorded => 'Erre az edzésre már rögzítettük a részvételedet.',
                        default => 'Rögzítettük a részvételedet.',
                    },
                ] + $window;
            }, 5);
            if (! $result['already_recorded']) {
                RateLimiter::hit($key, 60);
            }

            return $result + [
                'retry_after' => RateLimiter::availableIn($key),
            ];
        });
        abort_if($result === false, 429, 'Egy beküldés már folyamatban van. Próbáld újra egy pillanat múlva.', ['Retry-After' => '1']);

        return $result;
    }

    public function withdraw(array $data, User $user, Session $browser): array
    {
        abort_unless($user->hasVerifiedEmail() && $user->isApproved(), 403);

        return DB::transaction(function () use ($data, $user, $browser) {
            $selected = $this->checkInSessions()->whereKey($data['training_session_id'])->firstOrFail();
            $participant = $user->participant()->withTrashed()->first();
            abort_unless($participant, 404);
            $attendance = $selected->attendances()->where('participant_id', $participant->id)->firstOrFail();
            $this->recordWithdrawal($attendance, $user);

            return [
                'selected' => $selected,
                'already_recorded' => true,
                'withdrawn_at' => Attendance::query()->findOrFail($attendance->id)->withdrawn_at,
                'retry_after' => RateLimiter::availableIn($this->checkInKey($browser)),
                'message' => 'Visszavontad a részvételedet. Az előzménye megmaradt.',
            ] + $this->checkInWindow($selected);
        }, 5);
    }

    public function withdrawAsAdmin(TrainingSession $session, Attendance $attendance, User $admin): Attendance
    {
        Gate::forUser($admin)->authorize('update', $session);
        abort_unless($attendance->training_session_id === $session->id, 404);

        return DB::transaction(function () use ($session, $attendance, $admin) {
            $current = $session->attendances()->whereKey($attendance->id)->firstOrFail();
            $this->recordWithdrawal($current, $admin);

            return $current->fresh()->load(['participant:id,name,deleted_at', 'events.performer:id,name']);
        }, 5);
    }

    private function recordRestoration(Attendance $attendance, User $actor): bool
    {
        if ($attendance->withdrawn_at === null) {
            return false;
        }
        if ($attendance->participant->trashed()) {
            throw new ConflictHttpException('Archivált résztvevő nem állítható vissza a névsorba.');
        }
        $changed = Attendance::query()->whereKey($attendance->id)->whereNotNull('withdrawn_at')->update(['withdrawn_at' => null]);
        if ($changed) {
            $attendance->events()->create(['type' => AttendanceEventType::Restored, 'performed_by' => $actor->id]);
        }

        return (bool) $changed;
    }

    private function recordWithdrawal(Attendance $attendance, User $actor): void
    {
        $changed = Attendance::query()->whereKey($attendance->id)->whereNull('withdrawn_at')->update(['withdrawn_at' => now()->utc()]);
        if ($changed) {
            $attendance->events()->create(['type' => AttendanceEventType::Withdrawn, 'performed_by' => $actor->id]);
        }
    }

    private function checkInWindow(?TrainingSession $session): array
    {
        $opensAt = $session?->starts_at->subHours(self::CHECK_IN_BUFFER_HOURS);
        $closesAt = $session?->ends_at->addHours(self::CHECK_IN_BUFFER_HOURS);

        return [
            'opens_at' => $opensAt,
            'closes_at' => $closesAt,
            'check_in_open' => $session !== null && now()->betweenIncluded($opensAt, $closesAt),
        ];
    }

    private function checkInKey(Session $browser): string
    {
        if (! $browser->has('check_in_browser_id')) {
            $browser->put('check_in_browser_id', (string) Str::uuid());
        }

        return 'attendance-check-in:'.hash('sha256', $browser->get('check_in_browser_id'));
    }
}
