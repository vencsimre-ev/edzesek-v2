@props(['payments', 'admin' => false, 'participant' => null])

<div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th scope="col">Dátum</th><th scope="col">Típus és forrás</th><th scope="col">Alkalom</th><th scope="col">Összeg</th><th scope="col">Állapot</th></tr></thead>
        <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td class="text-nowrap">{{ $payment->occurred_on->format('Y. m. d.') }}</td>
                    <td>
                        {{ $payment->type->label() }}<br><span class="small text-secondary">{{ $payment->source }}</span>
                        @if($admin && $payment->notes)<p class="small mb-0">{{ $payment->notes }}</p>@endif
                    </td>
                    <td>{{ $payment->quantity }}</td>
                    <td class="text-nowrap">{{ $payment->amount_huf === null ? 'Nem ismert' : number_format($payment->amount_huf, 0, ',', ' ').' Ft' }}</td>
                    <td>
                        @if($payment->voided_at)
                            <span class="text-secondary">Érvénytelenítve</span>
                            @if($admin)<p class="small mb-0">{{ $payment->void_reason }}</p>@endif
                        @else
                            <span class="text-success">Rögzítve</span>
                            @if($admin)
                                <details class="mt-2">
                                    <summary class="small">Téves rögzítés javítása</summary>
                                    <form method="POST" action="{{ route('admin.participants.payments.cancel', [$participant, $payment]) }}" class="mt-2">
                                        @csrf
                                        <label class="form-label small" for="void-reason-{{ $payment->id }}">Érvénytelenítés indoka</label>
                                        <input id="void-reason-{{ $payment->id }}" name="void_reason" class="form-control form-control-sm mb-2" maxlength="255" required>
                                        <button class="btn btn-outline-danger btn-sm">Tétel érvénytelenítése</button>
                                    </form>
                                </details>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-secondary">Még nincs rögzített befizetés vagy hozott alkalom.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $payments->links() }}
