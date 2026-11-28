<?php

namespace Tests\Unit;

use App\Enums\EstadoTarea;
use App\Models\Tarea;
use App\Models\User;
use App\Policies\TareaPolicy;
use App\Support\Hoy;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Pruebas unitarias UT-18 a UT-22 — modelo Tarea, TareaPolicy y enum EstadoTarea (HU-06).
 * Todo en memoria, sin BD.
 */
class TareaTest extends TestCase
{
    /** UT-18 / CA-06.3: ocurreEl() incluye los extremos del rango y excluye el día anterior y el siguiente */
    public function test_ut18_ocurre_el_incluye_los_extremos(): void
    {
        $tarea = new Tarea(['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-12']);

        $esperado = [
            '2026-11-09' => false,
            '2026-11-10' => true,  // primer día
            '2026-11-11' => true,
            '2026-11-12' => true,  // último día
            '2026-11-13' => false,
        ];

        foreach ($esperado as $dia => $resultado) {
            $this->assertSame($resultado, $tarea->ocurreEl(CarbonImmutable::parse($dia)), "Día {$dia}");
        }
    }

    /** UT-19 / CA-06.13: TareaPolicy permite al dueño (rama verdadera) y niega a otro usuario (rama falsa) */
    public function test_ut19_politica_solo_permite_al_dueno(): void
    {
        $politica = new TareaPolicy;
        $dueno = (new User)->forceFill(['id' => 1]);
        $otro = (new User)->forceFill(['id' => 2]);
        $tarea = (new Tarea)->forceFill(['user_id' => 1]);

        foreach (['view', 'update', 'delete'] as $accion) {
            $this->assertTrue($politica->{$accion}($dueno, $tarea), "{$accion}: el dueño debe poder");
            $this->assertFalse($politica->{$accion}($otro, $tarea), "{$accion}: otro usuario no debe poder");
        }
    }

    /** UT-20 / CA-06.10: los estados permitidos son exactamente tres, con su etiqueta en español */
    public function test_ut20_estados_permitidos(): void
    {
        $this->assertSame(
            ['pendiente' => 'Pendiente', 'en_progreso' => 'En progreso', 'completada' => 'Completada'],
            EstadoTarea::opciones(),
        );
        $this->assertNull(EstadoTarea::tryFrom('cancelada'));
    }

    /**
     * UT-21 / CA-06.16: estaVencida() — tabla de decisión con sus tres condiciones:
     * fin antes de hoy (vencida), fin igual a hoy (aún no), y completada (nunca vencida).
     */
    public function test_ut21_tarea_vencida(): void
    {
        $hoy = CarbonImmutable::parse('2026-11-28');
        $casos = [
            // [fecha_fin, estado, ¿vencida?]
            ['2026-11-27', EstadoTarea::Pendiente, true],    // terminó ayer y no se hizo
            ['2026-11-27', EstadoTarea::EnProgreso, true],
            ['2026-11-28', EstadoTarea::Pendiente, false],   // termina hoy: todavía hay tiempo
            ['2026-11-29', EstadoTarea::Pendiente, false],
            ['2026-11-27', EstadoTarea::Completada, false],  // completada: no se marca como vencida
        ];

        foreach ($casos as [$fin, $estado, $esperado]) {
            $tarea = new Tarea(['fecha_inicio' => '2026-11-01', 'fecha_fin' => $fin, 'estado' => $estado]);
            $this->assertSame($esperado, $tarea->estaVencida($hoy), "fin {$fin}, {$estado->value}");
        }
    }

    /** UT-22: Hoy::fecha() usa el día de Colombia, no el de UTC (a las 03:00 UTC en Bogotá aún es el día anterior) */
    public function test_ut22_hoy_usa_la_zona_de_colombia(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-01 03:00:00', 'UTC'));

        $this->assertSame('2026-11-30', Hoy::fecha()->toDateString());
        $this->assertSame('00:00:00', Hoy::fecha()->format('H:i:s'));
    }
}
