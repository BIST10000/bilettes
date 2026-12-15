@extends('admin.layout')
@section('title','Заказы')
@section('content')
<form class="form-row">
    <input name="q" aria-label="Поиск" placeholder="Номер, почта, событие" value="{{ request('q') }}">
    <select name="status" aria-label="Статус">
        <option value="">Все статусы</option>
        @foreach(\App\Models\TicketOrder::STATUSES as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach
    </select>
    <button class="button">Найти</button>
</form>
<div class="listing orders-list">
    <div class="list-head" aria-hidden="true"><span>Заказ и мероприятие</span><span>Статус</span><span>Сумма</span></div>
@forelse($orders as $order)
<a class="row" href="{{ route('admin.order',$order) }}">
    <div><b>{{ $order->reference }} · {{ $order->event->title }}</b><p>{{ $order->email }} · {{ $order->created_at?->format('d.m.Y H:i') }}</p></div>
    <span class="order-status">{{ $order::STATUSES[$order->status]??$order->status }}</span>
    <b class="amount">{{ number_format($order->total_cents/100,2,',',' ') }} {{ $order->currency }}</b>
</a>
@empty<p>Заказов не найдено</p>@endforelse
</div>
{{ $orders->links() }}
@endsection
