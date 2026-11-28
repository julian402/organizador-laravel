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
        <div class="topbar-inner">
            <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('home') }}">
                <span class="brand-logo"><x-icono nombre="check" /></span>
                {{ config('app.name') }}
            </a>

            <nav class="nav" aria-label="Principal">
                @auth
                    {{-- La sección actual se resalta (aria-current) para que el usuario sepa dónde está --}}
                    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                        <x-icono nombre="panel" /> <span>Mi panel</span>
                    </a>
                    <a href="{{ route('tareas.index') }}" @if (request()->routeIs('tareas.*')) aria-current="page" @endif>
                        <x-icono nombre="lista" /> <span>Mis tareas</span>
                    </a>
                    <a href="{{ route('calendario') }}" @if (request()->routeIs('calendario')) aria-current="page" @endif>
                        <x-icono nombre="calendario" /> <span>Calendario</span>
                    </a>

                    <span class="usuario" title="{{ auth()->user()->email }}">
                        <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="usuario-nombre">{{ auth()->user()->name }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn ghost sm" title="Cerrar sesión">
                            <x-icono nombre="salir" /> <span>Cerrar sesión</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Iniciar sesión</a>
                    <a class="btn sm" href="{{ route('register') }}">Crear cuenta</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container">
        {{-- Mensajes de confirmación de las páginas privadas (crear, editar, completar, eliminar) --}}
        @auth
            @if (session('status'))
                <div class="alert ok" role="status"><x-icono nombre="check-circulo" /> <span>{{ session('status') }}</span></div>
            @endif
        @endauth

        @yield('content')
    </main>
</body>
</html>
