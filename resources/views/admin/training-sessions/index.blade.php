@extends('layouts.app')
@section('title', 'Edzések | '.config('app.public_name'))
@section('content')
<div class="admin-list session-index">
<header class="d-flex align-items-center justify-content-between gap-2 mb-3">
    <h1 class="h3 fw-bold mb-0">Edzések <span class="list-total">{{ $sessions->total() }}</span></h1>
    <a class="btn btn-primary" href="{{ route('admin.training-sessions.create') }}"><span aria-hidden="true">＋</span> Új edzés</a>
</header>
<div class="list-panel mb-3">
<details class="list-tools" @if(filled($filters['status'] ?? null) || filled($filters['starts_from'] ?? null) || filled($filters['starts_before'] ?? null)) open @endif>
    <summary class="fw-semibold">Szűrés</summary>
<form method="GET" class="row g-3 align-items-end mt-1">
    <div class="col-md-6">
        <label for="status" class="form-label">Állapot</label>
        <select id="status" name="status" class="form-select">
            <option value="">Összes állapot</option>
            @foreach(\App\Enums\TrainingSessionStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label for="starts_from" class="form-label">Kezdés ettől (beleértve)</label>
        <input id="starts_from" name="starts_from" type="datetime-local" step="60" class="form-control" value="{{ $filters['starts_from'] ?? '' }}">
    </div>
    <div class="col-md-6">
        <label for="starts_before" class="form-label">Kezdés eddig (kizárva)</label>
        <input id="starts_before" name="starts_before" type="datetime-local" step="60" class="form-control" value="{{ $filters['starts_before'] ?? '' }}">
    </div>
    <div class="col-md-6 d-flex gap-2">
        <button class="btn btn-primary">Szűrés</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.training-sessions.index') }}">Összes</a>
    </div>
</form>
</details>
<ul class="list-unstyled mb-0">
    @forelse($sessions as $session)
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
    @empty
        <li class="session-entry text-center text-secondary py-5">Nincs megjeleníthető edzés.</li>
    @endforelse
</ul>
</div>
{{ $sessions->links() }}
</div>
@endsection
