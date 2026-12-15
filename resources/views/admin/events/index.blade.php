<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>События · Админ-панель — БИЛЕТЫ И ТОЧКА</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
<body class="ticket-site admin">
    @include('components.account-header')
    @include('admin.nav')
    @if($errors->any())<div class="errors">{{ $errors->first() }}</div>@endif
<main class="admin-page">
    <div class="page-title">
        <div>
            <h1>События</h1>
            <p>Управляйте афишей, ценами и бронированиями.</p>
        </div>
        <a class="button primary" href="{{ route('admin.events.create') }}">
            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M2 10h16M10 2v16"/></svg>
            Новое событие
        </a>
    </div>
@if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
@if(session('error'))<div class="errors">{{ session('error') }}</div>@endif
<div class="table-wrap">
    <table class="data-table events-table">
        <thead><tr><th>Мероприятие</th><th>Дата и время</th><th>Площадка</th><th>Билеты</th><th>Статус</th><th>Действия</th></tr></thead>
        <tbody>
            @forelse($events as $event)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <div class="poster shrink-0" data-title="{{ $event->category }}">
                                <img src="{{ $event->image_url }}" alt="">
                            </div>
                            <div class="min-w-0"><b>{{ $event->title }}</b><small>{{ $event->category }}</small></div>
                        </div>
                    </td>
                    <td><time datetime="{{ $event->starts_at->toAtomString() }}">{{ $event->starts_at->format('d.m.Y') }} <small>{{ $event->starts_at->format('H:i') }}</small></time></td>
                    <td>{{ $event->venue->name }}
                        <details class="organizer">
                            <summary>{{ $event->organizer?->name ?? 'Назначить организатора' }}</summary>
                            <form method="POST" action="{{ route('admin.organizer',$event) }}">
                                @csrf @method('PATCH')
                                <select aria-label="Организатор" name="organizer_id" required>
                                    @foreach($organizers as $person)
                                        <option value="{{ $person->id }}" @selected($event->organizer_id===$person->id)>{{ $person->name }} · {{ $person->email }}</option>
                                    @endforeach
                                </select>
                                <button class="edit-link">Сохранить</button>
                            </form>
                        </details>
                    </td>
                    <td><div class="row-actions"><span>{{ $event->booked_seats_count }}<span class="lg:hidden"> бил.</span></span>
                        @if($event->booked_seats_count > 0)<button class="edit-link show-orders" type="button" data-open-dialog="bookings-{{ $event->id }}" aria-haspopup="dialog">Просмотреть</button>@endif
                    </div></td>
                    <td><span class="status {{ $event->status === 'published' ? 'published' : 'draft' }}">{{ $event->status === 'published' ? 'Опубликовано' : 'Черновик' }}</span></td>
                    <td><div class="row-actions">
                        <a class="edit-link" href="{{ route('admin.events.edit', $event) }}">Изменить</a>
                        <a class="edit-link" href="{{ route('admin.inventory',$event) }}">Зал и услуги</a>
                        <form method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm(this.dataset.warning)" data-warning="{{ $event->booked_seats_count > 0 ? 'У события есть купленные билеты. Удалить событие и сделать все действующие билеты архивными? История заказов сохранится у пользователей.' : 'Удалить это событие? История заказов сохранится у пользователей.' }}">
                            @csrf @method('DELETE')
                            <input type="hidden" name="force" value="{{ $event->booked_seats_count > 0 ? '1' : '0' }}">
                            <button class="delete-link" type="submit">Удалить</button>
                        </form>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="6" class="no-data">Пока нет событий. Создайте первое мероприятие.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@foreach($events as $event)
    @if($event->booked_seats_count > 0)
        <dialog class="bookings" id="bookings-{{ $event->id }}" aria-labelledby="bookings-title-{{ $event->id }}">
            <div class="bookings-title"><h2 id="bookings-title-{{ $event->id }}">Брони · {{ $event->title }}</h2><button type="button" data-close-dialog>Закрыть</button></div>
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Покупатель</th><th>Билеты</th><th>Действия</th></tr></thead>
                <tbody>
                    @forelse($event->orders->where('seats_count', '>', 0) as $order)
                        <tr>
                            <td>{{ $order->user?->email ?? $order->email }}<small><a class="link" href="{{ route('admin.order',$order) }}">Заказ {{ $order->reference }}</a></small></td>
                            <td>{{ $order->seats_count }}</td>
                            <td>@if($order->canBeCancelled())
                                <form method="POST" action="{{ route('admin.events.orders.cancel', [$event, $order]) }}" onsubmit="return confirm('Отменить бронь? Все билеты этого заказа будут отменены у пользователя.')">
                                    @csrf<button class="delete-link" type="submit">Отменить бронь</button>
                                </form>
                            @elseif($order->isArchived())<span class="archived">Мероприятие закончилось</span>@else<a href="{{ route('admin.order',$order) }}" class="link">К заказу</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Активных броней нет.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </dialog>
    @endif
@endforeach
</main><footer class="footer">@include('components.brand')<span><a href="{{ route('home') }}">Перейти на сайт </a></span></footer></body></html>
