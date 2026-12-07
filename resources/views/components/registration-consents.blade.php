@props(['prefix' => ''])

<div class="form-check mb-3">
    <input class="form-check-input @error('privacy_accepted') is-invalid @enderror" type="checkbox" id="{{ $prefix }}privacy_accepted" name="privacy_accepted" value="1" required @checked(old('privacy_accepted'))>
    <label class="form-check-label" for="{{ $prefix }}privacy_accepted">
        Megismertem és elfogadom az <a href="{{ route('privacy') }}" target="_blank" rel="noopener">adatkezelési tájékoztatót</a>.
    </label>
    @error('privacy_accepted')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="form-check mb-3">
    <input class="form-check-input @error('terms_accepted') is-invalid @enderror" type="checkbox" id="{{ $prefix }}terms_accepted" name="terms_accepted" value="1" required @checked(old('terms_accepted'))>
    <label class="form-check-label" for="{{ $prefix }}terms_accepted">
        Elfogadom a <a href="{{ route('terms') }}" target="_blank" rel="noopener">részvételi feltételeket</a>.
    </label>
    @error('terms_accepted')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
