@extends('admin.layout')
@section('title','Детали заказа')
@section('content')
<h2>{{ $order->reference }} · {{ $order->event->title }}</h2>
<p>{{ $order->user?->name }} · {{ $order->email }} · {{ $order::STATUSES[$order->status]??$order->status }}</p>
@if($order->expires_at)<p>Резерв до {{ $order->expires_at->format('d.m.Y H:i') }}</p>@endif
@forelse($order->items as $item)
    <div class="row">
        <b>{{ $item->name }}</b>
        @if($item->seat)<span>Ряд {{ $item->seat->row_label }}, место {{ $item->seat->number }}</span>@endif
        <span>{{ $item->quantity }} × {{ number_format($item->price_cents/100,2,',',' ') }} {{ $order->currency }}</span>
    </div>
@empty<p>Для этого заказа состав не сохранился.</p>@endforelse
<div class="row">
    <b>Итого {{ number_format($order->total_cents/100,2,',',' ') }} {{ $order->currency }}</b>
    <a class="link" href="{{ route('admin.tickets',['q'=>$order->reference]) }}">Билеты · {{ $order->tickets->count() }}</a>
    @if($order->canBeCancelled() && !$order->tickets->contains('status','used'))
        <form method="POST" action="{{ route('admin.events.orders.cancel',[$order->event,$order]) }}" onsubmit="return confirm('Отменить весь заказ?')">@csrf<button class="delete-link">Отменить заказ</button></form>
    @endif
</div>
<h2>История оплаты</h2>
@forelse($order->payments as $payment)
    @include('admin.transaction')
@empty<p>Операций нет.</p>@endforelse
@if(!$order->isDemoPaid() && in_array($order->status,['confirmed','paid']) && !$order->isArchived() && !$order->tickets->contains('status','used'))
    @php($refund=$order->status==='paid')
    <form class="form-block" method="POST" action="{{ route($refund?'admin.refund':'admin.payment',$order) }}" onsubmit="return confirm('Подтвердить запись об уже проведённой операции на полную сумму?')">
        @csrf
        <p>Только для учёта. Деньги не переводятся. Укажите номер уже проведённой операции на полную сумму заказа.</p>
        <div class="form-row">
            <label>Номер операции<input required name="external_id" maxlength="100"></label>
            <button class="button">{{ $refund?'Записать возврат и аннулировать билеты':'Записать оплату' }}</button>
        </div>
    </form>
@endif
@endsection
