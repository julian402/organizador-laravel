# 5. Pruebas de caja blanca y cobertura de código (Sprint 3)

Actividad basada en la *Guía práctica: primera prueba automatizada de caja blanca* (Parte A, Laravel) y en la *Guía paso a paso Laravel + Xdebug*.

- **Caja negra** (Sprints 1 y 2): ¿qué hace el sistema? → "creo una tarea y la veo en el calendario".
- **Caja blanca** (Sprint 3): ¿cómo decide el código? → "pruebo la rama que rechaza una fecha final anterior al inicio".

## Entorno (para reproducir)

| Elemento | Versión / valor |
|---|---|
| Fecha de ejecución | 28/11/2026 |
| PHP | 8.2.12 (XAMPP, Windows 11) |
| Laravel | 12.70.0 |
| PHPUnit | 11.5.57 |
| Xdebug | 3.4.7 con `xdebug.mode=coverage` (`php --ri xdebug` → *Coverage ✔ enabled*) |
| BD de pruebas | PostgreSQL, base aislada `organizador_test` (`src/phpunit.xml`). La guía sugiere SQLite en memoria; aquí se usa PostgreSQL porque la app usa un índice `LOWER(email)` y restricciones `CHECK` propias de PostgreSQL. `RefreshDatabase` solo toca `organizador_test`, nunca la base `organizador` |
| Alcance medido | Carpeta `src/app` (etiqueta `<source>` de `phpunit.xml`) |

Comandos (desde `src/`, en Git Bash):

```bash
php --ri xdebug                                    # A1: Coverage enabled
php artisan route:list --path=tareas               # A2: rutas a cubrir
php artisan test tests/Feature/Tareas/TareaAutorizacionTest.php   # A5: solo la prueba de autorización
php artisan test --coverage                        # resumen de líneas en consola
php artisan test --coverage-html coverage          # A6: reporte HTML → src/coverage/index.html
php vendor/bin/phpunit --path-coverage --coverage-text   # ramas y caminos (más lento)
start coverage/index.html                          # abrir el reporte en Windows
```

> `coverage/` es un artefacto generado: está en `.gitignore` y no se sube al repositorio.

## Dónde están las decisiones que se prueban

| Decisión en el código | Rama verdadera | Rama falsa | Casos |
|---|---|---|---|
| `FechaFinNoAnteriorAlInicio::validate()` → `if ($fin->lessThan($inicio))` | Fechas invertidas → error | Fin ≥ inicio → se guarda | Falsa/verdadera: CP-46, CP-47, UT-11, UT-12 |
| `FechaFinNoAnteriorAlInicio::validate()` → `if ($inicio === null \|\| $fin === null)` | Fecha ausente o inválida → no se repite el error | Ambas válidas → se comparan | CP-48, UT-13 |
| `FechaFinNoAnteriorAlInicio::aFecha()` → `if (! is_string($valor))` y `if ($fecha === false \|\| … !== $valor)` | No es texto / fecha inexistente (`2026-02-30`) → null | Fecha real → objeto fecha | UT-13 |
| `TareaPolicy::esDueno()` → `$user->id === $tarea->user_id` | Dueño → 200 | Otro usuario → 403 | CP-62 / CP-61, UT-19 |
| `CalendarioMensual::interpretarMes()` → formato y rango de año | `?mes=` válido → ese mes | Inválido → mes actual | CP-68, CP-69, UT-14 |
| `CalendarioMensual::semanas()` → `delMes`, `esHoy`, `ocurreEl()` | Día del mes / hoy / día dentro del rango | Día vecino / otro día / fuera del rango | CP-64, CP-65, CP-70, UT-15, UT-16, UT-18 |
| `Route::pattern('tarea', '[0-9]{1,18}')` | Número → busca la tarea (404 si no existe) | Texto → 404 sin consultar la BD | CP-58 |
| `SecurityHeaders` → `if ($request->isSecure())` | HTTPS → HSTS | HTTP → sin HSTS | CP-S8 |
| `ResetPasswordController::store()` → `if (session.driver === 'database')` | Sesiones en BD → se borran las de la cuenta | Otro driver → no aplica | CP-S9 |
| `ResetPasswordController::create()` → `$email !== '' ? … : null` | Con correo → busca el usuario | Sin correo → enlace no válido | CP-S10 |

## Actividad (Parte C de la guía) y mediciones

### 1. Resultado inicial (antes del Sprint 3)

`php artisan test --coverage` → **73 pruebas aprobadas, cobertura de líneas 99,0 %**.

Líneas sin cubrir:

