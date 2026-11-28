{{--
    HU-06 (CA-06.4): datos completos de una tarea.
    CA-06.14: desde aquí también se puede marcar/desmarcar como completada con un clic.
    Variables: $tarea, $hoy.
--}}
@extends('layouts.app')

@section('title', $tarea->nombre)

@section('content')
<a class="volver" href="{{ route('tareas.index') }}"><x-icono nombre="izquierda" /> Mis tareas</a>

<div class="card wide detalle-tarea">
    <div class="detalle-cabecera">
        <div>
            <div class="tarea-meta">
                <span class="badge {{ $tarea->estado->value }}">{{ $tarea->estado->etiqueta() }}</span>
                @if ($tarea->estaVencida($hoy))
                    <span class="badge vencida"><x-icono nombre="alerta" /> Vencida</span>
                @endif
            </div>
            <h1 @class(['tachado' => $tarea->estaCompletada()])>{{ $tarea->nombre }}</h1>
        </div>

        {{-- CA-06.14: botón grande para completar o reabrir sin pasar por el formulario --}}
        <form method="POST" action="{{ route('tareas.completar', $tarea) }}">
            @csrf
            @method('PATCH')
            @if ($tarea->estaCompletada())
                <button type="submit" class="btn secondary"><x-icono nombre="circulo" /> Marcar como pendiente</button>
            @else
                <button type="submit" class="btn exito"><x-icono nombre="check" /> Marcar como completada</button>
            @endif
        </form>
    </div>

    <dl class="detalle">
        <div class="detalle-dato">
            <dt><x-icono nombre="calendario" /> Fecha de inicio</dt>
            <dd>{{ $tarea->fecha_inicio->format('d/m/Y') }}</dd>
        </div>
        <div class="detalle-dato">
            <dt><x-icono nombre="reloj" /> Fecha de fin</dt>
            <dd>{{ $tarea->fecha_fin->format('d/m/Y') }}</dd>
        </div>
        <div class="detalle-dato">
            <dt><x-icono nombre="progreso" /> Estado</dt>
            <dd>{{ $tarea->estado->etiqueta() }}</dd>
        </div>
        <div class="detalle-dato ancho">
            <dt>Descripción</dt>
            {{-- nl2br(e()) respeta los saltos de línea y sigue escapando el HTML --}}
            <dd>{!! $tarea->descripcion ? nl2br(e($tarea->descripcion)) : '<span class="muted">Sin descripción</span>' !!}</dd>
        </div>
    </dl>

    <div class="acciones">
        <a class="btn" href="{{ route('tareas.edit', $tarea) }}"><x-icono nombre="lapiz" /> Editar</a>
        <a class="btn secondary" href="{{ route('calendario', ['mes' => $tarea->fecha_inicio->format('Y-m')]) }}"><x-icono nombre="calendario" /> Ver en el calendario</a>
        <a class="btn danger-suave" href="{{ route('tareas.eliminar', $tarea) }}"><x-icono nombre="papelera" /> Eliminar</a>
    </div>
</div>
@endsection
