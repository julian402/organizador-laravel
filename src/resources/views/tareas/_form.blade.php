{{--
    HU-06: campos compartidos por crear y editar (CA-06.1, CA-06.5, CA-06.11).
    Variables: $tarea (nueva o existente) y $estados ([valor => etiqueta]).
    old() conserva lo que escribió el usuario si la validación falla.
--}}
@php
    $estadoActual = old('estado', $tarea->estado?->value);
@endphp

<div class="field">
    <label for="nombre">Nombre</label>
    <input id="nombre" type="text" name="nombre" maxlength="{{ \App\Http\Requests\TareaRequest::MAX_NOMBRE }}"
           value="{{ old('nombre', $tarea->nombre) }}"
           class="@error('nombre') is-invalid @enderror" placeholder="Ej.: Preparar la exposición del Sprint 3" autofocus>
    @error('nombre') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="descripcion">Descripción <span class="opcional">(opcional)</span></label>
    <textarea id="descripcion" name="descripcion" rows="4" placeholder="Detalles, pasos o notas (opcional)"
              maxlength="{{ \App\Http\Requests\TareaRequest::MAX_DESCRIPCION }}"
              class="@error('descripcion') is-invalid @enderror">{{ old('descripcion', $tarea->descripcion) }}</textarea>
    @error('descripcion') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="fila-campos">
    <div class="field">
        <label for="fecha_inicio">Fecha de inicio</label>
        <input id="fecha_inicio" type="date" name="fecha_inicio"
               value="{{ old('fecha_inicio', $tarea->fecha_inicio?->format('Y-m-d')) }}"
               class="@error('fecha_inicio') is-invalid @enderror">
        @error('fecha_inicio') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label for="fecha_fin">Fecha de fin</label>
        <input id="fecha_fin" type="date" name="fecha_fin"
               value="{{ old('fecha_fin', $tarea->fecha_fin?->format('Y-m-d')) }}"
               class="@error('fecha_fin') is-invalid @enderror">
        <div class="hint">Debe ser igual o posterior a la fecha de inicio.</div>
        @error('fecha_fin') <div class="error">{{ $message }}</div> @enderror
    </div>
</div>

{{-- El estado se elige con botones de opción (radio): las 3 opciones se ven de una vez y basta un clic.
     Visualmente son "píldoras"; para el navegador y los lectores de pantalla siguen siendo radios normales. --}}
<fieldset class="field">
    <legend>Estado</legend>
    <div @class(['opciones-estado', 'is-invalid' => $errors->has('estado')])>
        @foreach ($estados as $valor => $etiqueta)
            <label class="opcion-estado {{ $valor }}">
                <input type="radio" name="estado" value="{{ $valor }}" @checked($estadoActual === $valor)>
                <span>{{ $etiqueta }}</span>
            </label>
        @endforeach
    </div>
    @error('estado') <div class="error">{{ $message }}</div> @enderror
</fieldset>
