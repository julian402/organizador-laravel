<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Fecha de "hoy" para los usuarios del organizador.
 *
 * La app guarda las horas en UTC, pero los usuarios están en Colombia: a las 8 p. m. en Bogotá ya
 * es el día siguiente en UTC. Todo lo que dependa de "hoy" (calendario, tareas vencidas, próximas
 * tareas) usa esta clase para que no haya diferencias entre pantallas.
 */
final class Hoy
{
    public const ZONA_USUARIO = 'America/Bogota';

    /** Día actual del usuario, a las 00:00. */
    public static function fecha(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONA_USUARIO)->startOfDay();
    }
}
