{{--
    Una tarea dentro de una lista (Mis tareas y Mi panel). Variables: $tarea, $hoy.
    $acciones (opcional, por defecto true): muestra los botones Editar y Eliminar.
--}}
@php
    $completada = $tarea->estaCompletada();
    $vencida = $tarea->estaVencida($hoy);
    $acciones ??= true;
@endphp

<li @class(['tarea', 'completada' => $completada, 'vencida' => $vencida])>
    {{-- CA-06.14: marcar/desmarcar con un clic. Es un formulario PATCH con CSRF (no un enlace),
         así no se puede cambiar el estado desde una página externa. --}}
    <form method="POST" action="{{ route('tareas.completar', $tarea) }}" class="tarea-check">
        @csrf
        @method('PATCH')
        <button type="submit" class="check {{ $completada ? 'marcado' : '' }}"
                title="{{ $completada ? 'Marcar como pendiente' : 'Marcar como completada' }}"
                aria-label="{{ $completada ? 'Desmarcar' : 'Marcar' }} «{{ $tarea->nombre }}» como completada">
            <x-icono nombre="check" />
        </button>
    </form>

    <div class="tarea-cuerpo">
        <a class="tarea-nombre" href="{{ route('tareas.show', $tarea) }}">{{ $tarea->nombre }}</a>
        <div class="tarea-meta">
            <span class="meta-fecha">
                <x-icono nombre="calendario" />
                @if ($tarea->fecha_inicio->equalTo($tarea->fecha_fin))
                    {{ $tarea->fecha_inicio->format('d/m/Y') }}
                @else
                    {{ $tarea->fecha_inicio->format('d/m/Y') }} – {{ $tarea->fecha_fin->format('d/m/Y') }}
                @endif
            </span>
            <span class="badge {{ $tarea->estado->value }}">{{ $tarea->estado->etiqueta() }}</span>
            @if ($vencida)
                <span class="badge vencida"><x-icono nombre="alerta" /> Vencida</span>
            @endif
        </div>
    </div>

    @if ($acciones)
        <div class="tarea-acciones">
            <a class="btn-icono" href="{{ route('tareas.edit', $tarea) }}" title="Editar" aria-label="Editar «{{ $tarea->nombre }}»">
                <x-icono nombre="lapiz" />
            </a>
            <a class="btn-icono peligro" href="{{ route('tareas.eliminar', $tarea) }}" title="Eliminar" aria-label="Eliminar «{{ $tarea->nombre }}»">
                <x-icono nombre="papelera" />
            </a>
        </div>
    @endif
</li>
