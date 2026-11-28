{{--
    Mi panel (HU-02 y HU-06, CA-06.17): saludo, avance, resumen por estado y próximas tareas.
    Variables: $user, $resumen, $total, $completadas, $porcentaje, $proximas, $vencidas, $hoy.
--}}
@extends('layouts.app')

@section('title', 'Mi panel')

@section('content')
<div class="encabezado">
    <div>
        <h1>Hola, {{ $user->name }}</h1>
        <p class="muted">Esta es tu área privada del organizador. Desde aquí puedes gestionar tus tareas y verlas en el calendario.</p>
    </div>
    <div class="acciones">
        <a class="btn" href="{{ route('tareas.create') }}"><x-icono nombre="mas" /> Nueva tarea</a>
    </div>
</div>

{{-- CA-06.16: aviso visible si hay tareas vencidas, con enlace directo para revisarlas --}}
@if ($vencidas > 0)
    <div class="alert aviso" role="status">
        <x-icono nombre="alerta" />
        @if ($vencidas === 1)
            <span>Tienes <strong>1 tarea vencida</strong>: ya pasó su fecha de fin y aún no está completada.</span>
        @else
            <span>Tienes <strong>{{ $vencidas }} tareas vencidas</strong>: ya pasó su fecha de fin y aún no están completadas.</span>
        @endif
        <a href="{{ route('tareas.index') }}">Revisar</a>
    </div>
@endif

{{-- Resumen por estado: cada tarjeta lleva al listado filtrado por ese estado --}}
<div class="resumen">
    @foreach ($resumen as $item)
        <a class="resumen-item {{ $item['estado']->value }}" href="{{ route('tareas.index', ['estado' => $item['estado']->value]) }}">
            <span class="resumen-total">{{ $item['total'] }}</span>
            <span>{{ $item['estado']->etiqueta() }}</span>
        </a>
    @endforeach
</div>

<div class="panel-columnas">
    {{-- Avance general. <progress> en vez de un div con style="width" porque la CSP no permite estilos en línea --}}
    <section class="card wide avance">
        <h2>Tu avance</h2>
        @if ($total === 0)
            <p class="muted">Cuando crees tareas verás aquí cuánto llevas completado.</p>
        @else
            <p class="avance-numero">{{ $porcentaje }} %</p>
            <progress class="barra" max="100" value="{{ $porcentaje }}" aria-label="Porcentaje de tareas completadas">{{ $porcentaje }} %</progress>
            <p class="muted">{{ $completadas }} de {{ $total }} {{ $total === 1 ? 'tarea completada' : 'tareas completadas' }}</p>
        @endif
    </section>

    {{-- Próximas tareas: se pueden completar desde aquí mismo (CA-06.14) --}}
    <section class="card wide proximas">
        <div class="seccion-titulo">
            <h2>Próximas tareas</h2>
            <a href="{{ route('tareas.index') }}">Ver todas <x-icono nombre="derecha" /></a>
        </div>

        @if ($proximas->isEmpty())
            <div class="vacio compacto">
                <span class="vacio-icono"><x-icono nombre="check-circulo" /></span>
                <p class="muted">No tienes tareas pendientes por delante.</p>
                <a class="btn secondary sm" href="{{ route('tareas.create') }}"><x-icono nombre="mas" /> Crear una tarea</a>
            </div>
        @else
            <ul class="lista-tareas">
                @foreach ($proximas as $tarea)
                    @include('tareas._item', ['tarea' => $tarea, 'hoy' => $hoy, 'acciones' => false])
                @endforeach
            </ul>
        @endif
    </section>
</div>

<div class="accesos">
    <a class="acceso" href="{{ route('tareas.index') }}">
        <span class="acceso-icono"><x-icono nombre="lista" /></span>
        <span><strong>Mis tareas</strong><br><span class="muted">Filtra, busca y marca tus tareas</span></span>
    </a>
    <a class="acceso" href="{{ route('calendario') }}">
        <span class="acceso-icono"><x-icono nombre="calendario" /></span>
        <span><strong>Calendario</strong><br><span class="muted">Mira tus tareas por mes</span></span>
    </a>
</div>
@endsection
