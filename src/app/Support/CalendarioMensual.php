<?php

namespace App\Support;

use App\Models\Tarea;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * HU-06 (CA-06.3, CA-06.6, CA-06.8): arma la cuadrícula de un mes para la vista de calendario.
 *
 * No consulta la BD ni conoce la petición HTTP: recibe el mes y las tareas, y devuelve semanas
 * con días. Así se puede probar de forma unitaria cada decisión (mes inválido, días de otros
 * meses, tareas que cruzan meses, el día de hoy).
 *
 * La cuadrícula empieza en lunes y termina en domingo, como el calendario colombiano habitual,
 * por eso puede incluir días del mes anterior y del siguiente.
 */
class CalendarioMensual
{
    /** Formato del parámetro ?mes= de la URL, p. ej. 2026-11. */
    public const FORMATO_MES = 'Y-m';

    /** Años aceptados en la URL; fuera de este rango se muestra el mes actual. */
    public const ANIO_MINIMO = 2000;

    public const ANIO_MAXIMO = 2100;

    private function __construct(
        private readonly CarbonImmutable $mes,
        private readonly CarbonImmutable $hoy,
    ) {}

    /**
     * Crea el calendario a partir del parámetro ?mes=AAAA-MM.
     *
     * Si el parámetro falta, no es texto (p. ej. ?mes[]=1), no tiene el formato correcto o está
     * fuera de rango, se muestra el mes de $hoy en lugar de producir un error.
     *
     * @param  mixed  $parametro  valor crudo de la URL
     * @param  CarbonImmutable  $hoy  fecha actual en la zona horaria del usuario (se recibe para
     *                                poder fijarla en las pruebas)
     */
    public static function desdeParametro(mixed $parametro, CarbonImmutable $hoy): self
    {
        $hoy = $hoy->startOfDay();

        // El mes por defecto se arma con el año y mes de $hoy en la zona de la app, para que toda
        // la cuadrícula quede en la misma zona horaria.
        $mesDeHoy = CarbonImmutable::create($hoy->year, $hoy->month, 1)->startOfDay();

        return new self(self::interpretarMes($parametro) ?? $mesDeHoy, $hoy);
    }

    /**
     * Devuelve el primer día del mes indicado, o null si el texto no es un mes válido.
     */
    private static function interpretarMes(mixed $parametro): ?CarbonImmutable
    {
        if (! is_string($parametro) || preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $parametro, $partes) !== 1) {
            return null;
        }

        $anio = (int) $partes[1];

        if ($anio < self::ANIO_MINIMO || $anio > self::ANIO_MAXIMO) {
            return null;
        }

        return CarbonImmutable::create($anio, (int) $partes[2], 1)->startOfDay();
    }

    /** Primer día visible (lunes de la semana del día 1). Se usa para consultar la BD. */
    public function inicioCuadricula(): CarbonImmutable
    {
        return $this->mes->startOfWeek(CarbonImmutable::MONDAY);
    }

    /** Último día visible (domingo de la semana del último día del mes). */
    public function finCuadricula(): CarbonImmutable
    {
        return $this->mes->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay();
    }

    /** Título en español, p. ej. "Noviembre 2026". */
    public function titulo(): string
    {
        return ucfirst($this->mes->locale('es')->isoFormat('MMMM YYYY'));
    }

    /** Valor de ?mes= para los botones de navegación. */
    public function mesAnterior(): string
    {
        return $this->mes->subMonthNoOverflow()->format(self::FORMATO_MES);
    }

    public function mesSiguiente(): string
    {
        return $this->mes->addMonthNoOverflow()->format(self::FORMATO_MES);
    }

    public function mesActual(): string
    {
        return $this->mes->format(self::FORMATO_MES);
    }

    /**
     * Construye las semanas del mes. Cada día trae las tareas cuyo rango lo incluye.
     *
     * @param  Collection<int, Tarea>  $tareas  tareas del usuario que cruzan la cuadrícula
     * @return list<list<array{fecha: CarbonImmutable, delMes: bool, esHoy: bool, tareas: Collection<int, Tarea>}>>
     */
    public function semanas(Collection $tareas): array
    {
        $semanas = [];
        $dia = $this->inicioCuadricula();
        $fin = $this->finCuadricula();

        while ($dia->lessThanOrEqualTo($fin)) {
            $semana = [];

            for ($i = 0; $i < 7; $i++) {
                $semana[] = [
                    'fecha' => $dia,
                    // Los días del mes anterior/siguiente se pintan atenuados en la vista.
                    'delMes' => $dia->month === $this->mes->month,
                    // Se compara el texto de la fecha (no el instante) porque $hoy viene en la zona
                    // horaria del usuario y la cuadrícula en la de la app.
                    'esHoy' => $dia->toDateString() === $this->hoy->toDateString(),
                    // CA-06.3: una tarea aparece en cada día de su rango, no solo en el de inicio.
                    'tareas' => $tareas->filter(fn (Tarea $tarea) => $tarea->ocurreEl($dia))->values(),
                ];

                $dia = $dia->addDay();
            }

            $semanas[] = $semana;
        }

        return $semanas;
    }

    /**
     * Nombres cortos de los días para el encabezado (lunes a domingo).
     *
     * @return list<string>
     */
    public static function diasDeLaSemana(): array
    {
        return ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
    }
}
