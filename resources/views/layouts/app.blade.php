<!doctype html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.public_name'))</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="@yield('body-class')">
    <header class="site-header navbar navbar-expand-lg py-0 bg-dark text-white">
        <div class="container py-2 py-lg-3 justify-content-between align-items-center">
            <a href="{{ url('/') }}" class="header-link text-decoration-none fs-4">
                {{ config('app.public_name') }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-theme="dark" data-bs-toggle="collapse" data-bs-target="#site-navigation" aria-controls="site-navigation" aria-expanded="false" aria-label="Menü megnyitása vagy bezárása">
                <span class="navbar-toggler-icon" aria-hidden="true"></span>
            </button>
            <nav id="site-navigation" aria-label="Fő navigáció" class="collapse navbar-collapse justify-content-end">
                <div class="site-nav d-flex flex-column flex-lg-row flex-lg-wrap gap-2 gap-lg-3 align-items-lg-center">
                    <a href="{{ route('check-in.index') }}" class="header-link text-decoration-none">Edzésre jöttem</a>
                    @auth
                        @if(auth()->user()->hasVerifiedEmail() && auth()->user()->isApproved())
                            <a href="{{ route('my-attendances.index') }}" class="header-link text-decoration-none">Saját edzéseim</a>
                        @endif
                        @if(auth()->user()->isAdmin() && auth()->user()->hasVerifiedEmail() && auth()->user()->isApproved())
                            <div class="dropdown">
                                <button class="btn btn-outline-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Adminisztráció</button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="{{ route('admin.training-sessions.index') }}">Edzések</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.participants.index') }}">Tanítványok</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.approvals.index') }}">Jóváhagyások</a></li>
                                </ul>
                            </div>
                        @endif
                        @if(! auth()->user()->hasVerifiedEmail())
                            <a href="{{ route('verification.notice') }}" class="header-link text-decoration-none">Email-megerősítés</a>
                        @elseif(! auth()->user()->isApproved())
                            <a href="{{ route('approval.pending') }}" class="header-link text-decoration-none">Jóváhagyásra vár</a>
                        @endif
                        <div class="dropdown">
                            <button class="btn btn-outline-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">{{ auth()->user()->name }}</button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                @if(auth()->user()->hasVerifiedEmail())
                                    <li><x-google-link /></li>
                                @endif
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item">Kijelentkezés</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="header-link text-decoration-none">Belépés</a>
                        <a href="{{ route('register') }}" class="header-link text-decoration-none">Regisztráció</a>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main class="@yield('main-class', 'container py-5')">
        @if(session('message'))
            <div class="alert alert-success" role="status">{{ session('message') }}</div>
        @endif
        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') === 'verification-link-sent' ? 'Elküldtük az új megerősítő levelet.' : __(session('status')) }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
