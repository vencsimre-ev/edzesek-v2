@extends('layouts.app')
@section('title', 'Tanítvány részletei | '.config('app.public_name'))
@section('content')
<div class="participant-detail">
<header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <span class="list-initial participant-initial" aria-hidden="true">{{ $participant->firstNamePrefix() }}</span>
        <h1 class="h3 fw-bold mb-0 text-break">{{ $participant->name }}</h1>
    </div>
    <a class="btn btn-outline-secondary" href="{{ route('admin.participants.index') }}">Vissza a listához</a>
</header>
<x-account-balance :balance="$balance" />
<section class="list-panel p-3 p-md-4 mb-4" aria-labelledby="participant-info-title">
<h2 class="h5 mb-3" id="participant-info-title">Tanítvány adatai</h2>
<dl class="row participant-info mb-3">
    <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $participant->email ?? '–' }}</dd>
    <dt class="col-sm-3">Telefon</dt><dd class="col-sm-9">{{ $participant->phone ?? '–' }}</dd>
    <dt class="col-sm-3">Belső megjegyzés</dt><dd class="col-sm-9" style="white-space: pre-wrap">{{ $participant->notes ?? '–' }}</dd>
    <dt class="col-sm-3">Bejelentkezési fiók</dt><dd class="col-sm-9">{{ $participant->user ? $participant->user->name.' ('.$participant->user->email.')' : 'Vendég, nincs kapcsolt fiók' }}</dd>
    <dt class="col-sm-3">Létrehozva</dt><dd class="col-sm-9">{{ $participant->created_at }}</dd>
    <dt class="col-sm-3">Módosítva</dt><dd class="col-sm-9">{{ $participant->updated_at }}</dd>
</dl>
<div class="d-flex flex-wrap gap-2">
    <a class="btn btn-primary" href="{{ route('admin.participants.edit', $participant) }}">Szerkesztés</a>
    @if(!$participant->user_id)
        <a class="btn btn-outline-primary" href="{{ route('admin.participants.link-user.create', $participant) }}">Student fiók összekapcsolása</a>
    @endif
</div>
</section>
<section class="list-panel mb-4" aria-labelledby="attendance-history-title">
    <div class="p-3 p-md-4">
        <h2 class="h4 mb-3" id="attendance-history-title">Edzésrészvételek</h2>
        <x-attendance-history :sessions="$sessions" :admin="true" :balance="$balance" />
    </div>
</section>
@include('admin.participants.payments')
<details class="mt-4">
    <summary class="text-secondary">Archiválás</summary>
    <form method="POST" action="{{ route('admin.participants.destroy', $participant) }}" class="mt-3">
        @csrf @method('DELETE')
        <p class="small text-secondary">A résztvevő kikerül a listából, de adatai megmaradnak. A kapcsolt bejelentkezési fiók nem törlődik.</p>
        <div class="form-check mb-2">
            <input id="confirm-archive" type="checkbox" class="form-check-input" required>
            <label for="confirm-archive" class="form-check-label">Archiválom a résztvevőt.</label>
        </div>
        <button class="btn btn-outline-danger btn-sm">Résztvevő archiválása</button>
    </form>
</details>
</div>
@endsection
