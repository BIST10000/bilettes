<!doctype html>
<html lang="ru"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $catalogOnly ? 'Афиша — ' : '' }}БИЛЕТЫ — И ТОЧКА</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head><body class="ticket-site home{{ $catalogOnly ? ' catalog' : '' }}">
    <header class="header">
        @include('components.brand')
        <div class="actions">
            <a class="hidden sm:inline-flex" href="{{ route('events.index') }}">Афиша</a>
            @auth
                @if(auth()->user()->role === \App\Enums\UserRole::Admin)<a class="admin-link" href="{{ route('admin.events.index') }}">Админ-панель</a>@endif
                <a class="login" href="{{ route('profile') }}">Мой профиль</a>
            @else
                <a class="login" href="{{ route('login') }}"><svg width="18" height="18" fill="none" viewBox="0 0 20 20" aria-hidden="true" stroke="currentColor" stroke-width="1.7"><circle cx="10" cy="6" r="3.6"/><path d="M3 18a7 6 0 0 1 14 0"/></svg>Войти</a>
            @endauth
        </div>
    </header>
    <main>
        @unless($catalogOnly)<section class="hero relative grid items-center overflow-hidden bg-stage md:grid-cols-2">
            <div class="hero-text relative z-10">
                <h1>Куда<br>пойдём?</h1>
                <p>Концерты, спектакли, матчи и фестивали в твоём городе.</p>
                <a class="button primary" href="{{ route('events.index') }}">Смотреть афишу
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13" stroke="currentColor" stroke-width="2.4"/></svg>
                </a>
            </div>
            <img class="hero-img w-full" src="{{ asset('images/afisha.svg') }}" width="640" height="566" alt="">
        </section>@endunless
        <section class="events" id="events">
            <div class="section-title flex items-center justify-between gap-3">
                <div><h2>{{ $catalogOnly ? 'Афиша событий' : 'Ближайшие события' }}
                </h2>
            </div>
            <a class="link" href="{{ route('events.index', array_filter(['city' => $selectedCity])) }}">Вся афиша</a></div>
            <div class="toolbar flex flex-wrap items-center justify-between gap-4">
                <div class="filters flex flex-wrap gap-2">@foreach($categoryFilters as [$key, $label])
                    <button type="button" class="filter {{ $selectedCategory === $key ? 'active' : '' }}" data-url="{{ route($catalogRoute, array_filter(['category' => $key, 'city' => $selectedCity])) }}" @if($selectedCategory === $key) aria-current="page" @endif>{{ $label }}@if($loop->first) 
                        <span>{{ $catalog->count() }}</span>
                        @endif</button>@endforeach
                    </div>
                    <form class="city-form" method="GET" action="{{ route($catalogRoute) }}">
                        <input type="hidden" name="category" value="{{ $selectedCategory }}">
                        <select aria-label="Город" class="city" id="city-filter" name="city" onchange="this.form.requestSubmit()">
                            <option value="">Все города</option>@foreach($cities as $city)
                            <option value="{{ $city }}" @selected($city === $selectedCity)>{{ $city }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            <div class="results" aria-live="polite">@if($events->isEmpty())<div class="empty">События скоро появятся. Загляните чуть позже.</div>@else
            <div class="event-list">
                @foreach($events as $event)
                    <a class="event" href="{{ route('events.show',$event) }}">
                        <div class="date">
                            <b>{{ $event->starts_at->format('d') }}</b>
                            <span>{{ $event->starts_at->locale('ru')->translatedFormat('M') }}</span>
                        </div>
                        <div class="poster" data-title="{{ $event->title }}">
                            <img src="{{ $event->image_url }}" alt="">
                        </div>
                        <div class="event-info min-w-0">
                            <span>{{ $event->category }} · {{ $event->starts_at->format('H:i') }}</span>
                            <h3>{{ $event->title }}</h3>
                            <p>{{ $event->venue->name }} · {{ $event->venue->address }}</p>
                        </div>
                        @php($price=$event->ticketTypes->filter(fn($type)=>$type->onSale())->min('price_cents'))
                        <div class="price">{{ $price===null?'Продажи закрыты':'от '.number_format($price/100,0,'',' ').' ₽' }}</div>
                    </a>
                @endforeach</div>@endif</div>
        </section>

    </main><footer class="footer">@include('components.brand')<span>© БИЛЕТЫ — И ТОЧКА 2026</span></footer>
</body></html>
