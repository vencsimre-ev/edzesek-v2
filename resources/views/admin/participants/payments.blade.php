<section class="list-panel mb-4" aria-labelledby="payments-title">
    <div class="p-3 p-md-4">
        <h2 class="h4 mb-3" id="payments-title">Befizetések és hozott alkalmak</h2>
        <h3 class="h5">Befizetés / hozott alkalmak rögzítése</h3>
        <form method="POST" action="{{ route('admin.participants.payments.store', $participant) }}" class="mt-3" data-payment-form>
            @csrf
            <input type="hidden" name="submission_id" value="{{ old('submission_id', $paymentSubmissionId) }}">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="payment-type" class="form-label">Típus</label>
                    <select id="payment-type" name="type" class="form-select" required data-payment-type>
                        <option value="single" @selected(old('type') === 'single')>Egyszeri alkalom · {{ number_format(config('payments.single_price_huf'), 0, ',', ' ') }} Ft</option>
                        <option value="pass" @selected(old('type') === 'pass') @disabled(! $participant->user_id)>{{ config('payments.pass_quantity') }} alkalmas bérlet · {{ number_format(config('payments.pass_price_huf'), 0, ',', ' ') }} Ft</option>
                        <option value="carryover" @selected(old('type') === 'carryover')>Korábbról hozott alkalmak</option>
                    </select>
                    @if(! $participant->user_id)<div class="form-text">Bérlethez előbb regisztrált fiókot kell kapcsolni a résztvevőhöz.</div>@endif
                </div>
                <div class="col-md-6">
                    <label for="payment-date" class="form-label">Dátum</label>
                    <input id="payment-date" name="occurred_on" type="date" class="form-control" required max="{{ $today }}" value="{{ old('occurred_on', $today) }}">
                </div>
                <div class="col-md-8">
                    <label for="payment-source" class="form-label">Forrás</label>
                    <input id="payment-source" name="source" class="form-control" maxlength="255" required value="{{ old('source') }}" placeholder="Pl. készpénzes befizetés, korábbi terem neve">
                </div>
                <div class="col-md-4" data-payment-quantity>
                    <label for="payment-quantity" class="form-label">Hozott alkalmak száma</label>
                    <input id="payment-quantity" name="quantity" type="number" min="1" max="10000" class="form-control" value="{{ old('quantity') }}">
                    <div class="form-text">Csak korábbról hozott alkalmaknál.</div>
                </div>
                <div class="col-12">
                    <label for="payment-notes" class="form-label">Belső megjegyzés (nem kötelező)</label>
                    <textarea id="payment-notes" name="notes" class="form-control" maxlength="2000" rows="2">{{ old('notes') }}</textarea>
                </div>
            </div>
            <p class="small text-secondary mt-3">A hozott alkalmakhoz nem rögzítünk pénzösszeget. A jóváírás automatikusan rendezi a korábbi fedezetlen alkalmakat.</p>
            <button class="btn btn-primary" type="submit">Rögzítés</button>
        </form>
        <h3 class="h5 mt-4">Korábbi tételek</h3>
        <x-payment-history :payments="$payments" :participant="$participant" :admin="true" />
    </div>
</section>
