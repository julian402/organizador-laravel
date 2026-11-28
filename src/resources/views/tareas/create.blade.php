{{-- HU-06 (CA-06.1): crear tarea --}}
@extends('layouts.app')

@section('title', 'Nueva tarea')

@section('content')
<a class="volver" href="{{ route('tareas.index') }}"><x-icono nombre="izquierda" /> Mis tareas</a>

<div class="card form-tarea">
    <h1>Nueva tarea</h1>
    <p class="muted">Completa los datos. La tarea aparecerá en tu listado y en el calendario.</p>

    {{-- novalidate: las validaciones las hace el servidor (CA-06.2, CA-06.10, CA-06.11) --}}
    <form method="POST" action="{{ route('tareas.store') }}" novalidate>
        @csrf

        @include('tareas._form')

        <div class="acciones">
            <button type="submit" class="btn"><x-icono nombre="check" /> Guardar tarea</button>
            <a class="btn secondary" href="{{ route('tareas.index') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
