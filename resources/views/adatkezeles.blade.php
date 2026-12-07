@extends('layouts.public')
@section('title', 'Adatkezelési tájékoztató – '.config('app.name', 'Imi edzések'))
@section('main-class', 'landing-page')
@push('head')
    <meta name="robots" content="index, follow">
    <meta name="description" content="Adatkezelési tájékoztató – Imi edzések, mászóedzések.">
@endpush
@section('content')
<div class="landing-container">
    <article class="landing-card privacy-page">
        <nav class="mb-4" aria-label="Navigáció">
            <a class="text-decoration-none" href="{{ route('welcome') }}">&larr; Vissza a főoldalra</a>
        </nav>

        <header class="mb-4">
            <h1 class="mb-2">Adatkezelési tájékoztató</h1>
            <p class="text-secondary mb-0">Imi edzések – mászóedzések</p>
        </header>

        <section class="landing-info mb-4" aria-labelledby="adatkezeles-heading">
            <h2 id="adatkezeles-heading" class="h4 mb-4">Adatkezelési tájékoztató</h2>

            <h3 class="h5 mt-4">Az adatkezelő adatai</h3>
            <address class="mb-3">
                <strong>Vencsellői Imre egyéni vállalkozó</strong><br>
                3532 Miskolc, Győri kapu 158., fsz. 3/A.<br>
                Email: <a href="mailto:vencsimre.ev@gmail.com">vencsimre.ev@gmail.com</a><br>
                Weboldal: <a href="https://edzesek.vencsimre.hu">edzesek.vencsimre.hu</a>
            </address>

            <h3 class="h5 mt-4">A kezelt személyes adatok</h3>
            <p>A weboldal és a mászóedzések szervezése során – az igénybe vett funkciótól függően – az alábbi adatokat kezeljük:</p>
            <ul>
                <li>név és email-cím;</li>
                <li>jelszóval történő regisztráció esetén a jelszó egyirányú lenyomata (hash);</li>
                <li>Google-belépés vagy fiók-összekapcsolás esetén a Google-fiók azonosításához szükséges adatok (azonosító, email-cím, illetve a rendelkezésre bocsátott alapvető profiladatok);</li>
                <li>felhasználói fiók állapota, jóváhagyása;</li>
                <li>edzésjelentkezések, visszavonások és részvételi adatok;</li>
                <li>a biztonságos működéshez szükséges technikai és munkamenetadatok.</li>
            </ul>
            <p>Telefonszámot jelenleg nem kérünk és nem tárolunk. A weboldalon fénykép- vagy videófelvételek felhasználásához nem kérünk hozzájárulást.</p>

            <h3 class="h5 mt-4">Az adatkezelés célja és jogalapja</h3>
            <p>Az adatkezelés célja a felhasználói fiókok kezelése, a résztvevőkkel való kapcsolattartás, az edzések megszervezése, a jelentkezések és részvételek nyilvántartása, valamint a weboldal biztonságos működtetése.</p>
            <!-- <p>A regisztrációhoz és edzésjelentkezéshez szükséges adatok kezelésének jogalapja elsősorban a szolgáltatás nyújtásához kapcsolódó szerződés teljesítése vagy annak előkészítése (GDPR 6. cikk (1) b)). A weboldal biztonságához szükséges adatok kezelése jogos érdeken alapulhat (GDPR 6. cikk (1) f)). Jogszabály alapján kötelezően megőrzendő adatok esetén a jogalap jogi kötelezettség teljesítése (GDPR 6. cikk (1) c)).</p> -->

            <h3 class="h5 mt-4">Google-bejelentkezés</h3>
            <p>A weboldalon Google-fiókkal is lehet regisztrálni, bejelentkezni, illetve meglévő fiókot összekapcsolni. Ehhez kizárólag az azonosításhoz szükséges alapvető jogosultságokat kérjük (openid, email, profile). Nem kérünk hozzáférést a Google-levelekhez, naptárhoz vagy Drive-fájlokhoz.</p>
            <p>A Google-tól kapott adatokat csak a bejelentkezés és fiókkezelés céljára használjuk, marketingcélra nem értékesítjük. A Google-fiók összekapcsolásának megszüntetése és a kapcsolódó adatok törlése az adatkezelőnél kérhető.</p>

            <h3 class="h5 mt-4">Az adatok megőrzése és törlése</h3>
            <p>A résztvevők személyes adatait az <strong>utolsó edzésen való részvételtől számított 2 évig</strong> őrizzük meg. Ha a felhasználó még nem vett részt edzésen, a megőrzési idő a regisztráció időpontjától számít.</p>
            <p>A felhasználó korábban is kérheti a fiókja és személyes adatai törlését. A megőrzési idő lejártakor az adatokat töröljük vagy anonimizáljuk, kivéve, ha jogszabály vagy jogi igény érvényesítése indokolja a további megőrzést.</p>

            <h3 class="h5 mt-4">Adatfeldolgozók és biztonság</h3>
            <p>Az alkalmazás és adatbázisa a <strong>Contabo</strong> szerverén működik. A rendszerhez kapcsolódó emailüzenetek továbbításához a <strong>Resend</strong> szolgáltatását használjuk (<a href="https://resend.com/" target="_blank" rel="noopener noreferrer">resend.com</a>). Google-belépés esetén a Google az azonosításban vesz részt.</p>
            <p>A weboldal HTTPS-kapcsolatot, hozzáférés-védelmet és biztonsági mentéseket használ. A személyes adatokat nem értékesítjük.</p>

            <h3 class="h5 mt-4">Sütik és munkamenet</h3>
            <p>A weboldal a bejelentkezéshez és a biztonságos működéshez szükséges sütiket használ. A bejelentkezett munkamenet beállított inaktivitási ideje 30 nap; a tényleges megmaradás a választott bejelentkezési módtól és a böngészőtől is függhet.</p>

            <h3 class="h5 mt-4">Az érintettek jogai</h3>
            <p>Az érintett tájékoztatást és hozzáférést kérhet, kezdeményezheti adatai helyesbítését vagy törlését, kérheti az adatkezelés korlátozását, továbbá a vonatkozó feltételek mellett tiltakozhat az adatkezelés ellen és élhet az adathordozhatóság jogával.</p>
            <p>Kérését a <a href="mailto:vencsimre.ev@gmail.com">vencsimre.ev@gmail.com</a> címre küldheti. Panasz esetén a <a href="https://www.naih.hu/" target="_blank" rel="noopener noreferrer">Nemzeti Adatvédelmi és Információszabadság Hatósághoz (NAIH)</a> vagy bírósághoz fordulhat.</p>
        </section>

        <p><a href="{{ route('terms') }}">Részvételi feltételek</a></p>

        <footer class="text-center text-secondary small pb-4">
            <p class="mb-2">{{ config('app.name', 'Imi edzések') }}</p>
            <a href="{{ route('welcome') }}">Vissza a főoldalra</a>
        </footer>
    </article>
</div>
@endsection
