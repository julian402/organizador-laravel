<?php

namespace Database\Factories;

use App\Enums\EstadoTarea;
use App\Models\Tarea;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Tareas de prueba (HU-06). Por defecto: pendiente, del 10 al 12 de noviembre de 2026.
 * Las pruebas cambian solo los campos que les importan.
 *
 * @extends Factory<Tarea>
 */
class TareaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nombre' => fake()->sentence(3),
            'descripcion' => fake()->optional()->paragraph(),
            'fecha_inicio' => '2026-11-10',
            'fecha_fin' => '2026-11-12',
            'estado' => EstadoTarea::Pendiente,
        ];
    }
}
