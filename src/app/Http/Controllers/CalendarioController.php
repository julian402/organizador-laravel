<?php

namespace App\Http\Controllers;

use App\Support\CalendarioMensual;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * HU-06 (CA-06.3, CA-06.6, CA-06.8): vista mensual con las tareas del usuario.
 *
 * Se arma en el servidor (sin librerías externas) para respetar la política CSP de la app
 * y para que las pruebas automáticas puedan revisar qué tareas aparecen en cada día.
 */
class CalendarioController extends Controller
{
    /**
     * Zona horaria de los usuarios. La app guarda en UTC, pero "hoy" debe ser el día de Colombia
     * (a las 8 p. m. en Bogotá ya es el día siguiente en UTC).
     */
    public const ZONA_USUARIO = 'America/Bogota';

    public function __invoke(Request $request): View
    {
        // ?mes=2026-11 → noviembre de 2026. Sin parámetro o con un valor inválido: el mes actual.
        $calendario = CalendarioMensual::desdeParametro(
            $request->query('mes'),
            CarbonImmutable::now(self::ZONA_USUARIO),
        );

        // Solo las tareas del usuario que cruzan los días visibles (incluye días de los meses vecinos).
        $tareas = $request->user()->tareas()
            ->queCruzaElRango($calendario->inicioCuadricula(), $calendario->finCuadricula())
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->get();

        return view('calendario.index', [
            'calendario' => $calendario,
            'semanas' => $calendario->semanas($tareas),
        ]);
    }
}
