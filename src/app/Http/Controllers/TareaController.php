<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTarea;
use App\Http\Requests\TareaRequest;
use App\Models\Tarea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * HU-06: CRUD de tareas (crear, consultar, editar y eliminar).
 *
 * Seguridad en tres capas:
 *   1. Middleware `auth` en las rutas: un visitante no autenticado va al login (CA-06.9).
 *   2. TareaPolicy: un usuario no puede ver ni tocar tareas de otro → 403 (CA-06.13).
 *   3. Route model binding + patrón numérico: una tarea inexistente → 404 (CA-06.12).
 */
class TareaController extends Controller
{
    /** Tareas por página en el listado. */
    public const POR_PAGINA = 10;

    /**
     * CA-06.3: listado de las tareas del usuario, de la más próxima a la más lejana.
     */
    public function index(Request $request): View
    {
        $tareas = $request->user()->tareas()
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->paginate(self::POR_PAGINA);

        return view('tareas.index', ['tareas' => $tareas]);
    }

    /**
     * CA-06.1: formulario de creación. Por defecto el estado es Pendiente.
     */
    public function create(): View
    {
        return view('tareas.create', [
            'tarea' => new Tarea(['estado' => EstadoTarea::Pendiente]),
            'estados' => EstadoTarea::opciones(),
        ]);
    }

    /**
     * CA-06.1: guarda la tarea a nombre del usuario de la sesión (nunca de un id enviado
     * en el formulario). Los datos ya llegan validados por TareaRequest (CA-06.2, CA-06.10).
     */
    public function store(TareaRequest $request): RedirectResponse
    {
        $tarea = $request->user()->tareas()->create($request->validated());

        return redirect()
            ->route('tareas.show', $tarea)
            ->with('status', 'La tarea se creó correctamente.');
    }

    /**
     * CA-06.4: detalle completo de una tarea.
     */
    public function show(Tarea $tarea): View
    {
        Gate::authorize('view', $tarea);

        return view('tareas.show', ['tarea' => $tarea]);
    }

    /**
     * CA-06.5: formulario de edición con los datos actuales.
     */
    public function edit(Tarea $tarea): View
    {
        Gate::authorize('update', $tarea);

        return view('tareas.edit', [
            'tarea' => $tarea,
            'estados' => EstadoTarea::opciones(),
        ]);
    }

    /**
     * CA-06.5 y CA-06.6: guarda los cambios; se ven al instante en el listado y el calendario
     * porque ambos leen de la misma tabla.
     */
    public function update(TareaRequest $request, Tarea $tarea): RedirectResponse
    {
        Gate::authorize('update', $tarea);

        $tarea->update($request->validated());

        return redirect()
            ->route('tareas.show', $tarea)
            ->with('status', 'Los cambios se guardaron correctamente.');
    }

    /**
     * CA-06.7: pantalla de confirmación antes de eliminar.
     * Es una página (y no un confirm() de JavaScript) porque la política CSP de la app no permite
     * scripts en línea, y así la confirmación funciona igual sin JavaScript.
     */
    public function confirmarEliminacion(Tarea $tarea): View
    {
        Gate::authorize('delete', $tarea);

        return view('tareas.eliminar', ['tarea' => $tarea]);
    }

    /**
     * CA-06.7 y CA-06.8: elimina la tarea (solo por DELETE con token CSRF) y vuelve al listado.
     */
    public function destroy(Tarea $tarea): RedirectResponse
    {
        Gate::authorize('delete', $tarea);

        $tarea->delete();

        return redirect()
            ->route('tareas.index')
            ->with('status', 'La tarea se eliminó correctamente.');
    }
}
