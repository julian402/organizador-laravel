{{--
    HU-06 (CA-06.3, CA-06.6, CA-06.8): calendario mensual.
    Variables: $calendario (App\Support\CalendarioMensual) y $semanas (semanas → días → tareas).
--}}
@extends('layouts.app')

@section('title', 'Calendario')

@section('content')
<div class="encabezado">
    <div>
        <h1>Calendario</h1>
        <p class="muted">Cada tarea aparece en todos los días entre su fecha de inicio y su fecha de fin. Haz clic en una para ver el detalle.</p>
    </div>
    <div class="acciones">
        <a class="btn" href="{{ route('tareas.create') }}"><x-icono nombre="mas" /> Nueva tarea</a>
    </div>
</div>

<div class="card wide">
    <div class="cal-barra">
        <nav class="cal-nav" aria-label="Cambiar de mes">
            <a class="btn-icono" href="{{ route('calendario', ['mes' => $calendario->mesAnterior()]) }}" title="Mes anterior" aria-label="Mes anterior"><x-icono nombre="izquierda" /></a>
            <a class="btn-icono" href="{{ route('calendario', ['mes' => $calendario->mesSiguiente()]) }}" title="Mes siguiente" aria-label="Mes siguiente"><x-icono nombre="derecha" /></a>
            <a class="btn secondary sm" href="{{ route('calendario') }}">Hoy</a>
        </nav>
        <h2 class="cal-titulo">{{ $calendario->titulo() }}</h2>
        <p class="leyenda">
            <span class="punto pendiente"></span> Pendiente
            <span class="punto en_progreso"></span> En progreso
            <span class="punto completada"></span> Completada
        </p>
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
</div>
@endsection
