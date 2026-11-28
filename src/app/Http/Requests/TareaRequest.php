<?php

namespace App\Http\Requests;

use App\Enums\EstadoTarea;
use App\Rules\FechaFinNoAnteriorAlInicio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * HU-06: validaciones para crear y editar una tarea (CA-06.1, CA-06.2, CA-06.10 y CA-06.11).
 *
 * Se usa en TareaController::store() y ::update(); así crear y editar aplican las mismas reglas.
 */
class TareaRequest extends FormRequest
{
    public const MAX_NOMBRE = 120;

    public const MAX_DESCRIPCION = 2000;

    /**
     * Quién puede usar este formulario: lo resuelven el middleware `auth` (CA-06.9) y
     * TareaPolicy (solo el dueño edita su tarea). Aquí no se repite esa lógica.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // CA-06.1 y CA-06.2: nombre, fechas y estado son obligatorios; la descripción no.
            'nombre' => ['required', 'string', 'max:'.self::MAX_NOMBRE],
            'descripcion' => ['nullable', 'string', 'max:'.self::MAX_DESCRIPCION],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],

            // `bail`: si fecha_fin falta o tiene otro formato, se muestra solo ese error y no
            // se evalúa la comparación con la fecha de inicio.
            'fecha_fin' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                new FechaFinNoAnteriorAlInicio($this->input('fecha_inicio')),
            ],

            // CA-06.10: solo Pendiente, En progreso o Completada.
            'estado' => ['required', Rule::enum(EstadoTarea::class)],
        ];
    }

    /**
     * CA-06.11: cada mensaje dice qué dato corregir y cómo.
     */
    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'nombre.max' => 'El nombre no puede tener más de :max caracteres.',
            'descripcion.max' => 'La descripción no puede tener más de :max caracteres.',
            'date_format' => 'La :attribute debe ser una fecha válida (día, mes y año).',
            'estado.enum' => 'El estado debe ser Pendiente, En progreso o Completada.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
            'fecha_inicio' => 'fecha de inicio',
            'fecha_fin' => 'fecha de fin',
            'estado' => 'estado',
        ];
    }
}