| Archivo | Línea | Por qué |
|---|---|---|
| `Http/Middleware/SecurityHeaders.php` | 38 (HSTS) | Las pruebas siempre usan `http://`; la rama `isSecure()` verdadera nunca se ejecutó |
| `Http/Controllers/Auth/ResetPasswordController.php` | 61 | Las pruebas usan sesiones en memoria (`SESSION_DRIVER=array`); el borrado de sesiones en BD nunca se ejecutó |

### 2. Ejecutar el caso de autorización (equivalente al CP-01 de la guía)

En este proyecto el escenario "usuario autenticado sin privilegios intenta acceder a un recurso restringido → 403" es **CP-61**: Beto intenta abrir, editar o eliminar una tarea de Ana.

```bash
php artisan test tests/Feature/Tareas/TareaAutorizacionTest.php
#  ✓ cp61 usuario no puede gestionar tareas ajenas
#  ✓ cp62 el dueno si accede a su tarea
#  ✓ cp63 listado y calendario solo muestran tareas propias
#  Tests: 3 passed
```

### 3. Condición que cubre

`app/Policies/TareaPolicy.php`, método `esDueno()`:

```php
return $user->id === $tarea->user_id;   // CP-61 recorre el resultado false → Gate::authorize() responde 403
```

### 4. Segunda medición (CRUD + calendario + sus pruebas)

**111 pruebas aprobadas, cobertura de líneas 98,3 %** (bajó).

### 5. Por qué cambió el porcentaje

- Se agregó código nuevo (modelo, controladores, regla, política, calendario): el total de líneas creció, así que el porcentaje se calcula sobre otra base. No se deben comparar porcentajes como si el alcance fuera el mismo.
- El reporte mostró un hueco real: **`TareaController::create()` (líneas 44–47) nunca se ejecutaba**. CP-57 pedía `/tareas/crear` sin sesión (el middleware redirige antes de llegar al controlador) y las pruebas de creación enviaban el `POST` directamente. Ninguna abría el formulario con sesión iniciada.
- Siguieron sin cubrir las dos líneas de la medición inicial.

Pruebas agregadas por este análisis: **CP-71** (formulario de creación), **CP-S8** (HSTS por HTTPS) y **CP-S9** (restablecer con sesiones en BD).

### 6. Segundo caso: rama autorizada

**CP-62**: Ana abre su propia tarea → 200, y se comprueba que los datos mostrados son los de esa tarea (nombre, fecha y el objeto que recibe la vista).

### 7. Tercera medición (líneas)

`php artisan test --coverage-html coverage` → **114 pruebas aprobadas, líneas 100 % (363/363), métodos 89/89, clases 24/24**.

### 8. Cuarta medición: ramas y caminos

Una cobertura de líneas del 100 % **no** significa que se probaron todos los caminos de cada condición. Con `--path-coverage` (Xdebug mide ramas y caminos):

| Medición | Pruebas | Líneas | Ramas | Caminos |
|---|---|---|---|---|
| Con 100 % de líneas | 114 | 100 % (363/363) | 98,15 % (159/162) | 82,84 % (111/134) |
| + CP-S10 | 115 | 100 % (363/363) | 98,77 % (160/162) | 83,58 % (112/134) |
| + mejoras de UX (CA-06.14 a CA-06.17) | **130** | **100 % (417/417)** | **98,95 % (188/190)** | **82,89 % (126/152)** |

La rama nueva que se encontró: `ResetPasswordController::create()` tiene `$email !== '' ? Password::getUser(...) : null` en **una sola línea**. Esa línea ya estaba "cubierta", pero el lado `null` (enlace sin `?email=`) nunca se había probado. Se agregó **CP-S10**.

## Resumen de la evolución

| Momento | Pruebas | Líneas | Hallazgo |
|---|---|---|---|
| Inicio del Sprint 3 | 73 | 99,0 % | 2 líneas sin cubrir (HSTS y sesiones en BD) |
| CRUD + calendario + pruebas | 111 | 98,3 % | `TareaController::create()` nunca se ejecutaba |
| + CP-71, CP-S8, CP-S9 | 114 | 100 % | Ramas: 3 sin cubrir |
| + CP-S10 | 115 | 100 % | Ramas: 98,77 %; lo que falta no se puede alcanzar (ver abajo) |
| + completar con un clic, filtros, vencidas y panel (CP-72 a CP-84, UT-21, UT-22) | **130** | **100 %** | Ramas: 98,95 %. Las ramas nuevas (dueño / no dueño al completar, filtro válido / inválido, búsqueda vacía / con texto, vencida / no vencida, panel con / sin tareas) quedan cubiertas |

