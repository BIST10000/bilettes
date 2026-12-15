<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Оплата BEL · {{ $order->reference }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="ticket-site">
    <header class="header">
        @include('components.brand')
        <a class="link" href="{{ route('profile') }}">Мой профиль</a>
    </header>
    <main class="bel grid md:grid-cols-2">
        <section class="receipt">
            <div class="flex items-center justify-between gap-3">
                <img class="h-auto w-3/5 max-w-56" src="{{ asset('images/bel.png') }}" width="1983" height="793" alt="BEL">
            </div>
            <p class="mt-8">Заказ № {{ $order->reference }}</p>
            <h1>{{ $order->event->title }}</h1>
            <p>{{ $order->event->starts_at->locale('ru')->translatedFormat('j F Y, H:i') }}</p>
            <ul class="my-6">
                @foreach($order->items as $item)
                    <li class="flex justify-between gap-3 py-2">
                        <div>{{ $item->name }} × {{ $item->quantity }}
                            @if($item->seat)<small class="block">Ряд {{ $item->seat->row_label }}, место {{ $item->seat->number }}</small>@endif
                        </div>
                        <b class="whitespace-nowrap">{{ number_format($item->price_cents*$item->quantity/100,2,',',' ') }} ₽</b>
                    </li>
                @endforeach
            </ul>
            <p>К оплате</p>
            <strong class="bel-sum">{{ number_format($order->total_cents/100,2,',',' ') }} ₽</strong>
        </section>
        <section class="bel-pay text-center">
            <h2>Оплата по QR-коду</h2>
            <div data-qr="{{ route('orders.bel',$order) }}" aria-hidden="true"></div>
            <p data-hint>Откройте заказ на телефоне или подтвердите оплату здесь.</p>
            <form method="POST" action="{{ route('profile.orders.confirm',$order) }}">
                @csrf
                @error('seats')<p class="form-error">{{ $message }}</p>@enderror
                <div class="my-4" role="timer" data-time="{{ $order->expires_at->timestamp - now()->timestamp }}">Резерв до {{ $order->expires_at->format('H:i:s') }}</div>
                <button class="button w-full" type="submit">Подтвердить оплату</button>
            </form>
            <a class="link inline-block mt-6" href="{{ route('profile') }}">Вернуться к заказам</a>
        </section>
    </main>
    <footer class="footer">@include('components.brand')<a href="{{ route('events.index') }}">К афише</a></footer>
</body>
</html>
