@extends('admin.layout')
@section('title','Билеты')
@section('content')
<form class="form-row">
    <select name="event_id" aria-label="Мероприятие">
        <option value="">Все мероприятия</option>
        @foreach($events as $event)<option value="{{ $event->id }}" @selected(request('event_id')==$event->id)>{{ $event->title }} · {{ $event->starts_at->format('d.m.Y') }}</option>@endforeach
    </select>
    <input name="q" aria-label="Поиск" placeholder="Код или номер заказа" value="{{ request('q') }}">
    <button class="button">Найти</button>
</form>
@if(request('event_id'))
<form method="POST" action="{{ route('admin.check') }}" class="form-row">
    @csrf
    <input type="hidden" name="event_id" value="{{ request('event_id') }}">
    <input required name="code" aria-label="Полный код" placeholder="Полный код билета">
    <button class="button">Проверить и отметить вход</button>
</form>
@else<p>Чтобы отметить вход, выберите мероприятие и нажмите «Найти».</p>@endif
@forelse($tickets as $ticket)
    <a class="row" href="{{ route('admin.order',$ticket->order) }}">
        <div><b>{{ $ticket->order->event->title }} · {{ $ticket->item->name }}</b>
        <p>{{ $ticket->order->reference }} · {{ $ticket->code }}</p></div>
        @if($ticket->seat)<span>Ряд {{ $ticket->seat->row_label }}, место {{ $ticket->seat->number }}</span>@endif
        <span>{{ ['valid'=>'Действует','used'=>'Использован','cancelled'=>'Аннулирован'][$ticket->status]??$ticket->status }} {{ $ticket->checked_in_at?->format('d.m.Y H:i') }}</span>
    </a>
@empty<p>Билетов не найдено.</p>@endforelse
{{ $tickets->links() }}
@endsection
