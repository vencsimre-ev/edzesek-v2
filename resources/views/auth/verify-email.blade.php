@extends('layouts.app')
@section('title', 'E-mail cím megerősítése | '.config('app.public_name'))
@section('content')
<h1 class="h3">Erősítsd meg az e-mail címedet</h1>
<p>A folytatáshoz kattints a regisztrációkor küldött levélben lévő linkre. Ezután admin jóváhagyás szükséges.</p>
<form method="POST" action="{{ route('verification.send') }}">
    @csrf
    <button type="submit" class="btn btn-primary">Megerősítő levél újraküldése</button>
</form>
@endsection
