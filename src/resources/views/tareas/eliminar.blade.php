{{-- HU-06 (CA-06.7): confirmación antes de eliminar --}}
@extends('layouts.app')

@section('title', 'Eliminar tarea')

@section('content')
<div class="card center confirmar">
    <span class="icono-grande peligro"><x-icono nombre="papelera" /></span>
    <h1>¿Eliminar esta tarea?</h1>

    <p>Vas a eliminar <strong>{{ $tarea->nombre }}</strong><br>
        <span class="muted">{{ $tarea->fecha_inicio->format('d/m/Y') }} – {{ $tarea->fecha_fin->format('d/m/Y') }}</span></p>
    <p class="muted">Esta acción no se puede deshacer. La tarea dejará de aparecer en el listado y en el calendario.</p>

    {{-- Solo DELETE con token CSRF elimina la tarea; un enlace o GET no puede hacerlo --}}
    <form method="POST" action="{{ route('tareas.destroy', $tarea) }}">
        @csrf
        @method('DELETE')

        <div class="acciones centradas">
            <a class="btn secondary" href="{{ route('tareas.show', $tarea) }}">Cancelar</a>
            <button type="submit" class="btn danger"><x-icono nombre="papelera" /> Sí, eliminar</button>
        </div>
    </form>
</div>
@endsection
