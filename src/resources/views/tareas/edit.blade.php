{{-- HU-06 (CA-06.5): editar tarea --}}
@extends('layouts.app')

@section('title', 'Editar tarea')

@section('content')
<div class="card form-tarea">
    <h1>Editar tarea</h1>

    <form method="POST" action="{{ route('tareas.update', $tarea) }}" novalidate>
        @csrf
        {{-- Los formularios HTML solo envían GET/POST; Laravel lee _method=PUT --}}
        @method('PUT')

        @include('tareas._form')

        <div class="acciones">
            <button type="submit" class="btn">Guardar cambios</button>
            <a class="btn secondary" href="{{ route('tareas.show', $tarea) }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
