@extends('layouts.public')
@section('title', 'Részvételi feltételek – '.config('app.name', 'Imi edzések'))
@section('main-class', 'landing-page')
@push('head')
    <meta name="robots" content="index, follow">
    <meta name="description" content="Részvételi feltételek – Imi edzések, mászóedzések.">
@endpush
@section('content')
<div class="landing-container">
    <article class="landing-card privacy-page">
        <nav class="mb-4" aria-label="Navigáció">
            <a class="text-decoration-none" href="{{ route('welcome') }}">&larr; Vissza a főoldalra</a>
        </nav>

        <header class="mb-4">
            <h1 class="mb-2">Részvételi feltételek</h1>
            <p class="text-secondary mb-0">Imi edzések – mászóedzések</p>
        </header>

        <section class="landing-info mb-4" aria-labelledby="reszvetel-heading">
            <h2 id="reszvetel-heading" class="h4 mb-4">Részvételi feltételek</h2>

            <h3 class="h5 mt-4">A foglalkozások jellege</h3>
            <p>A mászóedzések csoportos foglalkozások, amelyek során az oktató figyelme a résztvevők között oszlik meg, ezért folyamatos, kizárólagos egyéni figyelem nem biztosítható.</p>
            <p>A foglalkozások része lehet a bemelegítés, a mászótechnika fejlesztése, különböző mozgásos feladatok megoldása, valamint az életkornak és képességeknek megfelelő erőfejlesztés és nyújtás.</p>
            <p>A bemelegítés és nyújtás az oktató útmutatása alapján, a résztvevő tapasztalatától függően önállóan vagy közösen történhet. Új résztvevők esetében az oktató irányított bemelegítést biztosít.</p>

            <h3 class="h5 mt-4">Részvétel és biztonság</h3>
            <p>Az edzéseken való részvétel előzetes személyes egyeztetés alapján történik; nincs általánosan meghatározott korhatár. Kiskorú résztvevő esetén a törvényes képviselő hozzájárulása szükséges.</p>
            <ul>
                <li>A résztvevőnek az edzésen megfelelő fizikai és egészségi állapotban kell megjelennie.</li>
                <li>Jeleznie kell minden olyan körülményt, amely a biztonságos részvételt befolyásolhatja.</li>
                <li>Be kell tartania az oktató utasításait és a mászóterem szabályait.</li>
                <li>Figyelnie kell saját és mások testi épségére.</li>
                <li>Alkohol vagy egyéb tudatmódosító szer hatása alatt nem vehet részt az edzésen.</li>
            </ul>

            <h3 class="h5 mt-4">Kockázatok és felelősség</h3>
            <p>A sportmászás sérülésveszéllyel járó tevékenység. A biztonsági szabályok betartásával sem zárható ki teljesen az esésből, ütközésből, túlterhelésből vagy más körülményből eredő sérülés.</p>
            <p>A résztvevő a sportág általános kockázatainak ismeretében, önkéntesen vesz részt az edzésen. Az oktató a foglalkozásokat a szakmai és biztonsági szabályok figyelembevételével vezeti. E feltételek nem korlátozzák az oktató jogszabályban meghatározott felelősségét.</p>
        </section>

        <p><a href="{{ route('privacy') }}">Adatkezelési tájékoztató</a></p>

        <footer class="text-center text-secondary small pb-4">
            <p class="mb-2">{{ config('app.name', 'Imi edzések') }}</p>
            <a href="{{ route('welcome') }}">Vissza a főoldalra</a>
        </footer>
    </article>
</div>
@endsection
