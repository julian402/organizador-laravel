<?php

namespace Tests\Feature\Tareas;

use App\Enums\EstadoTarea;
use App\Models\Tarea;
use App\Models\User;
use App\Rules\FechaFinNoAnteriorAlInicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HU-06 — CRUD de tareas (casos CP-43 a CP-60).
 *
 * Cada prueba sigue el patrón Arrange–Act–Assert (preparar, actuar, comprobar).
 */
class TareaCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = User::factory()->create(['email' => 'ana@test.local']);
    }

    /** Datos válidos de una tarea; cada prueba cambia solo lo que necesita. */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Entregar informe de testing',
            'descripcion' => 'Incluir capturas y reporte de cobertura.',
            'fecha_inicio' => '2026-11-10',
            'fecha_fin' => '2026-11-12',
            'estado' => 'pendiente',
        ], $cambios);
    }

    /** Envía el formulario de creación como lo haría el navegador (desde /tareas/crear). */
    private function crear(array $datos)
    {
        return $this->actingAs($this->ana)
            ->from(route('tareas.create'))
            ->post(route('tareas.store'), $datos);
    }

    // ---------------------------------------------------------------- Crear (CA-06.1, CA-06.2)

    /**
     * CP-71 / CA-06.1: el formulario de creación muestra los cinco campos y Pendiente por defecto.
     * Se agregó después de la 2.ª medición: el reporte de cobertura mostró que
     * TareaController::create() (líneas 44–47) nunca se ejecutaba.
     */
    public function test_cp71_formulario_de_creacion(): void
    {
        $this->actingAs($this->ana)->get(route('tareas.create'))
            ->assertOk()
            ->assertSee('Nueva tarea')
            ->assertSee('name="nombre"', false)
            ->assertSee('name="descripcion"', false)
            ->assertSee('name="fecha_inicio"', false)
            ->assertSee('name="fecha_fin"', false)
            ->assertSee('name="estado"', false)
            ->assertSee('<option value="pendiente" selected>Pendiente</option>', false)
            ->assertSee('<option value="en_progreso" >En progreso</option>', false)
            ->assertSee('<option value="completada" >Completada</option>', false);
    }

    /** CP-43 / CA-06.1: se crea una tarea con los cinco campos y queda a nombre del usuario */
    public function test_cp43_crear_tarea_con_los_cinco_campos(): void
    {
        $respuesta = $this->crear($this->datosValidos());

        $tarea = Tarea::sole();
        $respuesta->assertRedirect(route('tareas.show', $tarea))
            ->assertSessionHas('status', 'La tarea se creó correctamente.');

        $this->assertSame($this->ana->id, $tarea->user_id);
        $this->assertSame('Entregar informe de testing', $tarea->nombre);
        $this->assertSame('Incluir capturas y reporte de cobertura.', $tarea->descripcion);
        $this->assertSame('2026-11-10', $tarea->fecha_inicio->toDateString());
        $this->assertSame('2026-11-12', $tarea->fecha_fin->toDateString());
        $this->assertSame(EstadoTarea::Pendiente, $tarea->estado);
    }

    /** CP-44 / CA-06.1: la descripción es opcional */
    public function test_cp44_descripcion_opcional(): void
    {
        $this->crear($this->datosValidos(['descripcion' => '']))->assertSessionHasNoErrors();

        $this->assertNull(Tarea::sole()->descripcion);
    }

    /** CP-45 / CA-06.2, CA-06.11: campos obligatorios vacíos → un mensaje claro por campo y nada se guarda */
    public function test_cp45_campos_obligatorios(): void
    {
        $this->crear(['nombre' => '', 'fecha_inicio' => '', 'fecha_fin' => '', 'estado' => ''])
            ->assertRedirect(route('tareas.create'))
            ->assertSessionHasErrors([
                'nombre' => 'El campo nombre es obligatorio.',
                'fecha_inicio' => 'El campo fecha de inicio es obligatorio.',
                'fecha_fin' => 'El campo fecha de fin es obligatorio.',
                'estado' => 'El campo estado es obligatorio.',
            ]);

        $this->assertDatabaseCount('tareas', 0);
    }

    /** CP-46 / CA-06.2: fecha de fin anterior al inicio → rama FALSA de la regla, se rechaza */
    public function test_cp46_fecha_fin_anterior_al_inicio_rechazada(): void
    {
        $this->crear($this->datosValidos(['fecha_inicio' => '2026-11-12', 'fecha_fin' => '2026-11-11']))
            ->assertRedirect(route('tareas.create'))
            ->assertSessionHasErrors(['fecha_fin' => FechaFinNoAnteriorAlInicio::MENSAJE]);

        $this->assertDatabaseCount('tareas', 0);
    }

    /** CP-47 / CA-06.2: valor límite, fin = inicio (tarea de un día) → rama VERDADERA, se acepta */
    public function test_cp47_fecha_fin_igual_al_inicio_aceptada(): void
    {
        $this->crear($this->datosValidos(['fecha_inicio' => '2026-11-12', 'fecha_fin' => '2026-11-12']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tareas', 1);
    }

    /** CP-48 / CA-06.2, CA-06.11: fechas que no existen o con otro formato → error de formato (sin error duplicado) */
    public function test_cp48_fechas_invalidas(): void
    {
        $this->crear($this->datosValidos(['fecha_inicio' => '2026-02-30', 'fecha_fin' => 'mañana']))
            ->assertSessionHasErrors([
                'fecha_inicio' => 'La fecha de inicio debe ser una fecha válida (día, mes y año).',
                'fecha_fin' => 'La fecha de fin debe ser una fecha válida (día, mes y año).',
            ]);

        // Con inicio inválido y fin válido no se agrega "fin anterior al inicio": solo el error real.
        $this->crear($this->datosValidos(['fecha_inicio' => 'ayer', 'fecha_fin' => '2026-11-12']));
        $this->assertSame(
            [],
            session('errors')->get('fecha_fin'),
            'No debe reportar la comparación cuando la fecha de inicio es inválida',
        );

        $this->assertDatabaseCount('tareas', 0);
    }

    /** CP-49 / CA-06.10: un estado fuera de la lista se rechaza; los tres permitidos se aceptan */
    public function test_cp49_solo_estados_permitidos(): void
    {
        foreach (['cancelada', 'Pendiente', 'COMPLETADA', '1'] as $estado) {
            $this->crear($this->datosValidos(['estado' => $estado]))
                ->assertSessionHasErrors(['estado' => 'El estado debe ser Pendiente, En progreso o Completada.']);
        }
        $this->assertDatabaseCount('tareas', 0);

        foreach (['pendiente', 'en_progreso', 'completada'] as $estado) {
            $this->crear($this->datosValidos(['estado' => $estado]))->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('tareas', 3);
    }

    /** CP-50 / CA-06.11: valores límite del nombre (120 se acepta, 121 se rechaza con mensaje claro) */
    public function test_cp50_longitud_maxima_del_nombre(): void
    {
        $this->crear($this->datosValidos(['nombre' => str_repeat('a', 121)]))
            ->assertSessionHasErrors(['nombre' => 'El nombre no puede tener más de 120 caracteres.']);

        $this->crear($this->datosValidos(['nombre' => str_repeat('a', 120)]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tareas', 1);
    }

    // ---------------------------------------------------------------- Consultar (CA-06.3, CA-06.4)

    /** CP-51 / CA-06.3: la tarea guardada aparece en el listado */
    public function test_cp51_tarea_aparece_en_el_listado(): void
    {
        Tarea::factory()->for($this->ana)->create(['nombre' => 'Estudiar caja blanca']);

        $this->actingAs($this->ana)->get(route('tareas.index'))
            ->assertOk()
            ->assertSee('Estudiar caja blanca')
            ->assertSee('10/11/2026')
            ->assertSee('Pendiente');
    }

    /** CP-52 / CA-06.4: el detalle muestra los datos completos */
    public function test_cp52_consultar_datos_completos(): void
    {
        $tarea = Tarea::factory()->for($this->ana)->create([
            'nombre' => 'Preparar exposición',
            'descripcion' => 'Diapositivas del Sprint 3',
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-25',
            'estado' => EstadoTarea::EnProgreso,
        ]);

        $this->actingAs($this->ana)->get(route('tareas.show', $tarea))
            ->assertOk()
            ->assertSeeInOrder(['Preparar exposición', 'Diapositivas del Sprint 3', '20/11/2026', '25/11/2026', 'En progreso']);
    }

    // ---------------------------------------------------------------- Editar (CA-06.5, CA-06.6)

    /** CP-53 / CA-06.5, CA-06.6: se modifican nombre, descripción, fechas y estado; el listado lo refleja */
    public function test_cp53_editar_todos_los_campos(): void
    {
        $tarea = Tarea::factory()->for($this->ana)->create(['nombre' => 'Nombre viejo']);

        $this->actingAs($this->ana)->get(route('tareas.edit', $tarea))
            ->assertOk()
            ->assertSee('value="Nombre viejo"', false);

        $this->put(route('tareas.update', $tarea), [
            'nombre' => 'Nombre nuevo',
            'descripcion' => 'Descripción nueva',
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-03',
            'estado' => 'completada',
        ])
            ->assertRedirect(route('tareas.show', $tarea))
            ->assertSessionHas('status', 'Los cambios se guardaron correctamente.');

        $tarea->refresh();
        $this->assertSame('Nombre nuevo', $tarea->nombre);
        $this->assertSame('Descripción nueva', $tarea->descripcion);
        $this->assertSame('2026-12-01', $tarea->fecha_inicio->toDateString());
        $this->assertSame('2026-12-03', $tarea->fecha_fin->toDateString());
        $this->assertSame(EstadoTarea::Completada, $tarea->estado);

        $this->get(route('tareas.index'))->assertSee('Nombre nuevo')->assertDontSee('Nombre viejo');
    }

    /** CP-54 / CA-06.5, CA-06.2: editar con fechas invertidas se rechaza y la tarea queda igual */
    public function test_cp54_editar_con_fechas_invertidas_rechazado(): void
    {
        $tarea = Tarea::factory()->for($this->ana)->create();

        $this->actingAs($this->ana)
            ->from(route('tareas.edit', $tarea))
            ->put(route('tareas.update', $tarea), $this->datosValidos(['fecha_inicio' => '2026-11-30', 'fecha_fin' => '2026-11-01']))
            ->assertRedirect(route('tareas.edit', $tarea))
            ->assertSessionHasErrors(['fecha_fin' => FechaFinNoAnteriorAlInicio::MENSAJE]);

        $this->assertSame('2026-11-10', $tarea->fresh()->fecha_inicio->toDateString());
    }

    // ---------------------------------------------------------------- Eliminar (CA-06.7, CA-06.8)

    /** CP-55 / CA-06.7: antes de eliminar se pide confirmación; abrir la confirmación no borra nada */
    public function test_cp55_eliminar_pide_confirmacion(): void
    {
        $tarea = Tarea::factory()->for($this->ana)->create(['nombre' => 'Tarea a borrar']);

        $this->actingAs($this->ana)->get(route('tareas.eliminar', $tarea))
            ->assertOk()
            ->assertSee('¿Eliminar esta tarea?')
            ->assertSee('Tarea a borrar')
            ->assertSee('action="'.route('tareas.destroy', $tarea).'"', false)
            ->assertSee('name="_method" value="DELETE"', false);

        $this->assertModelExists($tarea);
    }

    /** CP-56 / CA-06.8: al confirmar, la tarea se elimina y deja de aparecer en el listado */
    public function test_cp56_eliminar_tarea(): void
    {
        $tarea = Tarea::factory()->for($this->ana)->create(['nombre' => 'Tarea a borrar']);

        $this->actingAs($this->ana)->delete(route('tareas.destroy', $tarea))
            ->assertRedirect(route('tareas.index'))
            ->assertSessionHas('status', 'La tarea se eliminó correctamente.');

        $this->assertModelMissing($tarea);
        $this->get(route('tareas.index'))->assertDontSee('Tarea a borrar');
    }

    // ---------------------------------------------------------------- Seguridad (CA-06.9, CA-06.12)

    /** CP-57 / CA-06.9: un visitante no autenticado no puede gestionar tareas (todo redirige al login) */
    public function test_cp57_visitante_no_gestiona_tareas(): void
    {
        $tarea = Tarea::factory()->create();

        $this->get(route('tareas.index'))->assertRedirect(route('login'));
        $this->get(route('tareas.create'))->assertRedirect(route('login'));
        $this->get(route('tareas.show', $tarea))->assertRedirect(route('login'));
        $this->get(route('tareas.edit', $tarea))->assertRedirect(route('login'));
        $this->get(route('tareas.eliminar', $tarea))->assertRedirect(route('login'));
        $this->get(route('calendario'))->assertRedirect(route('login'));
        $this->post(route('tareas.store'), $this->datosValidos())->assertRedirect(route('login'));
        $this->put(route('tareas.update', $tarea), $this->datosValidos())->assertRedirect(route('login'));
        $this->delete(route('tareas.destroy', $tarea))->assertRedirect(route('login'));

        $this->assertDatabaseCount('tareas', 1);
        $this->assertNotSame('Entregar informe de testing', $tarea->fresh()->nombre);
    }

    /** CP-58 / CA-06.12: operar sobre una tarea inexistente responde 404 (también con ids no numéricos) */
    public function test_cp58_tarea_inexistente_responde_404(): void
    {
        $this->actingAs($this->ana);

        $this->get('/tareas/999999')->assertNotFound();
        $this->get('/tareas/999999/editar')->assertNotFound();
        $this->get('/tareas/999999/eliminar')->assertNotFound();
        $this->put('/tareas/999999', $this->datosValidos())->assertNotFound();
        $this->delete('/tareas/999999')->assertNotFound();

        // Sin el patrón numérico, PostgreSQL respondería 500 a estos ids.
        $this->get('/tareas/abc')->assertNotFound();
        $this->get('/tareas/99999999999999999999')->assertNotFound();
    }

    /** CP-59 / seguridad: un user_id enviado en el formulario se ignora (no se crean tareas a nombre de otro) */
    public function test_cp59_no_se_puede_asignar_la_tarea_a_otro_usuario(): void
    {
        $beto = User::factory()->create();

        $this->crear($this->datosValidos(['user_id' => $beto->id]))->assertSessionHasNoErrors();

        $this->assertSame($this->ana->id, Tarea::sole()->user_id);
    }

    /** CP-60 / seguridad: el HTML escrito en el nombre se muestra como texto (no se ejecuta) */
    public function test_cp60_nombre_con_html_se_escapa(): void
    {
        Tarea::factory()->for($this->ana)->create(['nombre' => '<script>alert(1)</script>']);

        $this->actingAs($this->ana)->get(route('tareas.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
