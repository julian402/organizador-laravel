<?php

namespace Tests\Unit;

use App\Rules\FechaFinNoAnteriorAlInicio;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Pruebas unitarias UT-11 a UT-13 — regla FechaFinNoAnteriorAlInicio (HU-06, CA-06.2).
 *
 * Caja blanca: hay un caso por cada camino del método validate():
 *   UT-11 → camino 2, rama falsa  (fin < inicio): falla.
 *   UT-12 → camino 3, rama verdadera (fin >= inicio): pasa.
 *   UT-13 → camino 1, alguna fecha falta o es inválida: la regla no agrega error.
 */
class FechaFinNoAnteriorAlInicioTest extends TestCase
{
    private function validar(mixed $inicio, mixed $fin): ValidatorContract
    {
        return Validator::make(
            ['fecha_fin' => $fin],
            ['fecha_fin' => [new FechaFinNoAnteriorAlInicio($inicio)]],
        );
    }

    /** UT-11: fin anterior al inicio (un día antes, un año antes) → falla con el mensaje esperado */
    public function test_ut11_rechaza_fin_anterior_al_inicio(): void
    {
        foreach ([['2026-11-12', '2026-11-11'], ['2026-01-01', '2025-12-31'], ['2026-11-12', '2025-11-12']] as [$inicio, $fin]) {
            $validador = $this->validar($inicio, $fin);

            $this->assertTrue($validador->fails(), "Debería rechazar inicio {$inicio} / fin {$fin}");
            $this->assertSame(FechaFinNoAnteriorAlInicio::MENSAJE, $validador->errors()->first('fecha_fin'));
        }
    }

    /** UT-12: fin igual al inicio (valor límite) o posterior → pasa */
    public function test_ut12_acepta_fin_igual_o_posterior(): void
    {
        foreach ([['2026-11-12', '2026-11-12'], ['2026-11-12', '2026-11-13'], ['2026-12-31', '2027-01-01']] as [$inicio, $fin]) {
            $this->assertTrue($this->validar($inicio, $fin)->passes(), "Debería aceptar inicio {$inicio} / fin {$fin}");
        }
    }

    /** UT-13: fechas ausentes o inválidas → la regla no agrega error (lo reportan required/date_format) */
    public function test_ut13_ignora_fechas_ausentes_o_invalidas(): void
    {
        $casos = [
            'inicio nulo' => [null, '2026-11-12'],
            'inicio vacío' => ['', '2026-11-12'],
            'inicio texto' => ['ayer', '2026-11-12'],
            'inicio inexistente' => ['2026-02-30', '2026-01-01'],
            'inicio sin ceros' => ['2026-1-5', '2026-01-01'],
            'inicio arreglo' => [['2026-11-12'], '2026-01-01'],
            'fin texto' => ['2026-11-12', 'mañana'],
            'fin inexistente' => ['2026-11-12', '2026-11-31'],
        ];

        foreach ($casos as $descripcion => [$inicio, $fin]) {
            $this->assertTrue($this->validar($inicio, $fin)->passes(), "No debería agregar error: {$descripcion}");
        }
    }
}
