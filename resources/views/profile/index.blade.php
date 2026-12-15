<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Мой профиль — БИЛЕТЫ — И ТОЧКА</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="ticket-site account">
    @include('components.account-header')

    <main class="profile">
        <div class="profile-title">
            <div><h1>Привет, {{ auth()->user()->name }}<span>.</span></h1><p>{{ auth()->user()->email }}</p></div>
            <a class="button primary" href="{{ route('home') }}">Найти событие</a>
        </div>

        <section class="profile-block">
            <div class="block-title"><div><h2>История билетов</h2></div><span>{{ $orders->count() }} {{ $orders->count() === 1 ? 'заказ' : ($orders->count() > 1 && $orders->count() < 5 ? 'заказа' : 'заказов') }}</span></div>
            @error('seats')<div class="notice">{{ $message }}</div>@enderror
            @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
            @if(session('error'))<div class="notice notice-error">{{ session('error') }}</div>@endif
            <div class="orders">
                @forelse($orders as $order)
                    <article class="order">
                        <img src="{{ $order->event->image_url }}" alt="">
                        <div class="order-info"><span>{{ $order->event->category }} · {{ $order->event->starts_at->locale('ru')->translatedFormat('d F Y, H:i') }}</span><h3>{{ $order->event->title }}</h3><p>{{ $order->event->venue->name }} · {{ $order->event->venue->address }}</p>
                            @if($order->status === 'refunded')<p>Средства возвращены</p>@elseif($order->status === 'cancelled')<div class="order-items"><span class="cancelled">Заказ отменён</span></div>@elseif($order->isArchived())<div class="order-items"><span class="archived">Мероприятие закончилось</span></div>@else
                                <div class="order-items">
                                    @foreach($order->items as $item)<span>{{ $item->name }} × {{ $item->quantity }}</span>@endforeach
                                </div>
                                @if($order->status === 'pending')
                                    @if($order->expires_at?->isFuture())
                                        <div class="order-pay flex flex-wrap items-center gap-3">
                                            <a class="button" href="{{ route('orders.bel',$order) }}">Оплатить через BEL</a>
                                            <small>Резерв до {{ $order->expires_at->format('H:i:s') }}</small>
                                        </div>
                                    @else
                                        <span>Резерв истёк</span>
                                    @endif
                                @else
                                    @if($order->isDemoPaid())<p>Оплачено</p>@endif
                                    @foreach($order->tickets->where('status','valid') as $ticket)<p>Код билета {{ $ticket->code }}</p>@endforeach
                                @endif
                            @endif
                        </div>
                        <div class="order-price"><span>Заказ {{ $order->reference }}</span><b>{{ number_format($order->total_cents / 100, 0, ',', ' ') }} ₽</b>@if($order->canBeCancelled())<form method="POST" action="{{ route('profile.orders.cancel', $order) }}" onsubmit="return confirm('Отменить весь заказ? Места снова станут доступны для покупки.')">@csrf<button class="cancel-btn" type="submit">Отменить заказ</button></form>@endif</div>
                    </article>
                @empty
                    <div class="no-orders">
                        <img src="{{ asset('images/afisha.svg') }}" width="175" height="155" alt="" class="mx-auto mb-4"><h3>Здесь появятся твои билеты</h3><p>После покупки здесь будут коды билетов и детали заказа.</p><a class="button primary" href="{{ route('home') }}">Посмотреть события</a></div>
                @endforelse
            </div>
        </section>

        <section class="profile-block passwords">
            <div class="block-title"><div><h2>Смена пароля</h2></div></div>
            <div class="password-form"><livewire:profile.update-password-form /></div>
        </section>
    </main>
    <footer class="footer">@include('components.brand')<span>Личный кабинет</span><span><a href="{{ route('home') }}">К афише </a></span></footer>
</body>
</html>
