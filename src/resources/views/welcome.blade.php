@extends('layouts.app')

@section('title', 'Bienvenido')

@section('content')
<section class="hero">
    <span class="hero-logo"><x-icono nombre="check" /></span>
    <h1>{{ config('app.name') }}</h1>
    <p class="hero-texto">Organiza tus tareas y actividades en un solo lugar.</p>
    <div class="acciones centradas">
        <a class="btn grande" href="{{ route('register') }}">Crear cuenta</a>
        <a class="btn secondary grande" href="{{ route('login') }}">Ya tengo cuenta</a>
    </div>

    <ul class="beneficios">
        <li><span class="acceso-icono"><x-icono nombre="lista" /></span><strong>Tus tareas</strong><span class="muted">Crea, edita y marca como completadas con un clic.</span></li>
        <li><span class="acceso-icono"><x-icono nombre="calendario" /></span><strong>Calendario</strong><span class="muted">Mira de un vistazo qué tienes cada día del mes.</span></li>
        <li><span class="acceso-icono"><x-icono nombre="candado" /></span><strong>Privado</strong><span class="muted">Solo tú puedes ver y modificar tus tareas.</span></li>
    </ul>
</section>
@endsection
