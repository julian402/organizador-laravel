{{-- HU-06 (CA-06.4): datos completos de una tarea --}}
@extends('layouts.app')

@section('title', $tarea->nombre)

@section('content')
<div class="card wide">
    @if (session('status'))
        <div class="alert ok">{{ session('status') }}</div>
    @endif

    <div class="toolbar">
        <h1>{{ $tarea->nombre }}</h1>
        <span class="badge {{ $tarea->estado->value }}">{{ $tarea->estado->etiqueta() }}</span>
    </div>

    <dl class="detalle">
        <dt>Descripción</dt>
        {{-- nl2br(e()) respeta los saltos de línea y sigue escapando el HTML --}}
        <dd>{!! $tarea->descripcion ? nl2br(e($tarea->descripcion)) : '<span class="muted">Sin descripción</span>' !!}</dd>

        <dt>Fecha de inicio</dt>
        <dd>{{ $tarea->fecha_inicio->format('d/m/Y') }}</dd>

        <dt>Fecha de fin</dt>
        <dd>{{ $tarea->fecha_fin->format('d/m/Y') }}</dd>

        <dt>Estado</dt>
        <dd>{{ $tarea->estado->etiqueta() }}</dd>
    </dl>

    <div class="acciones">
        <a class="btn" href="{{ route('tareas.edit', $tarea) }}">Editar</a>
        <a class="btn secondary" href="{{ route('calendario', ['mes' => $tarea->fecha_inicio->format('Y-m')]) }}">Ver en el calendario</a>
        <a class="btn danger" href="{{ route('tareas.eliminar', $tarea) }}">Eliminar</a>
        <a class="btn link" href="{{ route('tareas.index') }}">&larr; Volver al listado</a>
    </div>
</div>
@endsection
