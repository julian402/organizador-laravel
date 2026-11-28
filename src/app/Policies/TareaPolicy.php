<?php

namespace App\Policies;

use App\Models\Tarea;
use App\Models\User;

/**
 * HU-06 (CA-06.13): un usuario solo puede ver, editar y eliminar sus propias tareas.
 *
 * Laravel encuentra esta política por convención de nombres (Tarea → TareaPolicy). Si el método
 * devuelve false, Gate::authorize() responde 403 Prohibido.
 *
 * Decisión que recorren las pruebas de caja blanca:
 *   - Rama verdadera (es el dueño)  → 200 y se muestran los datos.
 *   - Rama falsa     (es otro user) → 403 y no se muestra ni se modifica nada.
 */
class TareaPolicy
{
    public function view(User $user, Tarea $tarea): bool
    {
        return $this->esDueno($user, $tarea);
    }

    public function update(User $user, Tarea $tarea): bool
    {
        return $this->esDueno($user, $tarea);
    }

    public function delete(User $user, Tarea $tarea): bool
    {
        return $this->esDueno($user, $tarea);
    }

    /**
     * Comparación estricta de ids (ambos enteros) para no depender de conversiones de tipo.
     */
    private function esDueno(User $user, Tarea $tarea): bool
    {
        return $user->id === $tarea->user_id;
    }
}
