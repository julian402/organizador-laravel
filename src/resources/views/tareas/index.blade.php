{{--
    HU-06 (CA-06.3, CA-06.6, CA-06.8, CA-06.14, CA-06.15): listado de las tareas del usuario.
    Variables: $tareas (paginadas), $estadoActual (EstadoTarea|null), $busqueda, $conteo, $hoy.
--}}
@extends('layouts.app')

@section('title', 'Mis tareas')

@section('content')
<div class="encabezado">
    <div>
        <h1>Mis tareas</h1>
        <p class="muted">Marca el círculo para completar una tarea. Haz clic en el nombre para ver el detalle.</p>
    </div>
    <div class="acciones">
        <a class="btn secondary" href="{{ route('calendario') }}"><x-icono nombre="calendario" /> Ver calendario</a>
        <a class="btn" href="{{ route('tareas.create') }}"><x-icono nombre="mas" /> Nueva tarea</a>
    </div>
</div>

<div class="card wide">
    {{-- CA-06.15: filtros por estado (pestañas) y búsqueda por nombre --}}
    <div class="filtros">
        <nav class="pestanas" aria-label="Filtrar por estado">
            @php
                $pestanas = ['todas' => 'Todas'] + \App\Enums\EstadoTarea::opciones();
            @endphp
            @foreach ($pestanas as $valor => $etiqueta)
                @php
                    $activa = $valor === 'todas' ? $estadoActual === null : $estadoActual?->value === $valor;
                    $parametros = array_filter(['estado' => $valor === 'todas' ? null : $valor, 'q' => $busqueda ?: null]);
                @endphp
                <a href="{{ route('tareas.index', $parametros) }}" @class(['pestana', 'activa' => $activa])
                   @if ($activa) aria-current="page" @endif>
                    {{ $etiqueta }} <span class="contador">{{ $conteo[$valor] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('tareas.index') }}" class="buscador" role="search">
            @if ($estadoActual)
                <input type="hidden" name="estado" value="{{ $estadoActual->value }}">
            @endif
            <x-icono nombre="buscar" />
            <input type="search" name="q" value="{{ $busqueda }}" placeholder="Buscar por nombre…"
                   maxlength="{{ \App\Http\Controllers\TareaController::MAX_BUSQUEDA }}" aria-label="Buscar tareas por nombre">
        </form>
    </div>

    @if ($tareas->isEmpty())
        {{-- Estado vacío: explica qué hacer en vez de mostrar una tabla vacía --}}
        <div class="vacio">
            <span class="vacio-icono"><x-icono nombre="lista" /></span>
            @if ($conteo['todas'] === 0)
                <h2>Aún no tienes tareas</h2>
                <p class="muted">Crea tu primera tarea y aparecerá aquí y en el calendario.</p>
                <a class="btn" href="{{ route('tareas.create') }}"><x-icono nombre="mas" /> Crear mi primera tarea</a>
            @else
                <h2>No hay tareas con ese filtro</h2>
                <p class="muted">Prueba con otro estado o cambia el texto de búsqueda.</p>
                <a class="btn secondary" href="{{ route('tareas.index') }}">Ver todas las tareas</a>
            @endif
        </div>
    @else
        <ul class="lista-tareas">
            @foreach ($tareas as $tarea)
                @include('tareas._item', ['tarea' => $tarea, 'hoy' => $hoy])
            @endforeach
        </ul>

        {{-- Paginación simple: solo se muestra si hay más de una página --}}
        @if ($tareas->hasPages())
            <nav class="paginacion" aria-label="Paginación">
                @if ($tareas->previousPageUrl())
                    <a class="btn secondary sm" href="{{ $tareas->previousPageUrl() }}"><x-icono nombre="izquierda" /> Anterior</a>
                @endif
                <span class="muted">Página {{ $tareas->currentPage() }} de {{ $tareas->lastPage() }}</span>
                @if ($tareas->nextPageUrl())
                    <a class="btn secondary sm" href="{{ $tareas->nextPageUrl() }}">Siguiente <x-icono nombre="derecha" /></a>
                @endif
            </nav>
        @endif
    @endif
</div>
@endsection
