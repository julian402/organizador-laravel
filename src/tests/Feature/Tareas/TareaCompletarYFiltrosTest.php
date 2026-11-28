<?php

namespace Tests\Feature\Tareas;

use App\Enums\EstadoTarea;
use App\Models\Tarea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HU-06 — mejoras de usabilidad (casos CP-72 a CP-84):
 *   CA-06.14 completar / reabrir con un clic,  CA-06.15 filtrar y buscar,
 *   CA-06.16 tareas vencidas,                  CA-06.17 panel de resumen.
 *
 * "Hoy" se fija en el 28/11/2026 a mediodía de Colombia para que los resultados no dependan
 * del día en que se ejecuten las pruebas.
 */
class TareaCompletarYFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-28 17:00:00'); // 12:00 en Bogotá
        $this->ana = User::factory()->create();
        $this->beto = User::factory()->create();
    }

    private function tareaDe(User $user, array $datos = []): Tarea
    {
        return Tarea::factory()->for($user)->create($datos);
    }

    // ------------------------------------------------- CA-06.14: completar con un clic

    /** CP-72 / CA-06.14: una tarea pendiente pasa a Completada con un clic y se vuelve a la página anterior */
    public function test_cp72_marcar_como_completada(): void
    {
        $tarea = $this->tareaDe($this->ana, ['nombre' => 'Leer guía', 'estado' => EstadoTarea::Pendiente]);

        $this->actingAs($this->ana)
            ->from(route('tareas.index', ['estado' => 'pendiente']))
            ->patch(route('tareas.completar', $tarea))
            ->assertRedirect(route('tareas.index', ['estado' => 'pendiente']))
            ->assertSessionHas('status', '¡Bien! Marcaste «Leer guía» como completada.');

        $this->assertSame(EstadoTarea::Completada, $tarea->fresh()->estado);
    }

    /** CP-73 / CA-06.14: una tarea completada vuelve a Pendiente; una en progreso pasa a Completada */
    public function test_cp73_desmarcar_y_en_progreso(): void
    {
        $hecha = $this->tareaDe($this->ana, ['nombre' => 'Hecha', 'estado' => EstadoTarea::Completada]);
        $enCurso = $this->tareaDe($this->ana, ['estado' => EstadoTarea::EnProgreso]);

        $this->actingAs($this->ana)->patch(route('tareas.completar', $hecha))
            ->assertRedirect(route('tareas.index')) // sin página anterior: vuelve al listado
            ->assertSessionHas('status', '«Hecha» volvió a Pendiente.');
        $this->actingAs($this->ana)->patch(route('tareas.completar', $enCurso));

        $this->assertSame(EstadoTarea::Pendiente, $hecha->fresh()->estado);
        $this->assertSame(EstadoTarea::Completada, $enCurso->fresh()->estado);
    }

    /** CP-74 / CA-06.13 + CA-06.14 (caja blanca): no se puede completar la tarea de otro usuario → 403 */
    public function test_cp74_no_completa_tarea_ajena(): void
    {
        $tareaDeBeto = $this->tareaDe($this->beto, ['estado' => EstadoTarea::Pendiente]);

        $this->actingAs($this->ana)->patch(route('tareas.completar', $tareaDeBeto))->assertForbidden();

        $this->assertSame(EstadoTarea::Pendiente, $tareaDeBeto->fresh()->estado);
    }

    /** CP-75 / CA-06.9 + CA-06.14: un visitante va al login; un GET (enlace) no cambia el estado */
    public function test_cp75_visitante_y_get_no_completan(): void
    {
        $tarea = $this->tareaDe($this->ana, ['estado' => EstadoTarea::Pendiente]);

        $this->patch(route('tareas.completar', $tarea))->assertRedirect(route('login'));
        $this->actingAs($this->ana)->get(route('tareas.completar', $tarea))->assertMethodNotAllowed();

        $this->assertSame(EstadoTarea::Pendiente, $tarea->fresh()->estado);
    }

    /** CP-76 / CA-06.14: el listado muestra el botón de completar de cada tarea y la completada tachada */
    public function test_cp76_listado_muestra_boton_de_completar(): void
    {
        $tarea = $this->tareaDe($this->ana, ['nombre' => 'Estudiar', 'estado' => EstadoTarea::Completada]);

        $this->actingAs($this->ana)->get(route('tareas.index'))
            ->assertOk()
            ->assertSee('action="'.route('tareas.completar', $tarea).'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('class="tarea completada"', false)
            ->assertSee('Desmarcar «Estudiar» como completada');
    }

    // ------------------------------------------------- CA-06.15: filtros y búsqueda

    /** CP-77 / CA-06.15: el filtro por estado muestra solo esas tareas y los contadores son correctos */
    public function test_cp77_filtrar_por_estado(): void
    {
        $this->tareaDe($this->ana, ['nombre' => 'Tarea pendiente', 'estado' => EstadoTarea::Pendiente]);
        $this->tareaDe($this->ana, ['nombre' => 'Tarea terminada', 'estado' => EstadoTarea::Completada]);
        $this->tareaDe($this->ana, ['nombre' => 'Otra terminada', 'estado' => EstadoTarea::Completada]);
        $this->tareaDe($this->beto, ['nombre' => 'De Beto', 'estado' => EstadoTarea::Completada]);

        $this->actingAs($this->ana)->get(route('tareas.index', ['estado' => 'completada']))
            ->assertOk()
            ->assertSee('Tarea terminada')->assertSee('Otra terminada')
            ->assertDontSee('Tarea pendiente')->assertDontSee('De Beto')
            ->assertSeeInOrder(['Todas', '3', 'Pendiente', '1', 'En progreso', '0', 'Completada', '2']);
    }

    /** CP-78 / CA-06.15: la búsqueda no distingue mayúsculas y se combina con el filtro de estado */
    public function test_cp78_buscar_por_nombre(): void
    {
        $this->tareaDe($this->ana, ['nombre' => 'Informe de TESTING', 'estado' => EstadoTarea::Pendiente]);
        $this->tareaDe($this->ana, ['nombre' => 'Informe final', 'estado' => EstadoTarea::Completada]);
        $this->tareaDe($this->ana, ['nombre' => 'Comprar café', 'estado' => EstadoTarea::Pendiente]);

        $this->actingAs($this->ana)->get(route('tareas.index', ['q' => '  informe ']))
            ->assertSee('Informe de TESTING')->assertSee('Informe final')->assertDontSee('Comprar café');

        $this->actingAs($this->ana)->get(route('tareas.index', ['q' => 'informe', 'estado' => 'pendiente']))
            ->assertSee('Informe de TESTING')->assertDontSee('Informe final');
    }

    /** CP-79 / CA-06.15 (caja blanca): los comodines % y _ se buscan como texto, no como "cualquier cosa" */
    public function test_cp79_busqueda_escapa_comodines(): void
    {
        $this->tareaDe($this->ana, ['nombre' => 'Subir nota al 100%']);
        $this->tareaDe($this->ana, ['nombre' => 'Repasar']);

        $this->actingAs($this->ana)->get(route('tareas.index', ['q' => '%']))
            ->assertSee('Subir nota al 100%')->assertDontSee('Repasar');

        $this->actingAs($this->ana)->get(route('tareas.index', ['q' => '_']))
            ->assertSee('No hay tareas con ese filtro');
    }

    /** CP-80 / CA-06.15: un estado desconocido o parámetros con forma de arreglo se ignoran (sin error 500) */
    public function test_cp80_parametros_invalidos_se_ignoran(): void
    {
        $this->tareaDe($this->ana, ['nombre' => 'Visible siempre']);

        $this->actingAs($this->ana)->get('/tareas?estado=cancelada')->assertOk()->assertSee('Visible siempre');
        $this->actingAs($this->ana)->get('/tareas?estado[]=pendiente&q[]=x')->assertOk()->assertSee('Visible siempre');
    }

    /** CP-81 / CA-06.15: sin tareas se invita a crear la primera; con filtro sin resultados, a cambiarlo */
    public function test_cp81_estados_vacios(): void
    {
        $this->actingAs($this->ana)->get(route('tareas.index'))
            ->assertSee('Aún no tienes tareas')->assertSee('Crear mi primera tarea');

        $this->tareaDe($this->ana, ['estado' => EstadoTarea::Pendiente]);

        $this->actingAs($this->ana)->get(route('tareas.index', ['estado' => 'completada']))
            ->assertSee('No hay tareas con ese filtro')->assertDontSee('Aún no tienes tareas');
    }

    // ------------------------------------------------- CA-06.16: vencidas

    /** CP-82 / CA-06.16: se marca "Vencida" si el fin ya pasó y no está completada; no si termina hoy */
    public function test_cp82_tareas_vencidas(): void
    {
        $vencida = $this->tareaDe($this->ana, ['nombre' => 'Atrasada', 'fecha_inicio' => '2026-11-20', 'fecha_fin' => '2026-11-27']);
        $this->tareaDe($this->ana, ['nombre' => 'Vence hoy', 'fecha_inicio' => '2026-11-20', 'fecha_fin' => '2026-11-28']);

        $this->actingAs($this->ana)->get(route('tareas.index'))
            ->assertSee('class="tarea vencida"', false)
            ->assertSeeInOrder(['Atrasada', 'Vencida', 'Vence hoy']);
        $this->actingAs($this->ana)->get(route('tareas.show', $vencida))->assertSee('Vencida');

        // Al completarla deja de estar vencida
        $this->actingAs($this->ana)->patch(route('tareas.completar', $vencida));
        $this->actingAs($this->ana)->get(route('tareas.index'))->assertDontSee('class="tarea vencida"', false);
    }

    // ------------------------------------------------- CA-06.17: panel

    /** CP-83 / CA-06.17: el panel muestra el resumen, el avance, el aviso de vencidas y las próximas tareas */
    public function test_cp83_panel_con_resumen(): void
    {
        $this->tareaDe($this->ana, ['nombre' => 'Atrasada', 'fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-02']);
        $this->tareaDe($this->ana, ['nombre' => 'Siguiente', 'fecha_inicio' => '2026-11-29', 'fecha_fin' => '2026-11-30']);
        $this->tareaDe($this->ana, ['nombre' => 'Ya hecha', 'fecha_inicio' => '2026-11-29', 'fecha_fin' => '2026-11-30', 'estado' => EstadoTarea::Completada]);
        $this->tareaDe($this->ana, ['nombre' => 'Lejana', 'fecha_inicio' => '2026-12-10', 'fecha_fin' => '2026-12-12', 'estado' => EstadoTarea::Completada]);

        $this->actingAs($this->ana)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('50 %')                            // 2 de 4 completadas
            ->assertSee('2 de 4 tareas completadas')
            ->assertSee('1 tarea vencida')
            ->assertSee('Siguiente')                       // próxima sin completar
            ->assertDontSee('Ya hecha')                    // las completadas no son "próximas"
            ->assertSee(route('tareas.index', ['estado' => 'pendiente']), false);
    }

    /** CP-84 / CA-06.17: sin tareas el panel no divide entre cero y no muestra aviso de vencidas */
    public function test_cp84_panel_sin_tareas(): void
    {
        $this->actingAs($this->ana)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Cuando crees tareas verás aquí cuánto llevas completado.')
            ->assertSee('No tienes tareas pendientes por delante.')
            ->assertDontSee('vencida');
    }
}
