<?php

namespace App\Models;

use App\Enums\EstadoTarea;
use Carbon\CarbonInterface;
use Database\Factories\TareaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * HU-06: tarea del organizador.
 *
 * @property int $id
 * @property int $user_id
 * @property string $nombre
 * @property string|null $descripcion
 * @property Carbon $fecha_inicio
 * @property Carbon $fecha_fin
 * @property EstadoTarea $estado
 */
class Tarea extends Model
{
    /** @use HasFactory<TareaFactory> */
    use HasFactory;

    protected $table = 'tareas';

    /**
     * Campos que llegan del formulario. `user_id` NO está aquí a propósito: el dueño se asigna
     * siempre desde la sesión ($user->tareas()->create()), así nadie puede crear o mover
     * una tarea a nombre de otro usuario enviando un campo oculto (asignación masiva).
     *
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'descripcion',
        'fecha_inicio',
        'fecha_fin',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            // Entero garantizado para la comparación estricta de TareaPolicy::esDueno().
            'user_id' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'estado' => EstadoTarea::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * CA-06.3: tareas cuyo rango [fecha_inicio, fecha_fin] se cruza con el rango [desde, hasta].
     *
     * Dos rangos se cruzan cuando cada uno empieza antes de que el otro termine. Así entra una
     * tarea que empieza el mes anterior y termina en este, o una que abarca todo el mes.
     */
    public function scopeQueCruzaElRango(Builder $query, CarbonInterface $desde, CarbonInterface $hasta): Builder
    {
        // Se compara con texto 'Y-m-d' (no whereDate) para que PostgreSQL pueda usar el índice.
        return $query
            ->where('fecha_inicio', '<=', $hasta->toDateString())
            ->where('fecha_fin', '>=', $desde->toDateString());
    }

    /**
     * CA-06.3: indica si la tarea debe aparecer en la casilla de un día del calendario
     * (el día está dentro de su rango, incluidos los extremos).
     */
    public function ocurreEl(CarbonInterface $dia): bool
    {
        $fecha = $dia->toDateString();

        return $this->fecha_inicio->toDateString() <= $fecha
            && $fecha <= $this->fecha_fin->toDateString();
    }
}
