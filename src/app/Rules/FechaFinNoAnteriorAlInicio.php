<?php

namespace App\Rules;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * HU-06 (CA-06.2): la fecha de fin no puede ser anterior a la fecha de inicio.
 *
 * Regla de negocio: fecha_fin >= fecha_inicio.
 *   - Rama verdadera (fin >= inicio): la regla pasa y la tarea se guarda.
 *   - Rama falsa     (fin <  inicio): la regla falla y se muestra MENSAJE.
 *
 * Es una clase propia (y no `after_or_equal`) para que la decisión quede en nuestro código y las
 * pruebas de caja blanca puedan recorrer cada camino y verlo en el reporte de cobertura.
 */
class FechaFinNoAnteriorAlInicio implements ValidationRule
{
    public const MENSAJE = 'La fecha de fin no puede ser anterior a la fecha de inicio.';

    private const FORMATO = 'Y-m-d';

    /**
     * @param  mixed  $fechaInicio  valor de fecha_inicio tal como llegó en la petición
     */
    public function __construct(private readonly mixed $fechaInicio) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $inicio = $this->aFecha($this->fechaInicio);
        $fin = $this->aFecha($value);

        // Camino 1: falta una fecha o tiene un formato inválido. Ese error ya lo reporta la regla
        // `required` / `date_format` de su propio campo; aquí no se repite para no confundir.
        if ($inicio === null || $fin === null) {
            return;
        }

        // Camino 2 (rama falsa de la regla de negocio): fechas invertidas.
        if ($fin->lessThan($inicio)) {
            $fail(self::MENSAJE);
        }

        // Camino 3 (rama verdadera): fin igual o posterior al inicio, no hay error.
    }

    /**
     * Convierte el texto 'AAAA-MM-DD' en fecha. Devuelve null si no es texto o si la fecha no
     * existe (p. ej. 2026-02-30), en vez de dejar que PHP la "corrija" al mes siguiente.
     */
    private function aFecha(mixed $valor): ?CarbonImmutable
    {
        if (! is_string($valor)) {
            return null;
        }

        // Se usa DateTimeImmutable porque devuelve false con texto inválido (Carbon lanza excepción).
        // El "!" pone la hora en 00:00:00 para comparar solo fechas.
        $fecha = \DateTimeImmutable::createFromFormat('!'.self::FORMATO, $valor);

        // createFromFormat acepta 2026-02-30 y lo convierte en 2026-03-02, o 2026-1-5 en 2026-01-05:
        // se descartan comprobando que al volver a texto quede exactamente igual.
        if ($fecha === false || $fecha->format(self::FORMATO) !== $valor) {
            return null;
        }

        return CarbonImmutable::instance($fecha);
    }
}
