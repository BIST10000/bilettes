<nav class="admin-nav flex flex-wrap gap-2" aria-label="Управление">
    @foreach(['dashboard'=>'Обзор','events.index'=>'События','categories'=>'Категории','venues'=>'Площадки','orders'=>'Заказы','tickets'=>'Билеты','payments'=>'Платежи','users'=>'Пользователи'] as $name=>$title)
        <a href="{{ route('admin.'.$name) }}" @if(request()->routeIs('admin.'.$name) || ($name==='events.index' && request()->routeIs('admin.events.*','admin.inventory')) || ($name==='orders' && request()->routeIs('admin.order'))) aria-current="page" @endif>{{ $title }}</a>
    @endforeach
</nav>