Clases nuevas del Sprint 3 al final: `TareaController`, `CalendarioController`, `TareaRequest`, `FechaFinNoAnteriorAlInicio`, `TareaPolicy`, `CalendarioMensual` y `Tarea` con **100 % de líneas y de ramas**.

## Reflexión: qué sigue sin cubrir y por qué

1. **`EstadoTarea::etiqueta()` (2 ramas).** PHP compila `match` con un camino interno "ningún caso coincide" (lanzaría `UnhandledMatchError`). Como el enum solo tiene tres casos y los tres están en el `match`, ese camino **no se puede alcanzar**. Por eso no se agrega una prueba artificial ni se cambia el código solo para subir el porcentaje (la guía pide no modificar reglas funcionales para hacer pasar pruebas).
2. **Caminos (83,58 %).** Un camino es una combinación completa de decisiones dentro de un método. Con bucles y varias condiciones las combinaciones crecen rápido (p. ej. `CalendarioMensual::semanas()` o `LoginRequest`), y muchas no son posibles en la práctica. No se busca el 100 % de caminos: se priorizan las ramas con reglas de negocio y de seguridad.
3. **Vistas Blade.** El reporte solo mide `src/app`. Las vistas se revisan con aserciones sobre el HTML (`assertSee`, `data-fecha` del calendario), no con el porcentaje.
4. **Cobertura alta no garantiza ausencia de defectos.** Por eso además se hizo la **verificación por mutación** (ver `04-pruebas-y-trazabilidad.md`): se metieron 8 errores a propósito (comparar `<=` en vez de `<`, quitar la política, calcular "hoy" en UTC, etc.) y en cada caso al menos una prueba falló.

## Lo que el reporte sí y no nos dice

| Sí nos dice | No nos garantiza |
|---|---|
| Qué líneas, ramas y métodos se ejecutaron | Que los resultados sean correctos (eso lo dicen las aserciones) |
| Dónde hay código que ninguna prueba ejercita (así se encontraron `create()` y el enlace sin correo) | Que se hayan cubierto todos los riesgos (p. ej. el uso real en el navegador) |
| Qué módulos necesitan nuevos escenarios | Que una prueba sin aserciones sea útil |

## Evidencias

Capturas tomadas el 28/11/2026 en la app local (http://127.0.0.1:8123) con los usuarios de prueba `laura@organizador.test` y `beto@organizador.test`, en [`evidencias/sprint3/`](evidencias/sprint3/). También están en la hoja **Ex form Testing Sprint 3** del Excel del curso.

| Criterio | Capturas |
|---|---|
| CA-06.1 Crear | `ca01_formulario_lleno.png`, `ca01_tarea_creada.png` |
| CA-06.2 Validaciones | `ca02_obligatorios.png`, `ca02_fechas_invertidas.png` |
| CA-06.3 Listado y calendario | `ca03_listado.png`, `ca03_calendario.png` |
| CA-06.4 Detalle | `ca04_detalle.png` |
| CA-06.5 Editar | `ca05_editar.png`, `ca05_cambios_guardados.png` |
| CA-06.6 Cambios reflejados | `ca06_listado_actualizado.png`, `ca06_calendario_actualizado.png` |
| CA-06.7 Confirmación | `ca07_confirmacion.png` |
| CA-06.8 Eliminada | `ca08_eliminada_listado.png`, `ca08_eliminada_calendario.png` |
| CA-06.9 Visitante | `ca09_visitante_redirigido_login.png` |
| CA-06.10 Estado inválido | `ca10_estado_invalido.png` |
| CA-06.11 Mensajes | `ca11_nombre_largo.png` |
| CA-06.12 Inexistente (404) | `ca12_inexistente_404.png`, `ca12_id_texto_404.png` |
| CA-06.13 Tarea ajena (403) | `ca13_tarea_ajena_403.png`, `ca13_listado_beto.png` |
| CA-06.14 Completar con un clic | `ca14_antes.png`, `ca14_completada.png`, `ca14_reabierta.png` |
| CA-06.15 Filtros y búsqueda | `ca15_filtro_completadas.png`, `ca15_busqueda.png`, `ca15_sin_resultados.png` |
| CA-06.16 Vencidas | `ca16_vencida_listado.png`, `ca16_vencida_detalle.png` |
| CA-06.17 Panel | `ca17_panel.png`, `ca17_panel_movil.png` |
| Pruebas y cobertura | `cov01_resultado_pruebas.png`, `cov02_reporte_html.png`, `cov03_tarea_policy.png`, `cov04_regla_fechas.png`, `cov05_modelo_tarea.png`, `cov06_controlador_tareas.png` |

Las capturas se volvieron a tomar tras el rediseño de UX/UI (130 pruebas, ramas 98,95 %).
