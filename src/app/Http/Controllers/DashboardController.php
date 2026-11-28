<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTarea;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Área privada del organizador (HU-02, CA-02.5 y CA-02.6).
 * Desde el Sprint 3 muestra un resumen de las tareas por estado (HU-06).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Una sola consulta: cantidad de tareas agrupadas por estado → ['pendiente' => 3, ...].
        $conteo = $user->tareas()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        // Se recorren todos los estados para mostrar también los que tienen 0 tareas.
        $resumen = [];
        foreach (EstadoTarea::cases() as $estado) {
            $resumen[] = [
                'estado' => $estado,
                'total' => (int) ($conteo[$estado->value] ?? 0),
            ];
        }

        return view('dashboard', ['user' => $user, 'resumen' => $resumen]);
    }
}
