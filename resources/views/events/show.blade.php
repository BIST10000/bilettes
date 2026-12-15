<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $event->title }} — БИЛЕТЫ — И ТОЧКА</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="ticket-site booking">
    <header class="header">
        @include('components.brand')
        <div class="actions">
            @auth
                @if(auth()->user()->role === \App\Enums\UserRole::Admin)<a class="admin-link" href="{{ route('admin.events.index') }}">Админ-панель</a>@endif
                <a class="login" href="{{ route('profile') }}">Мой профиль</a>
            @else
                <a class="login" href="{{ route('login') }}">Войти</a>
            @endauth
        </div>
    </header>

    <main class="checkout">
        <a class="back-link" href="{{ route('home') }}">К событиям</a>
        <section class="event-header">
            <div>
                <div class="caption">{{ $event->category }} · {{ $event->starts_at->locale('ru')->translatedFormat('j F, l') }}</div>
                <h1>{{ $event->title }}</h1>
                <p>{{ $event->venue->name }} · {{ $event->venue->address }} · {{ $event->starts_at->format('H:i') }}</p>
            </div>
        </section>

        <div class="checkout-grid" id="seat-picker">
            <section class="hall">
                <div class="hall-title"><b>Выберите билеты</b><span>Можно выбрать до 8 билетов</span></div>
                <div class="seats">
                    @include('events.map')
                    @foreach($event->addons->where("stock",">",0) as $addon)
                        <label class="seat">{{ $addon->name }} · {{ number_format($addon->price_cents / 100,2,',',' ') }} ₽
                            <input type="number" form="checkout-form" name="addons[{{ $addon->id }}]" min="0" max="{{ min(8,$addon->stock) }}" value="0" data-addon data-zone="{{ $addon->name }}" data-price="{{ $addon->price_cents }}">
                        </label>
                    @endforeach
                </div>
            </section>

            <aside class="cart">
                <div class="cart-event"><img src="{{ $event->image_url }}" alt=""><div><span>{{ $event->category }}</span><b>{{ $event->title }}</b><small>{{ $event->starts_at->locale('ru')->translatedFormat('d M, H:i') }} · {{ $event->venue->address }}</small></div></div>
                <div class="divider"></div>
                <div class="selection" aria-live="polite" aria-atomic="true">
                    <b>Выбранные места</b>
                    <ul id="selected-tickets"></ul>
                    <p id="selection-empty">Выберите места или количество билетов</p>
                    <div class="total"><b>Итого</b><strong id="selection-total">0 ₽</strong></div>
                </div>
                <form method="POST" action="{{ route('events.checkout', $event) }}" id="checkout-form">
                    @csrf
                    <label class="email-label" for="email">Электронная почта для билетов</label>
                    <input class="email-input" id="email" type="email" name="email" placeholder="имя@пример.рф" required value="{{ auth()->user()?->email }}">
                    @error('seats')<p class="form-error">{{ $message }}</p>@enderror
                    @error('email')<p class="form-error">{{ $message }}</p>@enderror
                    <p class="form-error" id="selection-error" role="alert" hidden>Можно выбрать до 8 билетов</p>
                    @auth
                        <button class="pay-btn" type="submit">Перейти к оплате BEL</button>
                        <button class="pay-btn" type="submit" name="hold" value="1">Оставить в резерве до 10 минут</button>
                    @else
                        <a class="pay-btn" href="{{ route('login') }}">Войти для оплаты</a>
                    @endauth
                </form>
            </aside>
        </div>
    </main>

    <footer class="footer">@include('components.brand')<span>ХОРОШИЕ ВЕЧЕРА СЛУЧАЮТСЯ</span><span>© БИЛЕТЫ — И ТОЧКА 2026</span></footer>
</body>
</html>
