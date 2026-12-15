@extends('admin.layout')
@section('title','Зал и услуги')
@section('action')

<a class="button" href="{{ route('admin.events.edit',$event) }}">Изменить событие</a>

@endsection
@section('content')
<h2>{{ $event->title }} · {{ $event->starts_at->format('d.m.Y') }}</h2>
<p>Схема №{{ $event->seating_chart_id }} · {{ $event->seatingChart?->name }}</p>
<h2>Дополнительные услуги</h2>
@foreach(collect([null])->concat($event->addons) as $addon)
<div class="row">
    <form class="form-row grow" method="POST" action="{{ route('admin.saveAddon',[$event,$addon]) }}">
        @csrf
        <label>{{ $addon?'Название':'Новая услуга' }}<input required maxlength="100" name="name" value="{{ $addon?->name }}"></label>
        <label>Цена, ₽<input type="number" required min="0" name="price" value="{{ $addon?->price_cents/100 }}"></label>
        <label>Остаток<input type="number" required min="0" name="stock" value="{{ $addon?->stock }}"></label>
        <button class="button">{{ $addon?'Сохранить':'Добавить' }}</button>
    </form>
    @if($addon)<form method="POST" action="{{ route('admin.deleteAddon',[$event,$addon]) }}" onsubmit="return confirm('Удалить услугу?')">@csrf @method('DELETE')<button class="delete-link">Удалить</button></form>@endif
</div>
@endforeach
<h2>Схема зала</h2>
<p>Нажмите свободное место, чтобы закрыть его для этой даты. Повторное нажатие откроет продажу. Ряды меняются на всех датах общей схемы.</p>
<div class="flex flex-wrap gap-3">
    @foreach(['available'=>'Свободно','blocked'=>'Закрыто','held'=>'Резерв','sold'=>'Продано'] as $state=>$label)
        <span class="spot {{ $state }}">{{ $label }}</span>
    @endforeach
</div>
@foreach($event->ticketTypes as $type)
<section class="form-block" id="zone-{{ $type->section_id }}">
    <h2>{{ $type->section->label }} · {{ $type->name }}</h2>
    @if(!$type->seated)
        <p>Без рассадки · осталось {{ $type->quantity }} из {{ $type->section->capacity }}</p>
    @else
        <form class="form-row" method="POST" action="{{ route('admin.layout',[$event,$type->section_id]) }}">
            @csrf
            <label>Мест в ряду<input name="columns" type="number" required min="1" max="100" value="{{ $event->seatingChart->geometry['columns'][$type->section_id]??10 }}"></label>
            <button type="button" class="edit-link" data-preview>Предпросмотр</button>
            <button class="button" onclick="return confirm('Перенумеровать ряды всей схемы?')">Сохранить ряды</button>
        </form>
        <div class="seat-scroll">
            <div class="stage">Сцена</div>
            <form method="POST" class="seat-plan" style="--columns: {{ (int)($event->seatingChart->geometry['columns'][$type->section_id]??10) }}">
                @csrf
                @foreach($type->eventSeats->sortBy('seat_id') as $entry)
                    <button class="spot {{ $entry->status }}" name="status" value="{{ $entry->status==='blocked'?'available':'blocked' }}"
                        formaction="{{ route('admin.toggle',[$event,$entry]) }}" @disabled(!in_array($entry->status,['available','blocked']))
                        title="Ряд {{ $entry->seat->row_label }}, место {{ $entry->seat->number }} {{ $entry->held_until?->format('H:i') }}">{{ $entry->seat->row_label }}·{{ $entry->seat->number }}</button>
                @endforeach
            </form>
        </div>
    @endif
</section>
@endforeach
@endsection
