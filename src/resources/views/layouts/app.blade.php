<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Inicio') · {{ config('app.name') }}</title>
    {{-- ?v= cambia cuando cambia el archivo: así el navegador no usa un CSS viejo guardado en caché tras un despliegue --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
        <nav class="nav">
            @auth
                <a href="{{ route('dashboard') }}">Mi panel</a>
                {{-- HU-06 --}}
                <a href="{{ route('tareas.index') }}">Mis tareas</a>
                <a href="{{ route('calendario') }}">Calendario</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn link">Cerrar sesión</button>
                </form>
            @else
                <a href="{{ route('login') }}">Iniciar sesión</a>
                <a class="btn" href="{{ route('register') }}">Crear cuenta</a>
            @endauth
        </nav>
    </header>

    <main class="container">
        @yield('content')
    </main>
</body>
</html>
