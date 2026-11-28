@extends('layouts.app')

@section('title', 'Mi panel')

@section('content')
<div class="card wide">
    <h1>Hola, {{ $user->name }}</h1>
    <p class="muted">Esta es tu área privada del organizador. Desde aquí puedes gestionar tus tareas y verlas en el calendario.</p>

    {{-- HU-06: resumen de tareas por estado --}}
    <div class="resumen">
        @foreach ($resumen as $item)
            <div class="resumen-item {{ $item['estado']->value }}">
                <span class="resumen-total">{{ $item['total'] }}</span>
                <span>{{ $item['estado']->etiqueta() }}</span>
            </div>
        @endforeach
    </div>

    <div class="acciones">
        <a class="btn" href="{{ route('tareas.create') }}">Nueva tarea</a>
        <a class="btn secondary" href="{{ route('tareas.index') }}">Mis tareas</a>
        <a class="btn secondary" href="{{ route('calendario') }}">Calendario</a>
    </div>
</div>
@endsection
