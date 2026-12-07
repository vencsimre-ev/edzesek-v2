@extends('layouts.public')
@section('title', 'Saját edzéseim | '.config('app.public_name'))
@section('main-class', 'landing-page')
@section('content')
<div class="landing-container">
    <section class="landing-card" aria-labelledby="my-attendances-title">
        <h1 id="my-attendances-title" class="h3 mb-4">Saját edzéseim</h1>
        <x-attendance-history :sessions="$sessions" />
    </section>
</div>
@endsection
