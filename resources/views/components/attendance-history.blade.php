@props(['sessions', 'admin' => false, 'balance' => null])

<p class="fs-5">Összes részvétel: <strong>{{ $sessions->total() }} alkalom</strong></p>
<p class="text-secondary small">A megtartott edzéseken rögzített, nem visszavont részvételek.</p>
@if($sessions->total() > 0)
    <ul class="attendance-history list-unstyled mb-3">
        @forelse($sessions as $session)
            @php($start = $session->starts_at->setTimezone(config('training.timezone')))
            <li class="attendance-entry session-entry">
                <div>
                    @if($admin)
                        <a class="list-link d-block" href="{{ route('admin.training-sessions.show', $session) }}">
                            <time class="d-block fs-5 fw-bold" datetime="{{ $session->starts_at->toISOString() }}">{{ $start->format('Y. m. d.') }}</time>
                            <span>{{ $session->title }}</span>
                        </a>
                    @else
                        <time class="d-block fs-5 fw-bold" datetime="{{ $session->starts_at->toISOString() }}">{{ $start->format('Y. m. d.') }}</time>
                        <div class="fw-semibold">{{ $session->title }}</div>
                    @endif
                    <div>{{ $start->format('H:i') }}–{{ $session->ends_at->setTimezone(config('training.timezone'))->format('H:i') }}</div>
                    <div class="text-secondary">{{ $session->location }}</div>
                </div>
                @if($balance !== null)
                    @php($settlement = $balance['session_settlements'][$session->id] ?? null)
                    <span @class(['list-state attendance-settlement', 'is-completed' => ($settlement['state'] ?? null) === 'settled', 'is-unsettled' => ($settlement['state'] ?? 'unsettled') === 'unsettled'])>{{ $settlement['label'] ?? 'Rendezetlen alkalom' }}</span>
                @endif
            </li>
        @empty
            <li class="session-entry text-secondary">Ezen az oldalon nincs megjeleníthető részvétel.</li>
        @endforelse
    </ul>
    {{ $sessions->links() }}
@else
    <p class="mb-0">Még nincs rögzített részvétel megtartott edzésen.</p>
@endif
