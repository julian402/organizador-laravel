<?php

namespace Tests\Feature\Tareas;

use App\Models\Tarea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HU-06 (CA-06.13) — Autorización: cada usuario solo gestiona sus tareas (casos CP-61 a CP-63).
 *
 * Prueba de caja blanca según la "Guía práctica: primera prueba automatizada de caja blanca":
 * se elige cada rama de TareaPolicy::esDueno() conociendo el código.
 *   - Rama falsa  (otro usuario) → 403 y no cambia nada.
 *   - Rama verdadera (el dueño)  → 200 y se muestran sus datos.
 */
class TareaAutorizacionTest extends TestCase
{
    use RefreshDatabase;

    /** CP-61 / CA-06.13: un usuario autenticado NO puede ver, editar ni eliminar la tarea de otro → 403 */
    public function test_cp61_usuario_no_puede_gestionar_tareas_ajenas(): void
    {
        // Arrange: la tarea es de Ana; quien intenta acceder es Beto.
        $ana = User::factory()->create();
        $beto = User::factory()->create();
        $tarea = Tarea::factory()->for($ana)->create(['nombre' => 'Tarea privada de Ana']);

        // Act + Assert: cada operación responde 403 Prohibido.
        $this->actingAs($beto);
        $this->get(route('tareas.show', $tarea))->assertForbidden()->assertDontSee('Tarea privada de Ana');
        $this->get(route('tareas.edit', $tarea))->assertForbidden();
        $this->get(route('tareas.eliminar', $tarea))->assertForbidden();
        $this->put(route('tareas.update', $tarea), [
            'nombre' => 'Modificada por Beto',
            'fecha_inicio' => '2026-11-10',
            'fecha_fin' => '2026-11-12',
            'estado' => 'completada',
        ])->assertForbidden();
        $this->delete(route('tareas.destroy', $tarea))->assertForbidden();

        // Assert: la tarea sigue existiendo y sin cambios.
        $this->assertModelExists($tarea);
        $this->assertSame('Tarea privada de Ana', $tarea->fresh()->nombre);
    }

    /** CP-62 / CA-06.13, CA-06.4: rama autorizada, el dueño sí accede y ve sus datos */
    public function test_cp62_el_dueno_si_accede_a_su_tarea(): void
    {
        // Arrange
        $ana = User::factory()->create();
        $tarea = Tarea::factory()->for($ana)->create(['nombre' => 'Tarea privada de Ana']);

        // Act
        $respuesta = $this->actingAs($ana)->get(route('tareas.show', $tarea));

        // Assert: 200 y los datos mostrados son los de la tarea.
        $respuesta->assertOk()
            ->assertSee('Tarea privada de Ana')
            ->assertSee('10/11/2026');
        $this->assertTrue($respuesta->viewData('tarea')->is($tarea));
    }

    /** CP-63 / CA-06.13: el listado y el calendario solo muestran las tareas propias */
    public function test_cp63_listado_y_calendario_solo_muestran_tareas_propias(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();
        Tarea::factory()->for($ana)->create(['nombre' => 'Tarea de Ana']);
        Tarea::factory()->for($beto)->create(['nombre' => 'Tarea de Beto']);

        $this->actingAs($beto);

        $this->get(route('tareas.index'))
            ->assertSee('Tarea de Beto')
            ->assertDontSee('Tarea de Ana');

        $this->get(route('calendario', ['mes' => '2026-11']))
            ->assertSee('Tarea de Beto')
            ->assertDontSee('Tarea de Ana');
    }
}
