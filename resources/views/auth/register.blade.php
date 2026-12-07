@extends('layouts.public')
@section('title', 'Regisztráció | '.config('app.public_name'))
@section('content')
@php
    $googleEnabled = config('services.google.client_id') && config('services.google.client_secret');
    $emailActive = ! $googleEnabled || old('registration_method') === 'email'
        || $errors->hasAny(['name', 'email', 'password', 'password_confirmation']);
@endphp
<div class="landing-card public-form-card mx-auto">
    <span class="landing-eyebrow">Fless!Buda · mászóedzés</span>
    <h1 class="h3 mb-4">Regisztráció</h1>
    <p>A hozzáféréshez email-megerősítés és admin jóváhagyás szükséges.</p>
    @if($googleEnabled)
        <div class="nav nav-pills nav-fill registration-tabs mb-4" role="tablist" aria-label="Regisztráció módja">
            <button class="nav-link {{ $emailActive ? '' : 'active' }}" id="google-registration-tab" data-bs-toggle="pill" data-bs-target="#google-registration" type="button" role="tab" aria-controls="google-registration" aria-selected="{{ $emailActive ? 'false' : 'true' }}">Google-fiókkal</button>
            <button class="nav-link {{ $emailActive ? 'active' : '' }}" id="email-registration-tab" data-bs-toggle="pill" data-bs-target="#email-registration" type="button" role="tab" aria-controls="email-registration" aria-selected="{{ $emailActive ? 'true' : 'false' }}">E-mail címmel</button>
        </div>
    @endif
    <div class="tab-content">
        @if($googleEnabled)
            <div class="tab-pane {{ $emailActive ? '' : 'show active' }}" id="google-registration" role="tabpanel" aria-labelledby="google-registration-tab" tabindex="0">
                <p class="text-secondary">Hozd létre a fiókodat egyszerűen a Google-fiókoddal.</p>
                <form method="POST" action="{{ route('google.register') }}">
                    @csrf
                    <input type="hidden" name="registration_method" value="google">
                    <x-registration-consents prefix="google-" />
                    <button type="submit" class="btn btn-primary w-100">Folytatás Google-fiókkal</button>
                </form>
            </div>
        @endif
        <div class="{{ $googleEnabled ? 'tab-pane' : '' }} {{ $emailActive ? 'show active' : '' }}" id="email-registration" @if($googleEnabled) role="tabpanel" aria-labelledby="email-registration-tab" tabindex="0" @endif>
            <form method="POST" action="{{ route('register.store') }}">
                @csrf
                <input type="hidden" name="registration_method" value="email">
                <x-auth-input name="name" label="Név" autocomplete="name" />
                <x-auth-input name="email" label="E-mail cím" type="email" autocomplete="username" />
                <x-auth-input name="password" label="Jelszó (legalább 8 karakter)" type="password" autocomplete="new-password" />
                <x-auth-input name="password_confirmation" label="Jelszó megerősítése" type="password" autocomplete="new-password" />
                <x-registration-consents />
                <button class="btn btn-primary w-100" type="submit">Regisztráció e-mail címmel</button>
            </form>
        </div>
    </div>
    <p class="mt-4 mb-0"><a href="{{ route('login') }}">Már van fiókom</a></p>
</div>
@endsection
