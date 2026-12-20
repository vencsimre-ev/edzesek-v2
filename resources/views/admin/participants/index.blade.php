@extends('layouts.app')
@section('title', 'Tanítványok | '.config('app.public_name'))
@section('content')
<div class="admin-list">
<header class="d-flex align-items-center justify-content-between gap-2 mb-3">
    <h1 class="h3 fw-bold mb-0">Tanítványok <span class="list-total">{{ $participants->total() }}</span></h1>
    <a class="btn btn-primary" href="{{ route('admin.participants.create') }}"><span aria-hidden="true">＋</span> Új vendég</a>
</header>
<div class="list-panel mb-3">
<form method="GET" class="list-tools d-flex flex-wrap gap-2" role="search">
    <label for="search" class="visually-hidden">Név, email vagy telefonszám</label>
    <input id="search" name="search" type="search" class="form-control" maxlength="255" value="{{ $search }}" placeholder="Név, email vagy telefonszám">
    <button class="btn btn-primary">Keresés</button>
    <a class="btn btn-outline-secondary" href="{{ route('admin.participants.index') }}">Összes</a>
</form>
<table class="table table-hover align-middle mb-0 participants-list">
    <thead><tr><th scope="col">Név</th><th scope="col">Email</th><th scope="col" class="text-end">Fiók típusa</th></tr></thead>
    <tbody>
    @forelse($participants as $participant)
        <tr>
            <td>
                <a class="list-link d-flex align-items-center gap-3" href="{{ route('admin.participants.show', $participant) }}">
                    <span class="list-initial" aria-hidden="true">{{ $participant->firstNamePrefix() }}</span>
                    <span>{{ $participant->name }}</span>
                </a>
            </td>
            <td class="list-email">{{ $participant->email ?? '–' }}</td>
            <td class="text-end">
                @if($participant->user_id)
                    <span class="list-state is-linked" title="Kapcsolt bejelentkezési fiók">Regisztrált</span>
                @else
                    <span class="list-state">Vendég</span>
                @endif
            </td>
        </tr>
    @empty
        <tr><td class="text-center text-secondary py-5" colspan="3">Nincs találat.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $participants->links() }}
</div>
@endsection
