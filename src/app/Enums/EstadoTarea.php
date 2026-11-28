<?php

namespace App\Enums;

/**
 * HU-06 (CA-06.10): estados permitidos de una tarea.
 *
 * El valor (`pendiente`, `en_progreso`, `completada`) es lo que se guarda en la BD y viaja en los
 * formularios; la etiqueta es el texto que ve el usuario. Al ser un enum, cualquier otro valor
 * se rechaza en la validación (Rule::enum) y no puede llegar al modelo.
 */
enum EstadoTarea: string
{
    case Pendiente = 'pendiente';
    case EnProgreso = 'en_progreso';
    case Completada = 'completada';

    /**
     * Texto en español que se muestra en listados, detalle, formulario y calendario.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProgreso => 'En progreso',
            self::Completada => 'Completada',
        };
    }

    /**
     * Opciones para el <select> del formulario: [valor => etiqueta], en el orden del flujo de trabajo.
     *
     * @return array<string, string>
     */
    public static function opciones(): array
    {
        $opciones = [];

        foreach (self::cases() as $estado) {
            $opciones[$estado->value] = $estado->etiqueta();
        }

        return $opciones;
    }
}
