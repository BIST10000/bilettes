<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Админ-панель</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="ticket-site admin">
    @include('components.account-header')
    @include('admin.nav')
    <main class="admin-page desk">
        <div class="page-title"><h1>@yield('title')</h1>@yield('action')</div>
        @if(session('status'))<p role="status" class="alert">{{ session('status') }}</p>@endif
        @if($errors->any())<p role="alert" class="errors">{{ $errors->first() }}</p>@endif
        @yield('content')
    </main>
    <footer class="footer">@include('components.brand')<a href="{{ route('home') }}">К афише</a></footer>
</body>
</html>
