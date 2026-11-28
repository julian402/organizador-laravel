{{-- HU-06 (CA-06.3, CA-06.6, CA-06.8): listado de las tareas del usuario --}}
@extends('layouts.app')

@section('title', 'Mis tareas')

@section('content')
<div class="card wide">
    <div class="toolbar">
        <h1>Mis tareas</h1>
        <div class="acciones">
            <a class="btn secondary" href="{{ route('calendario') }}">Ver calendario</a>
            <a class="btn" href="{{ route('tareas.create') }}">Nueva tarea</a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert ok">{{ session('status') }}</div>
    @endif

    @if ($tareas->isEmpty())
        <p class="muted">Aún no tienes tareas. Crea la primera con el botón <strong>Nueva tarea</strong>.</p>
    @else
        <div class="tabla-scroll">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Estado</th>
                        <th><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tareas as $tarea)
                        <tr>
                            {{-- {{ }} escapa el HTML: un nombre como <script> se muestra como texto --}}
                            <td><a href="{{ route('tareas.show', $tarea) }}">{{ $tarea->nombre }}</a></td>
                            <td>{{ $tarea->fecha_inicio->format('d/m/Y') }}</td>
                            <td>{{ $tarea->fecha_fin->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $tarea->estado->value }}">{{ $tarea->estado->etiqueta() }}</span></td>
                            <td class="acciones-fila">
                                <a href="{{ route('tareas.edit', $tarea) }}">Editar</a>
                                <a class="peligro" href="{{ route('tareas.eliminar', $tarea) }}">Eliminar</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Paginación simple: solo se muestra si hay más de una página --}}
        @if ($tareas->hasPages())
            <nav class="paginacion" aria-label="Paginación">
                @if ($tareas->previousPageUrl())
                    <a href="{{ $tareas->previousPageUrl() }}">&larr; Anterior</a>
                @endif
                <span class="muted">Página {{ $tareas->currentPage() }} de {{ $tareas->lastPage() }}</span>
                @if ($tareas->nextPageUrl())
                    <a href="{{ $tareas->nextPageUrl() }}">Siguiente &rarr;</a>
                @endif
            </nav>
        @endif
    @endif
</div>
@endsection
