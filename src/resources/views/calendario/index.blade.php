{{--
    HU-06 (CA-06.3, CA-06.6, CA-06.8): calendario mensual.
    Variables: $calendario (App\Support\CalendarioMensual) y $semanas (semanas → días → tareas).
--}}
@extends('layouts.app')

@section('title', 'Calendario')

@section('content')
<div class="card wide">
    <div class="toolbar">
        <h1>{{ $calendario->titulo() }}</h1>
        <nav class="acciones" aria-label="Cambiar de mes">
            <a class="btn secondary" href="{{ route('calendario', ['mes' => $calendario->mesAnterior()]) }}">&larr; Anterior</a>
            <a class="btn secondary" href="{{ route('calendario') }}">Hoy</a>
            <a class="btn secondary" href="{{ route('calendario', ['mes' => $calendario->mesSiguiente()]) }}">Siguiente &rarr;</a>
            <a class="btn" href="{{ route('tareas.create') }}">Nueva tarea</a>
        </nav>
    </div>

    <div class="calendario-scroll">
        <table class="calendario" data-mes="{{ $calendario->mesActual() }}">
            <thead>
                <tr>
                    @foreach (\App\Support\CalendarioMensual::diasDeLaSemana() as $nombreDia)
                        <th scope="col">{{ $nombreDia }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($semanas as $semana)
                    <tr>
                        @foreach ($semana as $dia)
                            {{-- data-fecha permite a las pruebas ubicar la casilla de cada día --}}
                            {{-- @class arma el atributo solo con las clases cuya condición es verdadera --}}
                            <td @class(['dia', 'fuera-del-mes' => ! $dia['delMes'], 'hoy' => $dia['esHoy']])
                                data-fecha="{{ $dia['fecha']->toDateString() }}">
                                <span class="numero">{{ $dia['fecha']->day }}</span>
                                @foreach ($dia['tareas'] as $tarea)
                                    <a class="evento {{ $tarea->estado->value }}" href="{{ route('tareas.show', $tarea) }}"
                                       title="{{ $tarea->nombre }} · {{ $tarea->estado->etiqueta() }}">{{ $tarea->nombre }}</a>
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="leyenda muted">
        <span class="badge pendiente">Pendiente</span>
        <span class="badge en_progreso">En progreso</span>
        <span class="badge completada">Completada</span>
    </p>
</div>
@endsection
