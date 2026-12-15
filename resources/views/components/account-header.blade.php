<header class="header user-header">
    @include('components.brand')
    <nav class="user-nav flex flex-wrap items-center justify-center" aria-label="Основное меню">
        <a href="{{ route('home') }}">События</a>
        <a href="{{ route('profile') }}" @if(request()->routeIs('profile')) aria-current="page" @endif>Мой профиль</a>
        @if(auth()->user()->role === \App\Enums\UserRole::Admin)
            <a href="{{ route('admin.events.index') }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif>Админ-панель</a>
        @endif
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="login" type="submit">Выйти</button>
    </form>
</header>
