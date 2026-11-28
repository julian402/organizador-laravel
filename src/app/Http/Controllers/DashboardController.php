<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTarea;
use App\Support\Hoy;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Área privada del organizador (HU-02, CA-02.5 y CA-02.6).
 * Desde el Sprint 3 es un panel de resumen de las tareas (HU-06, CA-06.17).
 */
class DashboardController extends Controller
{
    /** Cuántas tareas se muestran en "Próximas tareas". */
    public const PROXIMAS = 5;

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $hoy = Hoy::fecha();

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

        $total = (int) $conteo->sum();
        $completadas = (int) ($conteo[EstadoTarea::Completada->value] ?? 0);

        // Tareas sin completar cuyo plazo todavía no termina, de la más próxima a la más lejana.
        $proximas = $user->tareas()
            ->where('estado', '!=', EstadoTarea::Completada->value)
            ->where('fecha_fin', '>=', $hoy->toDateString())
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->limit(self::PROXIMAS)
            ->get();

        // CA-06.16: tareas sin completar cuya fecha de fin ya pasó.
        $vencidas = $user->tareas()
            ->where('estado', '!=', EstadoTarea::Completada->value)
            ->where('fecha_fin', '<', $hoy->toDateString())
            ->count();

        return view('dashboard', [
            'user' => $user,
            'resumen' => $resumen,
            'total' => $total,
            'completadas' => $completadas,
            // Porcentaje entero; sin tareas se muestra 0 % (evita dividir entre cero).
            'porcentaje' => $total > 0 ? intdiv($completadas * 100, $total) : 0,
            'proximas' => $proximas,
            'vencidas' => $vencidas,
            'hoy' => $hoy,
        ]);
    }
}
