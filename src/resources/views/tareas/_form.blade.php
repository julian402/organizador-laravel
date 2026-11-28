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
           class="@error('nombre') is-invalid @enderror" autofocus>
    @error('nombre') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="descripcion">Descripción <span class="muted">(opcional)</span></label>
    <textarea id="descripcion" name="descripcion" rows="4"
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

<div class="field">
    <label for="estado">Estado</label>
    <select id="estado" name="estado" class="@error('estado') is-invalid @enderror">
        @foreach ($estados as $valor => $etiqueta)
            <option value="{{ $valor }}" @selected($estadoActual === $valor)>{{ $etiqueta }}</option>
        @endforeach
    </select>
    @error('estado') <div class="error">{{ $message }}</div> @enderror
</div>
