<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $event ? 'Редактировать' : 'Новое событие' }} — БИЛЕТЫ И ТОЧКА</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ticket-site admin">
    @include('components.account-header')
    @include('admin.nav')

    <main class="admin-page editor">
        <a class="back-link" href="{{ route('admin.events.index') }}">← Все события</a>
        <div class="page-title">
            <div><h1>{{ $event ? 'Изменить событие' : 'Новое событие' }}</h1><p>Заполните информацию о мероприятии и билетах.</p></div>
        </div>
        @if($errors->any())<div class="errors">{{ $errors->first() }}</div>@endif
        @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif

        @if($event)
            <a class="button mb-5" href="{{ route('admin.inventory',$event) }}">Схема зала и услуги</a>
        @else
            <details class="form-block mb-5" @if(!$venue) open @endif>
                <summary>Площадка и схема · {{ $venue?->name ?? 'Новая площадка' }}</summary>
                <p>Выберите до заполнения формы. При смене схемы поля заполнятся заново.</p>
                <div class="flex flex-wrap gap-3 mt-4">
                    <a class="edit-link" href="{{ route('admin.events.create') }}">Новая площадка</a>
                    @foreach($venues as $place)
                        <a class="edit-link" href="{{ route('admin.events.create',['venue_id'=>$place->id]) }}">{{ $place->name }} · новая схема</a>
                        @foreach($place->seatingCharts as $plan)
                            <a class="edit-link" href="{{ route('admin.events.create',['chart_id'=>$plan->id]) }}">{{ $place->name }} · схема №{{ $plan->id }}</a>
                        @endforeach
                    @endforeach
                </div>
            </details>
        @endif
        <form class="event-form"  id="event-admin-form" data-new-event="{{ $event ? 'false' : 'true' }}" method="POST" action="{{ $event ? route('admin.events.update', $event) : route('admin.events.store') }}">
            @csrf
            @if($venue)<input type="hidden" name="venue_id" value="{{ $venue->id }}">@endif
            @if($chart)<input type="hidden" name="chart_id" value="{{ $chart->id }}">@endif
            @if($event)@method('PUT')@endif

            <section class="form-block">
                <div class="form-title"><span>1</span><div><b>Информация о событии</b><small>Название, категория и текст для афиши</small></div></div>
                <div class="fields two-col">
                    <label>Название события<input name="title" value="{{ old('title', $event?->title) }}" required maxlength="160" placeholder="Например, NEON CITY LIVE">@error('title')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label>Категория
                        <select name="category" id="event-category" required>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" @selected(old('category', $event?->category ?? 'Концерт') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('category')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="field-wide">Схема мест
                        <select name="map_template">
                            <option value="">Автоматически по категории</option>
                            @foreach(\App\Enums\EventMapTemplate::cases() as $layout)
                                <option value="{{ $layout->value }}" @selected(old('map_template', $event?->map_template) === $layout->value)>{{ $layout->title() }}</option>
                            @endforeach
                        </select>
                        @error('map_template')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="field-wide">Описание<textarea name="description" rows="4" required>{{ old('description', $event?->description) }}</textarea>@error('description')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label>Дата и время<input type="datetime-local" name="starts_at" min="{{ now()->addMinute()->format('Y-m-d\TH:i') }}" value="{{ old('starts_at', $event?->starts_at?->format('Y-m-d\TH:i')) }}" required>@error('starts_at')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label>Окончание<input type="datetime-local" name="ends_at" value="{{ old('ends_at', $event?->ends_at?->format('Y-m-d\TH:i')) }}">@error('ends_at')<small>{{ $message }}</small>@enderror</label>
                    <label>Организатор<select name="organizer_id">
                        @foreach($organizers as $person)
                            <option value="{{ $person->id }}" @selected(old('organizer_id',$event?->organizer_id ?? auth()->id())==$person->id)>{{ $person->name }} · {{ $person->email }}</option>
                        @endforeach
                    </select></label>
                    <label>Статус<select name="status"><option value="draft" @selected(old('status', $event?->status ?? 'draft') === 'draft')>Черновик</option><option value="published" @selected(old('status', $event?->status ?? 'draft') === 'published')>Опубликовано</option></select></label>
                    <label class="field-wide">Ссылка на изображение афиши<input type="url" name="image_url" value="{{ old('image_url', $event?->image_url) }}" placeholder="https://…">@error('image_url')<small class="field-error">{{ $message }}</small>@enderror</label>
                </div>
            </section>

            <section class="form-block">
                <div class="form-title"><span>2</span><div><b>Площадка</b><small>Название и адрес отображаются в каталоге</small></div></div>
                <div class="fields two-col">
                    <label>Название площадки<input name="venue_name" @readonly($venue && !$event) value="{{ old('venue_name', $venue?->name) }}" required placeholder="Дворец спорта">@error('venue_name')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label>Город и адрес<input name="address" @readonly($venue && !$event) value="{{ old('address', $venue?->address) }}" required placeholder="Москва, Ходынский бульвар, 3">@error('address')<small class="field-error">{{ $message }}</small>@enderror</label>
                </div>
            </section>

            <section class="form-block">
                <div class="form-title"><span>3</span><div><b>Билетные зоны</b><small>Укажите название, количество мест и цену билета</small></div></div>
                @php($zoneCount = count(old('sections', $sections)))
                <label class="zone-count" for="zone-count">Количество билетных зон
                    <select id="zone-count" @disabled($shared)>@for($count = 1; $count <= 5; $count++)<option value="{{ $count }}" @selected($zoneCount === $count)>{{ $count }}</option>@endfor</select>
                </label>
                @error('sections')<p class="form-error">{{ $message }}</p>@enderror
                <div class="zones three-zones">
                    @for($i = 0; $i < 5; $i++)
                        @php($section = $sections[$i] ?? ['label' => 'Зона '.($i + 1), 'price' => 1000, 'capacity' => 100])
                        <fieldset class="zone" data-zone-index="{{ $i }}" @disabled($i >= $zoneCount) @if($i >= $zoneCount) hidden @endif>
                            <div class="zone-name">Ценовая зона {{ $i + 1 }}</div>
                            <label>Название зоны<input @readonly($shared) name="sections[{{ $i }}][label]" value="{{ old("sections.$i.label", $section['label']) }}" required maxlength="60">@error("sections.$i.label")<small class="field-error">{{ $message }}</small>@enderror</label>
                            <label>Тариф<input name="sections[{{ $i }}][tier]" value="{{ old("sections.$i.tier",$section['tier']??'') }}" placeholder="Как название зоны" maxlength="60"></label>
                            <label>Лимит на заказ<input type="number" min="1" max="8" name="sections[{{ $i }}][limit]" value="{{ old("sections.$i.limit",$section['limit']??8) }}"></label>
                            @foreach(['sales_start'=>'Начало продаж','sales_end'=>'Конец продаж'] as $field=>$caption)
                                <label>{{ $caption }}<input type="datetime-local" name="sections[{{ $i }}][{{ $field }}]" value="{{ old("sections.$i.$field",$section[$field]??'') }}"></label>
                            @endforeach
                            <label>Цена за билет, ₽<input type="number" name="sections[{{ $i }}][price]" min="1" max="10000000" step="1" value="{{ old("sections.$i.price", $section['price']) }}" required>@error("sections.$i.price")<small class="field-error">{{ $message }}</small>@enderror</label>
                            @if($shared || ($event && isset($sections[$i])))
                                <input type="hidden" name="sections[{{ $i }}][standing]" value="{{ (int)($section['standing']??false) }}">
                                <span>{{ ($section['standing']??false)?'Без рассадки':'С рассадкой' }}</span>
                            @else
                            <label class="standing"><input type="checkbox" name="sections[{{ $i }}][standing]" value="1" @checked(old("sections.$i.standing", $section['standing'] ?? false))> Без рассадки</label>
                            @endif
                            <label>Количество мест<input type="number" @readonly($shared) name="sections[{{ $i }}][capacity]" min="1" max="5000" step="1" value="{{ old("sections.$i.capacity", $section['capacity']) }}" required>@error("sections.$i.capacity")<small class="field-error">{{ $message }}</small>@enderror</label>
                        </fieldset>
                    @endfor
                </div>
            </section>

            <div class="form-actions"><a class="link" href="{{ route('admin.events.index') }}">Отменить</a><button class="button primary" type="submit">{{ $event ? 'Сохранить изменения' : 'Создать событие' }}</button></div>
        </form>
    </main>
    <footer class="footer">@include('components.brand')<span>Управление событиями</span><span><a href="{{ route('home') }}">На сайт </a></span></footer>
</body>
</html>
