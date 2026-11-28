<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTarea;
use App\Http\Requests\TareaRequest;
use App\Models\Tarea;
use App\Support\Hoy;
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

    /** Largo máximo del texto de búsqueda (igual que el nombre de una tarea). */
    public const MAX_BUSQUEDA = 120;

    /**
     * CA-06.3: listado de las tareas del usuario, de la más próxima a la más lejana.
     * CA-06.15: se puede filtrar por estado (?estado=pendiente) y buscar por nombre (?q=informe).
     */
    public function index(Request $request): View
    {
        // Un estado desconocido (?estado=cancelada) o un arreglo se ignoran: se muestran todas.
        $estado = is_string($request->query('estado')) ? EstadoTarea::tryFrom($request->query('estado')) : null;
        $busqueda = $this->textoDeBusqueda($request->query('q'));

        $tareas = $request->user()->tareas()
            ->when($estado, fn ($q) => $q->where('estado', $estado->value))
            ->when($busqueda !== '', fn ($q) => $q->buscar($busqueda))
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->paginate(self::POR_PAGINA)
            ->withQueryString(); // la paginación conserva el filtro y la búsqueda

        return view('tareas.index', [
            'tareas' => $tareas,
            'estadoActual' => $estado,
            'busqueda' => $busqueda,
            'conteo' => $this->conteoPorEstado($request),
            'hoy' => Hoy::fecha(),
        ]);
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

        return view('tareas.show', ['tarea' => $tarea, 'hoy' => Hoy::fecha()]);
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
     * CA-06.14: marca o desmarca la tarea como completada con un clic, sin abrir el formulario.
     * Solo por PATCH con token CSRF (un enlace externo no puede cambiar el estado) y solo el dueño.
     * Vuelve a la página desde donde se hizo clic (listado filtrado, detalle o panel).
     */
    public function alternarCompletada(Tarea $tarea): RedirectResponse
    {
        Gate::authorize('update', $tarea);

        $tarea->alternarCompletada();

        $mensaje = $tarea->estaCompletada()
            ? "¡Bien! Marcaste «{$tarea->nombre}» como completada."
            : "«{$tarea->nombre}» volvió a Pendiente.";

        return back(fallback: route('tareas.index'))->with('status', $mensaje);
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

    /**
     * Limpia el texto de búsqueda: solo texto, sin espacios en los extremos y con un largo máximo.
     */
    private function textoDeBusqueda(mixed $valor): string
    {
        return is_string($valor) ? mb_substr(trim($valor), 0, self::MAX_BUSQUEDA) : '';
    }

    /**
     * Cantidad de tareas del usuario por estado, para las pestañas del filtro:
     * ['todas' => 7, 'pendiente' => 3, 'en_progreso' => 1, 'completada' => 3].
     *
     * @return array<string, int>
     */
    private function conteoPorEstado(Request $request): array
    {
        $porEstado = $request->user()->tareas()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $conteo = ['todas' => (int) $porEstado->sum()];
        foreach (EstadoTarea::cases() as $estado) {
            $conteo[$estado->value] = (int) ($porEstado[$estado->value] ?? 0);
        }

        return $conteo;
    }
}
