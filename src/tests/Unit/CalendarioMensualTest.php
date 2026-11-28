<?php

namespace Tests\Unit;

use App\Models\Tarea;
use App\Support\CalendarioMensual;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Pruebas unitarias UT-14 a UT-17 — clase CalendarioMensual (HU-06, CA-06.3).
 * No usan la BD: las tareas se crean solo en memoria.
 */
class CalendarioMensualTest extends TestCase
{
    private CarbonImmutable $hoy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hoy = CarbonImmutable::create(2026, 11, 28, 15, 30);
    }

    private function calendario(mixed $mes): CalendarioMensual
    {
        return CalendarioMensual::desdeParametro($mes, $this->hoy);
    }

    /** Tarea en memoria (no se guarda). */
    private function tarea(string $nombre, string $inicio, string $fin): Tarea
    {
        return new Tarea(['nombre' => $nombre, 'fecha_inicio' => $inicio, 'fecha_fin' => $fin, 'estado' => 'pendiente']);
    }

    /** UT-14: desdeParametro() acepta AAAA-MM válido y usa el mes de hoy en cualquier otro caso */
    public function test_ut14_interpreta_el_parametro_mes(): void
    {
        // Rama válida
        $this->assertSame('2027-02', $this->calendario('2027-02')->mesActual());
        $this->assertSame('2000-01', $this->calendario('2000-01')->mesActual()); // límite inferior
        $this->assertSame('2100-12', $this->calendario('2100-12')->mesActual()); // límite superior

        // Rama inválida: formato, mes fuera de 01-12, año fuera de rango, tipo distinto de texto
        foreach ([null, '', 'abc', '2026-13', '2026-00', '2026-1', '1999-12', '2101-01', ['2026-11'], 202611] as $invalido) {
            $this->assertSame('2026-11', $this->calendario($invalido)->mesActual(), 'Valor: '.json_encode($invalido));
        }
    }

    /** UT-15: la cuadrícula empieza en lunes, termina en domingo y marca días del mes y hoy */
    public function test_ut15_cuadricula_de_lunes_a_domingo(): void
    {
        // Noviembre 2026 empieza en domingo → la cuadrícula arranca el lunes 26 de octubre.
        $noviembre = $this->calendario('2026-11');
        $this->assertSame('2026-10-26', $noviembre->inicioCuadricula()->toDateString());
        $this->assertSame('2026-12-06', $noviembre->finCuadricula()->toDateString());

        $semanas = $noviembre->semanas(collect());
        $this->assertCount(6, $semanas);
        foreach ($semanas as $semana) {
            $this->assertCount(7, $semana);
            $this->assertTrue($semana[0]['fecha']->isMonday());
            $this->assertTrue($semana[6]['fecha']->isSunday());
        }

        $dias = collect($semanas)->flatten(1);
        $this->assertFalse($dias->first()['delMes']);                       // 26 de octubre
        $this->assertTrue($dias->firstWhere(fn ($d) => $d['fecha']->toDateString() === '2026-11-01')['delMes']);
        $this->assertSame(['2026-11-28'], $dias->where('esHoy', true)->map(fn ($d) => $d['fecha']->toDateString())->values()->all());

        // Febrero 2027 empieza en lunes y tiene 28 días → exactamente 4 semanas (caso límite).
        $febrero = $this->calendario('2027-02');
        $this->assertCount(4, $febrero->semanas(collect()));
        $this->assertSame('2027-02-01', $febrero->inicioCuadricula()->toDateString());
        $this->assertSame('2027-02-28', $febrero->finCuadricula()->toDateString());

        // En otro mes, ningún día es "hoy".
        $this->assertFalse(collect($febrero->semanas(collect()))->flatten(1)->contains('esHoy', true));
    }

    /** UT-16: cada tarea se ubica en todos los días de su rango, incluidos los de meses vecinos */
    public function test_ut16_ubica_las_tareas_en_sus_dias(): void
    {
        $tareas = collect([
            $this->tarea('Un día', '2026-11-05', '2026-11-05'),
            $this->tarea('Cruza meses', '2026-10-30', '2026-11-02'),
        ]);

        $porDia = collect($this->calendario('2026-11')->semanas($tareas))
            ->flatten(1)
            ->mapWithKeys(fn ($d) => [$d['fecha']->toDateString() => $d['tareas']->pluck('nombre')->all()]);

        $this->assertSame([], $porDia['2026-10-29']);
        $this->assertSame(['Cruza meses'], $porDia['2026-10-30']);
        $this->assertSame(['Cruza meses'], $porDia['2026-11-02']);
        $this->assertSame([], $porDia['2026-11-04']);
        $this->assertSame(['Un día'], $porDia['2026-11-05']);
        $this->assertSame([], $porDia['2026-11-06']);
    }

    /** UT-17: título en español y navegación al mes anterior/siguiente (con cambio de año) */
    public function test_ut17_titulo_y_navegacion(): void
    {
        $this->assertSame('Noviembre 2026', $this->calendario('2026-11')->titulo());

        $enero = $this->calendario('2027-01');
        $this->assertSame('Enero 2027', $enero->titulo());
        $this->assertSame('2026-12', $enero->mesAnterior());
        $this->assertSame('2027-02', $enero->mesSiguiente());

        $this->assertSame('2027-01', $this->calendario('2026-12')->mesSiguiente());
        $this->assertSame(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'], CalendarioMensual::diasDeLaSemana());
    }
}
