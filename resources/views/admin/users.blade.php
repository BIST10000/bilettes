@extends('admin.layout')
@section('title','Пользователи')
@section('content')
<form class="form-row"><input aria-label="Поиск" name="q" value="{{ request('q') }}" placeholder="Имя или почта"><button class="button">Найти</button></form>
<div class="listing users-list">
    <div class="list-head" aria-hidden="true"><span>Пользователь</span><span>Заказы</span><span>События</span><span>Роль</span></div>
@forelse($users as $person)
<div class="row">
    <div><b>{{ $person->name }}</b><p>{{ $person->email }}</p></div>
    <span class="qty"><span>Заказы</span> {{ $person->ticket_orders_count }}</span>
    <span class="qty"><span>События</span> {{ $person->organized_events_count }}</span>
    @if($person->is(auth()->user()))<div class="own-role"><b>{{ $person->role->label() }}</b><span>Ваш аккаунт</span></div>
    @else
        <form method="POST" class="form-row" action="{{ route('admin.role',$person) }}" onsubmit="return confirm('Изменить права пользователя?')">
            @csrf @method('PATCH')
            <select name="role" aria-label="Роль">
                @foreach($roles as $key=>$label)<option value="{{ $key }}" @selected($person->role->value===$key)>{{ $label }}</option>@endforeach
            </select>
            <button class="button">Сохранить</button>
        </form>
    @endif
</div>
@empty<p>Нет совпадений</p>@endforelse
</div>
{{ $users->links() }}
@endsection
