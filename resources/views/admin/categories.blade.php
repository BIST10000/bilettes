@extends('admin.layout')
@section('title','Категории')
@section('content')
@foreach(collect([null])->concat($categories) as $entry)
<div class="row">
    <form class="form-row grow" method="POST" action="{{ route('admin.saveCategory',$entry) }}">
        @csrf
        <label>{{ $entry?'Название':'Новая категория' }}<input required maxlength="80" name="name" value="{{ $entry?->name }}"></label>
        <label>Родительская категория<select name="parent_id">
            <option value="">Без вложенности</option>
            @foreach($categories as $parent)
                @if($parent->id!==$entry?->id)<option value="{{ $parent->id }}" @selected($entry?->parent_id===$parent->id)>{{ $parent->name }}</option>@endif
            @endforeach
        </select></label>
        <button class="button">{{ $entry?'Сохранить':'Добавить' }}</button>
    </form>
    @if($entry)
        <span>{{ $entry->events_count }} соб.</span>
        <form method="POST" action="{{ route('admin.deleteCategory',$entry) }}" onsubmit="return confirm('Удалить категорию?')">@csrf @method('DELETE')<button class="delete-link">Удалить</button></form>
    @endif
</div>
@endforeach
@endsection
