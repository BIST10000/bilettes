<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ request()->routeIs('register') ? 'Регистрация' : (request()->routeIs('login') ? 'Вход' : 'Аккаунт') }} — БИЛЕТЫ — И ТОЧКА</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="ticket-site auth">
        <header class="header auth-header">
            @include('components.brand')
            <a class="home-link" href="{{ route('home') }}">На главную</a>
        </header>

        <main class="auth-page">
            <section class="intro">
                
                <h1>{{ request()->routeIs('register') ? 'Пусть начнётся' : 'Твой следующий' }}<br><em>{{ request()->routeIs('register') ? 'новая история.' : 'вечер ближе.' }}</em></h1>
                <p>Все твои билеты и бронирования в одном месте.</p>
                <img src="{{ asset('images/afisha.svg') }}" width="260" height="230" class="mx-auto mt-6 hidden md:block" alt="">
                
            </section>

            <section class="auth-form">
                <div class="auth-title">
                    <div class="caption">{{ request()->routeIs('register') ? 'ТВОЙ ПЕРВЫЙ ШАГ' : 'РАДЫ ТЕБЯ ВИДЕТЬ' }}</div>
                    <h2>{{ request()->routeIs('register') ? 'Создать аккаунт' : (request()->routeIs('login') ? 'С возвращением' : 'Почти готово') }}</h2>
                </div>
                {{ $slot }}
            </section>
        </main>

        <footer class="auth-footer">БИЛЕТЫ — И ТОЧКА · ТВОИ МОМЕНТЫ НАЧИНАЮТСЯ ЗДЕСЬ</footer>
    </body>
</html>
