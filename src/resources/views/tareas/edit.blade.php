{{-- HU-06 (CA-06.5): editar tarea --}}
@extends('layouts.app')

@section('title', 'Editar tarea')

@section('content')
<a class="volver" href="{{ route('tareas.show', $tarea) }}"><x-icono nombre="izquierda" /> Volver a la tarea</a>

<div class="card form-tarea">
    <h1>Editar tarea</h1>
    <p class="muted">Cambia lo que necesites y guarda. Los cambios se verán en el listado y en el calendario.</p>

    <form method="POST" action="{{ route('tareas.update', $tarea) }}" novalidate>
        @csrf
        {{-- Los formularios HTML solo envían GET/POST; Laravel lee _method=PUT --}}
        @method('PUT')

        @include('tareas._form')

        <div class="acciones">
            <button type="submit" class="btn"><x-icono nombre="check" /> Guardar cambios</button>
            <a class="btn secondary" href="{{ route('tareas.show', $tarea) }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
