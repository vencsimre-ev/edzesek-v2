@extends('layouts.public')
@section('title', 'Saját edzéseim | '.config('app.public_name'))
@section('main-class', 'landing-page')
@section('content')
<div class="landing-container">
    <section class="landing-card" aria-labelledby="my-attendances-title">
        <h1 id="my-attendances-title" class="h3 mb-4">Saját edzéseim</h1>
        <x-account-balance :balance="$balance" />
        <x-attendance-history :sessions="$sessions" :balance="$balance" />
        <h2 class="h4 mt-4">Befizetéseim és hozott alkalmaim</h2>
        <x-payment-history :payments="$payments" />
    </section>
</div>
@endsection
