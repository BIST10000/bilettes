@extends('admin.layout')
@section('title','Площадки')
@section('content')
@foreach(collect([null])->concat($venues->items()) as $place)
<details class="form-block" @if(!$place) open @endif>
    <summary>{{ $place ? $place->name.' · '.$place->address : 'Новая площадка' }}</summary>
    <form method="POST" action="{{ route('admin.saveVenue',$place) }}" class="form-row">
        @csrf
        @foreach(['name'=>'Название','city'=>'Город','address'=>'Адрес','latitude'=>'Широта','longitude'=>'Долгота'] as $key=>$label)
            <label>{{ $label }}<input name="{{ $key }}" value="{{ $place?->$key }}" @required(in_array($key,['name','address']))></label>
        @endforeach
        <button class="button">Сохранить</button>
    </form>
    @if($place)
        <div class="row">
            <span>Событий · {{ $place->events_count }}</span>
            <a class="link" href="{{ route('admin.events.create',['venue_id'=>$place->id]) }}">Создать событие</a>
            @foreach($place->seatingCharts as $chart)
                <a class="link" href="{{ route('admin.events.create',['chart_id'=>$chart->id]) }}">Использовать схему №{{ $chart->id }}</a>
            @endforeach
            <form method="POST" action="{{ route('admin.deleteVenue',$place) }}" onsubmit="return confirm('Удалить площадку?')">@csrf @method('DELETE')<button class="delete-link">Удалить</button></form>
        </div>
    @endif
</details>
@endforeach
{{ $venues->links() }}
@endsection
