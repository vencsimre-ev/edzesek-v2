@extends('layouts.public')
@section('title', 'Edzésre jöttem | '.config('app.public_name'))
@section('content')
    <div class="landing-card public-form-card mx-auto text-center">
        <span class="landing-eyebrow">Fless!Buda · mászóedzés</span>
        <h1 class="h3 mb-4">Edzésre jöttem</h1>
        @if($selected)
            <div class="mb-4">
                <p class="fs-5 mb-1">{{ $selected->starts_at->setTimezone(config('training.timezone'))->format('Y. m. d. H:i') }}–{{ $selected->ends_at->setTimezone(config('training.timezone'))->format('H:i') }}</p>
                <p>{{ $selected->location }}</p>
            </div>
            <form method="GET" action="{{ route('check-in.index') }}" id="check-in-picker-form" class="mb-4">
                <label for="training_session_id" class="form-label">Edzés</label>
                <div class="check-in-picker d-flex gap-2">
                    <select id="training_session_id" name="training_session_id" class="form-select">
                        @foreach($sessions as $session)
                            <option value="{{ $session->id }}" @selected($session->id === $selected->id)>{{ $session->starts_at->setTimezone(config('training.timezone'))->format('Y. m. d. H:i') }}–{{ $session->ends_at->setTimezone(config('training.timezone'))->format('H:i') }} · {{ $session->location }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-outline-secondary" type="submit">Kiválasztás</button>
                </div>
                <noscript><p class="form-text mb-0">Másik edzés betöltéséhez nyomd meg a Kiválasztás gombot.</p></noscript>
            </form>
            @if($already_recorded)
                @if($withdrawn_at)
                    <p class="alert alert-secondary">Erre az edzésre visszavontad a részvételedet. A rögzítési időszakban újra jelezheted a részvételedet.</p>
                @else
                    <p class="alert alert-success">Erre az edzésre már rögzítettük a részvételedet.</p>
                    @auth
                        <form method="POST" action="{{ route('check-in.withdraw') }}" id="check-in-withdraw-form" class="mb-4">
                            @csrf
                            <input type="hidden" name="training_session_id" value="{{ $selected->id }}">
                            <button class="btn btn-outline-danger" type="submit">Mégsem veszek részt</button>
                        </form>
                    @endauth
                @endif
            @endif
            <div class="alert alert-secondary text-start" role="status" id="check-in-closed" @if($check_in_open) hidden @endif>
                <strong class="d-block mb-1">Jelenleg zárva van a részvétel rögzítése.</strong>
                <p class="mb-1">Az edzés előtt 2 órával nyílik meg, és a befejezés után 2 órával zárul.</p>
                <p class="mb-0 small">Rögzítési időszak: {{ $opens_at->setTimezone(config('training.timezone'))->format('Y. m. d. H:i') }} – {{ $closes_at->setTimezone(config('training.timezone'))->format('Y. m. d. H:i') }}</p>
            </div>
            <form method="POST" action="{{ route('check-in.store') }}" id="check-in-form" data-already-recorded="{{ $already_recorded ? '1' : '0' }}" data-withdrawn="{{ $withdrawn_at ? '1' : '0' }}"
                data-opens-at="{{ $opens_at->getTimestampMs() }}" data-closes-at="{{ $closes_at->getTimestampMs() }}" data-server-now="{{ now()->getTimestampMs() }}">
                @csrf
                <input type="hidden" name="training_session_id" value="{{ $selected->id }}">
                @auth
                    <p class="fs-5 fw-semibold">{{ $name }}</p>
                @else
                    <input type="hidden" name="submission_id" value="{{ old('submission_id', $submissionId) }}">
                    <div class="mb-3">
                        <label for="check-in-name" class="form-label fw-semibold">Név</label>
                        <input id="check-in-name" name="name" class="form-control" maxlength="255" autocomplete="name" required value="{{ old('name') }}">
                        <div class="form-text">Segíts, hogy megjegyezzelek! (^_^)</div>
                    </div>
                @endauth
                <button class="btn btn-primary btn-lg" type="submit" @disabled(! $check_in_open || (!$withdrawn_at && ($retry_after > 0 || $already_recorded)))>{{ $withdrawn_at ? 'Mégis részt veszek!' : 'Részt veszek!' }}</button>
                <p class="small text-secondary mt-3" data-check-in-cooldown="{{ $retry_after }}" @if($retry_after === 0 || $withdrawn_at) hidden @endif>
                    Új beküldés <span data-check-in-seconds>{{ $retry_after }}</span> másodperc múlva.
                </p>
            </form>
        @else
            <p class="alert alert-info">Most nincs választható edzés. Kérj segítséget az edzőtől.</p>
        @endif
    </div>
@endsection
