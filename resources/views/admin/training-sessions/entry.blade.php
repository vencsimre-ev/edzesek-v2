@php($start = $session->starts_at->setTimezone(config('training.timezone')))
<li class="session-entry">
    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
        <a class="list-link" href="{{ route('admin.training-sessions.show', $session) }}">
            <span class="d-block fs-5 fw-bold">{{ $start->format('Y. m. d.') }}</span>
            <span class="d-block text-body">{{ $start->format('H:i') }}–{{ $session->ends_at->setTimezone(config('training.timezone'))->format('H:i') }}</span>
        </a>
        <span class="list-state is-{{ $session->status->value }}">{{ $session->status->label() }}</span>
    </div>
    <div class="text-secondary">{{ $session->title }}</div>
    <div class="mt-3">
        <strong class="text-nowrap">{{ $session->attendances->count() }} fő</strong>
        @foreach($session->attendances as $attendance)
            @php($nickname = $attendance->participant->user?->nickname)
            @if($loop->first)<span class="mx-1">·</span>@endif
            {{ filled($nickname) ? $nickname : $attendance->participant->name }}@if(!$loop->last),@endif
        @endforeach
    </div>
    @if($session->status === \App\Enums\TrainingSessionStatus::Scheduled)
        <a class="btn btn-outline-secondary btn-sm mt-2" href="{{ route('admin.training-sessions.show', $session) }}#cancel">
            <span class="visually-hidden">Művelet – </span>Elmaradás jelzése
        </a>
    @endif
</li>
