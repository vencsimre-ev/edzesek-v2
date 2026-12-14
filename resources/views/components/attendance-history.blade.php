@props(['sessions', 'admin' => false, 'balance' => null])

<p class="fs-5">Összes részvétel: <strong>{{ $sessions->total() }} alkalom</strong></p>
<p class="text-secondary small">A megtartott edzéseken rögzített, nem visszavont részvételek.</p>
@if($sessions->total() > 0)
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th scope="col">Időpont</th>
                    <th scope="col">Edzés</th>
                    <th scope="col">Helyszín</th>
                    @if($balance !== null)<th scope="col">Elszámolás</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($sessions as $session)
                    <tr>
                        <td class="text-nowrap">
                            <time datetime="{{ $session->starts_at->toISOString() }}">{{ $session->starts_at->setTimezone(config('training.timezone'))->format('Y. m. d. H:i') }}</time>–{{ $session->ends_at->setTimezone(config('training.timezone'))->format('H:i') }}
                        </td>
                        <td>
                            @if($admin)
                                <a href="{{ route('admin.training-sessions.show', $session) }}">{{ $session->title }}</a>
                            @else
                                {{ $session->title }}
                            @endif
                        </td>
                        <td>{{ $session->location }}</td>
                        @if($balance !== null)<td>{{ $balance['session_settlements'][$session->id]['label'] ?? 'Rendezetlen alkalom' }}</td>@endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $balance !== null ? 4 : 3 }}">Ezen az oldalon nincs megjeleníthető részvétel.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $sessions->links() }}
@else
    <p class="mb-0">Még nincs rögzített részvétel megtartott edzésen.</p>
@endif
