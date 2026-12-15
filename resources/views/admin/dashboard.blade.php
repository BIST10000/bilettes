@extends('admin.layout')
@section('title','Обзор')
@section('content')
<div class="metrics grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <a href="{{ route('admin.orders',['status'=>'pending']) }}">В резерве, заказов<b>{{ $pending }}</b></a>
    <a href="{{ route('admin.tickets') }}">Действуют или использованы<b>{{ $issued }}</b></a>
    <a href="{{ route('admin.tickets') }}">Прошли на входе<b>{{ $checked }}</b></a>
    <a href="{{ route('admin.payments') }}">Оплаты за вычетом возвратов<b>{{ number_format($collected/100,2,',',' ') }} ₽</b><small>Включая оплаты</small></a>
</div>
<h2>По мероприятиям</h2>
<div class="listing stats-list">
    <div class="list-head" aria-hidden="true"><span>Мероприятие</span><span>Всего заказов</span><span>Билеты без отмен</span></div>
@foreach($events as $event)
<a class="row" href="{{ route('admin.inventory',$event) }}"><b>{{ $event->title }}</b><span class="qty"><span>Всего заказов</span> {{ $event->orders_count }}</span>
    <span class="qty"><span>Билеты без отмен</span> {{ $event->booked_seats_count }}</span></a>
@endforeach
</div>
{{ $events->links() }}
@endsection
