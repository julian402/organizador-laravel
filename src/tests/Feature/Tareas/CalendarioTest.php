<?php

namespace Tests\Feature\Tareas;

use App\Models\Tarea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * HU-06 — Calendario (casos CP-64 a CP-70).
 *
 * Además del HTML, se revisan los datos que recibe la vista ($semanas) para saber con exactitud
 * en qué días aparece cada tarea.
 */
class CalendarioTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = User::factory()->create();
    }

    /**
     * Nombres de las tareas que la vista muestra en la casilla de $fecha.
     *
     * @return list<string>
     */
    private function tareasDelDia(TestResponse $respuesta, string $fecha): array
    {
        foreach ($respuesta->viewData('semanas') as $semana) {
            foreach ($semana as $dia) {
                if ($dia['fecha']->toDateString() === $fecha) {
                    return $dia['tareas']->pluck('nombre')->all();
                }
            }
        }

        $this->fail("El día {$fecha} no aparece en la cuadrícula del calendario.");
    }

    private function verMes(string $mes): TestResponse
    {
        return $this->actingAs($this->ana)->get(route('calendario', ['mes' => $mes]))->assertOk();
    }

    /** CP-64 / CA-06.3: la tarea aparece en cada día de su rango y en ningún otro */
    public function test_cp64_tarea_aparece_en_su_rango_de_fechas(): void
    {
        Tarea::factory()->for($this->ana)->create([
            'nombre' => 'Sprint 3', 'fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-12',
        ]);

        $respuesta = $this->verMes('2026-11')->assertSee('Noviembre 2026')->assertSee('Sprint 3');

        $this->assertSame([], $this->tareasDelDia($respuesta, '2026-11-09'));
        $this->assertSame(['Sprint 3'], $this->tareasDelDia($respuesta, '2026-11-10'));
        $this->assertSame(['Sprint 3'], $this->tareasDelDia($respuesta, '2026-11-11'));
        $this->assertSame(['Sprint 3'], $this->tareasDelDia($respuesta, '2026-11-12'));
        $this->assertSame([], $this->tareasDelDia($respuesta, '2026-11-13'));
    }

    /** CP-65 / CA-06.3: una tarea que cruza de un mes a otro aparece en ambos meses */
    public function test_cp65_tarea_que_cruza_meses(): void
    {
        Tarea::factory()->for($this->ana)->create([
            'nombre' => 'Vacaciones', 'fecha_inicio' => '2026-11-28', 'fecha_fin' => '2026-12-15',
        ]);

        $noviembre = $this->verMes('2026-11');
        $this->assertSame(['Vacaciones'], $this->tareasDelDia($noviembre, '2026-11-30'));

        $diciembre = $this->verMes('2026-12');
        $this->assertSame(['Vacaciones'], $this->tareasDelDia($diciembre, '2026-12-15'));
        $this->assertSame([], $this->tareasDelDia($diciembre, '2026-12-16'));

        // En enero ya no aparece: la consulta solo trae tareas que cruzan los días visibles.
        $this->verMes('2027-01')->assertDontSee('Vacaciones');
    }

    /** CP-66 / CA-06.6: los cambios guardados se reflejan en el calendario */
    public function test_cp66_cambios_se_reflejan_en_el_calendario(): void
    {
        $tarea = Tarea::factory()->for($this->ana)->create([
            'nombre' => 'Antes', 'fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-10',
        ]);

        $this->actingAs($this->ana)->put(route('tareas.update', $tarea), [
            'nombre' => 'Después',
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-21',
            'estado' => 'en_progreso',
        ])->assertSessionHasNoErrors();

        $respuesta = $this->verMes('2026-11')->assertDontSee('Antes');
        $this->assertSame([], $this->tareasDelDia($respuesta, '2026-11-10'));
        $this->assertSame(['Después'], $this->tareasDelDia($respuesta, '2026-11-20'));
        $respuesta->assertSee('class="evento en_progreso"', false);
    }

    /** CP-67 / CA-06.8: una tarea eliminada deja de aparecer en el calendario */
    public function test_cp67_tarea_eliminada_desaparece_del_calendario(): void
    {
        $tarea = Tarea::factory()->for($this->ana)->create(['nombre' => 'Se va a borrar']);
        $this->verMes('2026-11')->assertSee('Se va a borrar');

        $this->delete(route('tareas.destroy', $tarea));

        $this->verMes('2026-11')->assertDontSee('Se va a borrar');
    }

    /** CP-68 / caja blanca: un parámetro ?mes= inválido no produce error, muestra el mes actual */
    public function test_cp68_mes_invalido_muestra_el_mes_actual(): void
    {
        $this->travelTo('2026-11-15 12:00:00');

        foreach (['2026-13', '2026-00', 'abc', '26-11', '1999-01', '2101-01', ''] as $mes) {
            $this->verMes($mes)->assertSee('Noviembre 2026');
        }

        // Un arreglo (?mes[]=1) tampoco rompe la página.
        $this->actingAs($this->ana)->get('/calendario?mes[]=1')->assertOk()->assertSee('Noviembre 2026');
        $this->get(route('calendario'))->assertOk()->assertSee('Noviembre 2026');
    }

    /** CP-69: la navegación entre meses cambia de año correctamente */
    public function test_cp69_navegacion_entre_meses(): void
    {
        $this->verMes('2026-12')
            ->assertSee('Diciembre 2026')
            ->assertSee('mes=2026-11', false)
            ->assertSee('mes=2027-01', false);

        $this->verMes('2027-01')->assertSee('Enero 2027')->assertSee('mes=2026-12', false);
    }

    /**
     * CP-70: el día de hoy se resalta usando la hora de Colombia.
     * A las 03:00 UTC del 1 de diciembre en Bogotá todavía son las 22:00 del 30 de noviembre.
     */
    public function test_cp70_hoy_se_calcula_con_la_hora_de_colombia(): void
    {
        $this->travelTo('2026-12-01 03:00:00'); // UTC

        $respuesta = $this->actingAs($this->ana)->get(route('calendario'))
            ->assertOk()
            ->assertSee('Noviembre 2026');

        // En el HTML, la casilla resaltada (clase "hoy") es la del 30 de noviembre.
        $this->assertMatchesRegularExpression(
            '/class="dia hoy"\s+data-fecha="2026-11-30"/',
            $respuesta->getContent(),
        );

        $hoy = collect($respuesta->viewData('semanas'))->flatten(1)->firstWhere('esHoy', true);
        $this->assertSame('2026-11-30', $hoy['fecha']->toDateString());
    }
}
