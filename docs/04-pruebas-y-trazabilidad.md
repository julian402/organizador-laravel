# 4. Casos de prueba y matriz de trazabilidad (Sprints 1 a 3)

Plan base: **TP-S01** — pruebas funcionales de caja negra (positivas, negativas, valores límite, partición de equivalencia y seguridad).

## Entorno de pruebas

| Requisito TP-S01 | Cómo se cumple |
|---|---|
| App funcionando local | `php artisan serve` → http://127.0.0.1:8000 |
| BD independiente para testing | PostgreSQL, base `organizador_test` (ver `src/phpunit.xml`) |
| Usuario registrado + correo no registrado | `ana@test.local` / `Abcd1234` y `nadie@test.local` |
| Correo de pruebas | Manual: `MAIL_MAILER=log` → el correo de HU-03 queda en `src/storage/logs/laravel.log`. Automático: `Notification::fake()` (no se envía nada real) |
| Control del tiempo | Las pruebas de vencimiento (30 min) y bloqueo (15 min) usan `$this->travel()` para adelantar el reloj sin esperar |
| Repositorio Git | carpeta `Organizador/` |

## Casos de prueba

Ejecución manual: seguir los pasos en el navegador y tomar captura como evidencia.
Ejecución automática: `C:\xampp\php\php.exe artisan test` desde `src/` (130 pruebas: 105 funcionales + 25 unitarias). Solo una historia: `artisan test --filter RecuperarContrasenaTest` (o `LogoutTest`, `LimiteIntentosTest`). Solo unitarias: `artisan test --testsuite Unit`.

### HU-01 — Registro (`/registro`)

| ID | CA | Tipo | Datos de entrada | Pasos | Resultado esperado | Prueba automática | Resultado real | Estado |
|---|---|---|---|---|---|---|---|---|
| CP-01 | CA-01.1, CA-01.6 | Positivo | Ana Pérez / ana@test.local / Abcd1234 / Abcd1234 | 1. Abrir /registro 2. Llenar campos 3. Registrarme | Usuario creado, redirige a login con mensaje de confirmación | `test_cp01_registro_con_datos_validos` | | |
| CP-02 | CA-01.2 | Negativo | Todos vacíos | 1. Abrir /registro 2. Registrarme sin llenar | Mensajes de obligatoriedad en los 4 campos; no se crea usuario | `test_cp02_campos_vacios` | | |
| CP-03 | CA-01.3 | Negativo | correo `ana@correo` | Registrar con ese correo | "El correo electrónico no tiene un formato válido." | `test_cp03_correo_con_formato_invalido` | | |
| CP-04 | CA-01.3 | Negativo | `ANA@test.local` (ya existe ana@test.local) | Registrar con ese correo | "Ya existe una cuenta registrada con este correo electrónico." | `test_cp04_correo_duplicado_sin_distinguir_mayusculas` | | |
| CP-05 | CA-01.4 | Límite | `Abc1234` (7) | Registrar con esa contraseña | "La contraseña debe tener al menos 8 caracteres." | `test_cp05_contrasena_de_7_caracteres_rechazada` | | |
| CP-06 | CA-01.4 | Límite | `Abcd1234` (8) | Registrar con esa contraseña | Contraseña aceptada | `test_cp06_contrasena_de_8_caracteres_aceptada` | | |
| CP-07 | CA-01.5 | Negativo | `Abcd1234` / `Abcd1235` | Registrar | "La contraseña y su confirmación no coinciden." | `test_cp07_confirmacion_diferente` | | |
| CP-08 | CA-01.7 | Seguridad | Usuario de CP-01 | En psql: `SELECT password FROM users WHERE email='ana@test.local';` | Valor tipo `$2y$12$...`, distinto al texto plano | `test_cp08_contrasena_almacenada_con_hash` | | |

### HU-02 — Inicio de sesión (`/login`)

Precondición: existe `ana@test.local` / `Abcd1234`.

| ID | CA | Tipo | Datos de entrada | Pasos | Resultado esperado | Prueba automática | Resultado real | Estado |
|---|---|---|---|---|---|---|---|---|
| CP-09 | CA-02.1, CA-02.2 | Positivo | ana@test.local / Abcd1234 | 1. Abrir /login 2. Ingresar datos 3. Entrar | Acceso al área privada (/dashboard) | `test_cp09_credenciales_correctas` | | |
| CP-10 | CA-02.3 | Negativo | ana@test.local / Abcd1235 | Igual a CP-09 | "Las credenciales ingresadas no son válidas." Sin acceso | `test_cp10_contrasena_incorrecta` | | |
| CP-11 | CA-02.3 | Negativo | nadie@test.local / Abcd1234 | Igual a CP-09 | Mismo mensaje genérico que CP-10 | `test_cp11_correo_no_registrado` | | |
| CP-12 | CA-02.4 | Negativo | Ambos vacíos | Entrar sin llenar | Mensajes de obligatoriedad; sin autenticación | `test_cp12_campos_vacios` | | |
| CP-13 | CA-02.6 | Seguridad | — | En ventana privada abrir /dashboard | Redirección a /login | `test_cp13_url_privada_sin_sesion` | | |
| CP-14 | CA-02.5 | Positivo | Sesión iniciada | Iniciar sesión y navegar a /dashboard | Se muestra "Hola, <nombre>" | `test_cp14_navegar_al_area_privada_con_sesion` | | |

### HU-03 — Recuperación de contraseña (`/recuperar`) — `tests/Feature/Auth/RecuperarContrasenaTest.php`

Precondición: existe `ana@test.local` / `Abcd1234`. En manual, el enlace se copia de `src/storage/logs/laravel.log`.

| ID | CA | Tipo | Datos de entrada | Pasos | Resultado esperado | Prueba automática | Resultado real | Estado |
|---|---|---|---|---|---|---|---|---|
| CP-15 | CA-03.1 | Positivo | — | 1. Abrir /login 2. Clic en "¿Olvidaste tu contraseña?" | Formulario con campo correo | `test_cp15_formulario_de_recuperacion_se_muestra` | | |
| CP-16 | CA-03.2, CA-03.3 | Positivo | `ANA@test.local` | Enviar el formulario | "Si el correo está registrado, recibirás un enlace…"; se envía el correo | `test_cp16_correo_registrado_recibe_enlace_y_mensaje_generico` | | |
| CP-17 | CA-03.2 | Negativo | `nadie@test.local` | Enviar el formulario | **Mismo** mensaje que CP-16; no se envía correo | `test_cp17_correo_no_registrado_recibe_el_mismo_mensaje` | | |
| CP-18 | CA-03.3 | Seguridad | Correo de CP-16 | En psql: `SELECT token FROM password_reset_tokens;` y comparar con el del enlace | En BD hay un hash `$2y$…`, distinto al token de 64 caracteres del enlace; el enlace usa APP_URL | `test_cp18_token_seguro_y_enlace_correcto`, `test_enlace_no_usa_el_host_de_la_peticion` | | |
| CP-19 | CA-03.3 | Positivo | Nueva clave `Nueva1234` ×2 | Abrir el enlace, escribir la nueva clave y guardar | Redirige a /login con "Tu contraseña fue actualizada…" | `test_cp19_restablecer_con_enlace_valido` | | |
| CP-20 | CA-03.4 | Límite | Enlace con 29 min | Usar el enlace a los 29 min | Contraseña cambiada | `test_cp20_enlace_valido_a_los_29_minutos` | | |
| CP-21 | CA-03.4 | Límite | Enlace con 31 min | Usar el enlace a los 31 min | "El enlace de recuperación no es válido o ya expiró…"; la clave no cambia | `test_cp21_enlace_expirado_a_los_31_minutos` | | |
| CP-22 | CA-03.5 | Negativo / límite | `Abc1234` (7), `abcd1234`, `ABCD1234`, `Abcdefgh`, confirmación distinta | Intentar guardar cada una | Mismos mensajes de HU-01; la clave no cambia | `test_cp22_nueva_contrasena_debe_cumplir_reglas_de_hu01` | | |
| CP-23 | CA-03.6 | Negativo | Enlace ya usado en CP-19 | Abrir de nuevo el mismo enlace | "El enlace… no es válido o ya expiró" | `test_cp23_enlace_ya_usado_se_rechaza` | | |
| CP-24 | CA-03.7 | Seguridad | `Abcd1234` (anterior) y `Nueva1234` | Iniciar sesión con cada una | La anterior es rechazada; la nueva entra | `test_cp24_contrasena_anterior_ya_no_permite_entrar` | | |
| CP-25 | CA-03.3 | Seguridad | Token alterado en la URL | Cambiar caracteres del token y guardar | "El enlace… no es válido o ya expiró" | `test_cp25_token_manipulado_se_rechaza` | | |
| CP-40 | CA-03.8 | Negativo | Enlace válido; nueva contraseña `Abcd1234` (igual a la actual) | 1. Abrir el enlace 2. Escribir la contraseña actual 3. Guardar 4. Escribir `Nueva1234` y guardar | Paso 3: "La nueva contraseña debe ser diferente a tu contraseña actual." y la clave no cambia. Paso 4: se guarda (el enlace no se gastó) | `test_cp40_nueva_contrasena_igual_a_la_actual_se_rechaza` | | |
| CP-41 | CA-03.8 | Límite | Nueva contraseña `aBCD1234` (solo cambian mayúsculas/minúsculas) | Guardar desde un enlace válido | Se acepta: es una contraseña distinta | `test_cp41_contrasena_que_solo_cambia_mayusculas_se_acepta` | | |
| CP-42 | CA-03.8 | Seguridad | Token inventado + la contraseña actual `Abcd1234` | Enviar el formulario | Solo "El enlace… no es válido o ya expiró": no revela si la contraseña era la actual | `test_cp42_sin_enlace_valido_no_se_revela_la_contrasena_actual` | | |

### HU-04 — Cierre de sesión — `tests/Feature/Auth/LogoutTest.php`

| ID | CA | Tipo | Datos de entrada | Pasos | Resultado esperado | Prueba automática | Resultado real | Estado |
|---|---|---|---|---|---|---|---|---|
| CP-26 | CA-04.1 | Positivo | Sesión iniciada | Abrir /dashboard | Botón "Cerrar sesión" visible | `test_cp26_opcion_de_cerrar_sesion_visible` | | |
| CP-27 | CA-04.2 | Seguridad | Sesión iniciada | 1. Anotar el ID de sesión (`SELECT id FROM sessions WHERE user_id IS NOT NULL;`) 2. Cerrar sesión 3. Repetir la consulta | El registro de la sesión ya no existe; la cookie anterior no da acceso | `test_cp27_cerrar_sesion_invalida_la_sesion_en_el_servidor` | | |
| CP-28 | CA-04.3 | Positivo | Sesión iniciada | Clic en "Cerrar sesión" | Redirige a /login con "Cerraste sesión correctamente." | `test_cp28_redirige_al_login` | | |
| CP-29 | CA-04.4 | Seguridad | — | Tras cerrar sesión, escribir /dashboard en la barra | Redirige a /login | `test_cp29_url_privada_despues_de_cerrar_sesion` | | |
| CP-30 | CA-04.4 | Seguridad | — | Tras cerrar sesión, pulsar el botón Atrás del navegador | No se muestra el panel: el navegador vuelve a pedirlo y redirige a /login (cabecera `Cache-Control: no-store`) | `test_cp30_paginas_privadas_no_se_guardan_en_cache` | | |
| CP-31 | — | Seguridad | — | Abrir `GET /logout` en la barra | 405 Método no permitido; la sesión sigue activa (solo se cierra con POST + CSRF) | `test_cp31_cerrar_sesion_por_get_no_permitido` | | |

### HU-05 — Límite de intentos fallidos — `tests/Feature/Auth/LimiteIntentosTest.php`

Precondición: existen `ana@test.local` y `luis@test.local` con clave `Abcd1234`. Clave incorrecta usada: `Mala9999`.

| ID | CA | Tipo | Datos de entrada | Pasos | Resultado esperado | Prueba automática | Resultado real | Estado |
|---|---|---|---|---|---|---|---|---|
| CP-32 | CA-05.1 | Límite | 4 fallos y luego la clave correcta | Iniciar sesión | Entra (4 fallos están dentro del límite) | `test_cp32_cuatro_fallos_aun_permiten_entrar` | | |
| CP-33 | CA-05.1, CA-05.2 | Límite | 5 fallos y luego la clave correcta | Iniciar sesión | El 5.º fallo muestra el mensaje de bloqueo; el 6.º intento es rechazado aunque la clave sea correcta | `test_cp33_quinto_fallo_bloquea_la_cuenta_en_esa_ip` | | |
| CP-34 | CA-05.3 | Seguridad | 5 fallos con `nadie@test.local` | Comparar el mensaje con CP-33 | Mismo mensaje comprensible ("Superaste el número de intentos… Inténtalo de nuevo en 15 minutos."); no revela si la cuenta existe | `test_cp34_mensaje_igual_para_cuenta_inexistente` | | |
| CP-35 | CA-05.2 | Límite | Bloqueo + 14 min | Intentar con la clave correcta | Sigue bloqueado ("…en 1 minuto.") | `test_cp35_sigue_bloqueado_a_los_14_minutos` | | |
| CP-36 | CA-05.4 | Positivo | Bloqueo + 15 min | Intentar con la clave correcta | Entra | `test_cp36_despues_del_bloqueo_se_puede_entrar` | | |
| CP-37 | CA-05.5 | Positivo | 4 fallos → éxito → salir → 4 fallos → clave correcta | Iniciar sesión | Entra: el éxito reinició el contador | `test_cp37_login_exitoso_reinicia_el_contador` | | |
| CP-38 | CA-05.1 | Partición | Bloqueo de ana desde IP A; luis desde IP A; ana desde IP B | Iniciar sesión en cada caso | Solo se bloquea la combinación ana + IP A | `test_cp38_el_bloqueo_es_por_cuenta_e_ip` | | |
| CP-39 | CA-05.1 | Límite | 3 fallos, esperar 16 min, 3 fallos | Iniciar sesión con la clave correcta | Entra: los fallos fuera de la ventana de 15 min no se suman | `test_cp39_ventana_de_15_minutos` | | |

> Prueba manual de CP-35/CP-36: esperar el tiempo real o, en local, vaciar la caché con `php artisan cache:clear` para simular el fin del bloqueo.

### Seguridad adicional (`tests/Feature/SeguridadTest.php` y pruebas extra)

| ID | Tipo | Resultado esperado | Prueba automática |
|---|---|---|---|
| CP-S1 | Seguridad | Una IP no puede probar más de 20 correos por minuto en /login | `test_login_limita_intentos_por_ip` |
| CP-S2 | Seguridad | Una IP no puede pedir más de 5 enlaces de recuperación por minuto | `test_recuperar_limita_solicitudes_por_ip` |
| CP-S3 | Seguridad | El 6.º registro seguido desde la misma IP se rechaza | `test_registro_se_bloquea_tras_5_intentos` |
| CP-S4 | Seguridad | Cabeceras X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, CSP; sin X-Powered-By | `test_respuestas_incluyen_cabeceras_de_seguridad` |
| CP-S5 | Seguridad | Pedir un enlace nuevo invalida el anterior | `test_nuevo_enlace_invalida_el_anterior` |
| CP-S6 | Seguridad | Restablecer la contraseña renueva el `remember_token` | `test_restablecer_renueva_remember_token` |
| CP-S7 | Seguridad | Intentos con campos vacíos no cuentan para el bloqueo; el correo en mayúsculas sí cuenta para la misma cuenta | `test_campos_vacios_no_cuentan_como_fallo`, `test_mayusculas_no_evitan_el_limite` |

## Pruebas unitarias (Sprint 2)

Prueban una función o clase **aislada** (sin navegador ni rutas HTTP), en `src/tests/Unit/`. Ejecución: `C:\xampp\php\php.exe artisan test --testsuite Unit`.

| ID | HU / CA | Función validada | Datos de prueba | Resultado esperado | Resultado real | Estado |
|---|---|---|---|---|---|---|
| UT-01 | HU-03 / CA-03.8 | Regla `DistintaDeLaActual::validate()` | Contraseña actual `Abcd1234`; nueva `Abcd1234` | Falla con "La nueva contraseña debe ser diferente a tu contraseña actual." | Falla con el mensaje esperado | Aprobada |
| UT-02 | HU-03 / CA-03.8 | Regla `DistintaDeLaActual::validate()` | Actual `Abcd1234`; nuevas `Nueva1234`, `aBCD1234`, `Abcd12345`, ` Abcd1234` | Las 4 pasan (son distintas) | Las 4 pasan | Aprobada |
| UT-03 | HU-01, HU-03 / CA-01.4, CA-01.5, CA-03.5 | Trait `ValidaContrasena::reglasContrasena()` | `Abc1234`, `abcd1234`, `ABCD1234`, `Abcdefgh`; `Abcd1234` con confirmación `Abcd1235` | Cada una falla con su mensaje (8 caracteres / mayúscula y minúscula / número / no coinciden) | Cada una falla con el mensaje esperado | Aprobada |
| UT-04 | HU-01, HU-03 / CA-01.4, CA-03.5 | Trait `ValidaContrasena::reglasContrasena()` | `Abcd1234` (8, límite), `Nueva1234`, `aBCD1234`, `Clave-Segura-2026` | Todas pasan | Todas pasan | Aprobada |
| UT-05 | HU-03 / CA-03.4 | `Password::broker()->tokenExists()` + `config('auth.passwords.users.expire')` | Token recién creado; reloj adelantado 29 min | Vigencia configurada = 30; el token sigue válido | 30; token válido | Aprobada |
| UT-06 | HU-03 / CA-03.4, CA-03.3 | `Password::broker()->tokenExists()` | Token alterado (`token+x`); token original con reloj adelantado 31 min | Ambos inválidos | Ambos inválidos | Aprobada |
| UT-07 | HU-05 / CA-05.1, CA-05.2, CA-05.3 | `LoginRequest::authenticate()` | `ana@test.local` + `Incorrecta1` × 5 desde IP 10.0.0.1 | Fallos 1–4: "Las credenciales ingresadas no son válidas."; fallo 5: mensaje de bloqueo "…Inténtalo de nuevo en 15 minutos." | Igual al esperado | Aprobada |
| UT-08 | HU-05 / CA-05.1, CA-05.2, CA-05.4 | `LoginRequest::authenticate()` | Cuenta bloqueada; clave correcta `Abcd1234` desde la misma IP, desde IP 10.0.0.2, a los 14 min y a los 16 min | Misma IP: bloqueada; otra IP: entra; 14 min: "…en 1 minuto."; 16 min: entra | Igual al esperado | Aprobada |
| UT-09 | HU-04 / CA-04.4 | Middleware `SinCache::handle()` | Respuesta con contenido `privado` | `Cache-Control` con no-store, no-cache, must-revalidate, max-age=0, private; `Pragma: no-cache`; `Expires: 0`; contenido intacto | Igual al esperado | Aprobada |
| UT-10 | HU-03 / CA-03.1 | `ForgotPasswordRequest` (`prepareForValidation` + `rules`) | `"  Ana@Test.LOCAL "`; inválidos: vacío, `ana`, `ana@`, `ana @test.local`, correo de 261 caracteres | El válido queda `ana@test.local`; los 5 inválidos se rechazan | Igual al esperado | Aprobada |
| UT-S1 | HU-01 / CA-01.3 | `RegisterRequest` (regla `unique`) | Correo nuevo / correo ya registrado | Acepta / rechaza | Igual al esperado | Aprobada |

> UT-S1 corresponde a `tests/Unit/UniqueEmailTest.php` (Sprint 1, 2 pruebas). La suite unitaria tiene además el ejemplo de Laravel: 10 + 2 + 1 = 13.

### Verificación de las pruebas automáticas

Para comprobar que las pruebas detectan errores reales, se alteró el código a propósito y se verificó que fallaran:

| Cambio introducido | Prueba que lo detecta |
|---|---|
| Token con vigencia de 60 min | CP-21 |
| No reiniciar el contador tras un login exitoso | CP-37 |
| Quitar `Cache-Control: no-store` de las páginas privadas | CP-30 |
| Responder distinto si el correo no existe | CP-17 |
| Bloqueo de 10 min en vez de 15 | CP-33 a CP-36 |
| No invalidar la sesión al cerrar sesión | CP-27 |
| No validar que la nueva contraseña sea distinta de la actual | CP-40 |
| Regla `DistintaDeLaActual` que nunca falla | UT-01, CP-40 |
| Regla `DistintaDeLaActual` que siempre falla | UT-02, CP-41 |
| Límite de intentos en 4 o en 6 en vez de 5 | UT-07, UT-08 |
| Token con vigencia de 60 min | UT-05, UT-06 |

## Sprint 3 — HU-06 Gestionar tareas y calendario

> **Historia de usuario HU-06.** Como usuario autenticado, quiero crear, consultar, editar y eliminar tareas con nombre, descripción, fecha de inicio, fecha de fin y estado, para organizar mis actividades y verlas en un calendario.
>
> Es la "HU-03: gestionar tareas" de la presentación del Sprint 3; en este proyecto se numera **HU-06** porque HU-03 ya es la recuperación de contraseña. Sus criterios CA-01 a CA-12 de la presentación son aquí **CA-06.1 a CA-06.12**. Se agregó **CA-06.13** (seguridad): cada usuario solo gestiona sus propias tareas.

| Criterio | Descripción |
|---|---|
| CA-06.1 | Un usuario autenticado puede crear una tarea con los cinco campos (nombre, descripción, fecha de inicio, fecha de fin, estado) |
| CA-06.2 | El sistema valida los campos obligatorios y rechaza fechas inconsistentes (fin anterior al inicio) |
| CA-06.3 | Una tarea guardada aparece en el listado y en el calendario dentro de su rango de fechas |
| CA-06.4 | El usuario puede consultar los datos completos de una tarea |
| CA-06.5 | El usuario puede modificar nombre, descripción, fechas y estado |
| CA-06.6 | Los cambios guardados se reflejan en el listado y en el calendario |
| CA-06.7 | El usuario puede eliminar una tarea, previa confirmación |
| CA-06.8 | Una tarea eliminada deja de aparecer en el listado y el calendario |
| CA-06.9 | Un visitante no autenticado no puede gestionar tareas |
| CA-06.10 | El estado solo acepta Pendiente, En progreso o Completada |
| CA-06.11 | Los mensajes de validación explican qué dato debe corregirse |
| CA-06.12 | Las operaciones sobre una tarea inexistente producen una respuesta controlada (404) |
| CA-06.13 | Un usuario no puede ver, editar ni eliminar tareas de otro usuario (403) *(agregado por seguridad)* |
| CA-06.14 | Desde Mis tareas (o el detalle) se marca o desmarca una tarea como completada con un clic, sin abrir el formulario *(mejora de usabilidad)* |
| CA-06.15 | El listado se puede filtrar por estado (con contadores) y buscar por nombre *(mejora de usabilidad)* |
| CA-06.16 | Una tarea sin completar cuya fecha de fin ya pasó se señala como **Vencida** *(mejora de usabilidad)* |
| CA-06.17 | Mi panel muestra el resumen por estado, el porcentaje de avance, el aviso de vencidas y las próximas tareas *(mejora de usabilidad)* |

Precondición de los casos: usuario `ana@test.local` / `Abcd1234` con sesión iniciada (salvo CP-57). Para CP-61 y CP-63 se necesita un segundo usuario (`beto@test.local`).

### CRUD — `tests/Feature/Tareas/TareaCrudTest.php`

| ID | CA | Tipo | Datos de entrada | Pasos | Resultado esperado | Prueba automática | Resultado real | Estado |
|---|---|---|---|---|---|---|---|---|
| CP-43 | CA-06.1 | Positivo | Nombre `Entregar informe de testing`, descripción, inicio `10/11/2026`, fin `12/11/2026`, estado Pendiente | Mis tareas → Nueva tarea → llenar → Guardar | Va al detalle con "La tarea se creó correctamente."; la tarea queda a nombre de Ana | `test_cp43_crear_tarea_con_los_cinco_campos` | | |
| CP-44 | CA-06.1 | Positivo | Igual que CP-43 sin descripción | Guardar | Se crea; el detalle dice "Sin descripción" | `test_cp44_descripcion_opcional` | | |
| CP-45 | CA-06.2, CA-06.11 | Negativo | Todos los campos vacíos | Guardar | "El campo nombre / fecha de inicio / fecha de fin / estado es obligatorio."; no se crea nada | `test_cp45_campos_obligatorios` | | |
| CP-46 | CA-06.2 | Negativo (rama falsa) | Inicio `12/11/2026`, fin `11/11/2026` | Guardar | "La fecha de fin no puede ser anterior a la fecha de inicio."; no se crea | `test_cp46_fecha_fin_anterior_al_inicio_rechazada` | | |
| CP-47 | CA-06.2 | Valor límite (rama verdadera) | Inicio y fin `12/11/2026` | Guardar | Se crea (tarea de un día) | `test_cp47_fecha_fin_igual_al_inicio_aceptada` | | |
| CP-48 | CA-06.2, CA-06.11 | Negativo | Inicio `2026-02-30`, fin `mañana` (enviados sin el selector de fecha) | Guardar | "La fecha de … debe ser una fecha válida (día, mes y año)." sin el error de comparación duplicado | `test_cp48_fechas_invalidas` | | |
| CP-49 | CA-06.10 | Negativo / partición | Estado `cancelada`, `Pendiente`, `COMPLETADA`, `1` (modificando el formulario con F12) | Guardar | "El estado debe ser Pendiente, En progreso o Completada."; los 3 valores válidos sí se aceptan | `test_cp49_solo_estados_permitidos` | | |
| CP-50 | CA-06.11 | Valor límite | Nombre de 121 y de 120 caracteres | Guardar | 121: "El nombre no puede tener más de 120 caracteres."; 120: se crea | `test_cp50_longitud_maxima_del_nombre` | | |
| CP-71 | CA-06.1 | Positivo | — | Abrir /tareas/crear | Formulario con los 5 campos y estado Pendiente seleccionado | `test_cp71_formulario_de_creacion` | | |
| CP-51 | CA-06.3 | Positivo | Tarea `Estudiar caja blanca` | Abrir Mis tareas | Aparece con fecha `10/11/2026` y estado Pendiente | `test_cp51_tarea_aparece_en_el_listado` | | |
| CP-52 | CA-06.4 | Positivo | Tarea con todos los campos | Clic en el nombre | Detalle con nombre, descripción, fechas y estado | `test_cp52_consultar_datos_completos` | | |
| CP-53 | CA-06.5, CA-06.6 | Positivo | Cambiar los 5 campos | Editar → Guardar cambios | "Los cambios se guardaron correctamente."; el listado muestra el nombre nuevo | `test_cp53_editar_todos_los_campos` | | |
| CP-54 | CA-06.5, CA-06.2 | Negativo | Editar con inicio `30/11/2026` y fin `01/11/2026` | Guardar cambios | Error de fechas; la tarea conserva sus datos | `test_cp54_editar_con_fechas_invertidas_rechazado` | | |
| CP-55 | CA-06.7 | Positivo | Tarea `Tarea a borrar` | Clic en Eliminar | Pantalla "¿Eliminar esta tarea?" con Sí, eliminar / Cancelar; la tarea sigue existiendo | `test_cp55_eliminar_pide_confirmacion` | | |
| CP-56 | CA-06.8 | Positivo | — | Clic en "Sí, eliminar" | "La tarea se eliminó correctamente."; ya no está en el listado | `test_cp56_eliminar_tarea` | | |
| CP-57 | CA-06.9 | Seguridad | Sin sesión | Abrir /tareas, /tareas/crear, /tareas/1, /calendario | Redirige a /login; tampoco se puede crear, editar ni borrar por POST/PUT/DELETE | `test_cp57_visitante_no_gestiona_tareas` | | |
| CP-58 | CA-06.12 | Negativo | /tareas/999999, /tareas/abc | Abrir en la barra | 404 en ver, editar, confirmar, actualizar y eliminar (sin error 500) | `test_cp58_tarea_inexistente_responde_404` | | |
| CP-59 | CA-06.13 | Seguridad | Campo oculto `user_id` de otro usuario (F12) | Guardar | La tarea queda a nombre de quien inició sesión | `test_cp59_no_se_puede_asignar_la_tarea_a_otro_usuario` | | |
| CP-60 | — | Seguridad (XSS) | Nombre `<script>alert(1)</script>` | Guardar y ver el listado | Se muestra como texto; no aparece ninguna alerta | `test_cp60_nombre_con_html_se_escapa` | | |

### Autorización (caja blanca, según la guía del Sprint 3) — `tests/Feature/Tareas/TareaAutorizacionTest.php`

| ID | CA | Tipo | Datos de entrada | Pasos | Resultado esperado | Prueba automática | Resultado real | Estado |
|---|---|---|---|---|---|---|---|---|
| CP-61 | CA-06.13 | Seguridad (rama falsa de `TareaPolicy::esDueno`) | Tarea de Ana; sesión de Beto | Beto abre /tareas/{id de Ana}, /editar, /eliminar | **403** en todas; la tarea no cambia | `test_cp61_usuario_no_puede_gestionar_tareas_ajenas` | | |
| CP-62 | CA-06.13, CA-06.4 | Positivo (rama verdadera) | Tarea de Ana; sesión de Ana | Abrir su tarea | 200 con sus datos | `test_cp62_el_dueno_si_accede_a_su_tarea` | | |
| CP-63 | CA-06.13 | Seguridad | Una tarea de Ana y una de Beto | Beto abre Mis tareas y el calendario | Solo ve su tarea | `test_cp63_listado_y_calendario_solo_muestran_tareas_propias` | | |

### Calendario — `tests/Feature/Tareas/CalendarioTest.php`

| ID | CA | Tipo | Datos de entrada | Pasos | Resultado esperado | Prueba automática | Resultado real | Estado |
|---|---|---|---|---|---|---|---|---|
| CP-64 | CA-06.3 | Positivo | Tarea `Sprint 3` del 10 al 12/11/2026 | Calendario → noviembre 2026 | Aparece los días 10, 11 y 12; no el 9 ni el 13 | `test_cp64_tarea_aparece_en_su_rango_de_fechas` | | |
| CP-65 | CA-06.3 | Valor límite | Tarea del 28/11/2026 al 15/12/2026 | Ver noviembre, diciembre y enero | Aparece en noviembre y diciembre (hasta el 15); no en enero | `test_cp65_tarea_que_cruza_meses` | | |
| CP-66 | CA-06.6 | Positivo | Editar la tarea al 20–21/11 y estado En progreso | Guardar y ver el calendario | Ya no está el día 10; aparece el 20 y 21 con el color de En progreso | `test_cp66_cambios_se_reflejan_en_el_calendario` | | |
| CP-67 | CA-06.8 | Positivo | Tarea visible en noviembre | Eliminarla y volver al calendario | Ya no aparece | `test_cp67_tarea_eliminada_desaparece_del_calendario` | | |
| CP-68 | — | Negativo (caja blanca) | `?mes=2026-13`, `abc`, `1999-01`, `mes[]=1` | Escribir en la barra | No hay error: se muestra el mes actual | `test_cp68_mes_invalido_muestra_el_mes_actual` | | |
| CP-69 | — | Positivo | Diciembre 2026 | Clic en Siguiente / Anterior | Enero 2027 / Noviembre 2026 | `test_cp69_navegacion_entre_meses` | | |
| CP-70 | — | Valor límite (zona horaria) | 30/11/2026 a las 10 p. m. en Colombia (ya es 1/12 en UTC) | Abrir el calendario | Muestra noviembre y resalta el 30 como hoy | `test_cp70_hoy_se_calcula_con_la_hora_de_colombia` | | |

### Completar con un clic, filtros, vencidas y panel — `tests/Feature/Tareas/TareaCompletarYFiltrosTest.php`

"Hoy" se fija en el 28/11/2026 (mediodía en Colombia) para que el resultado no dependa del día de ejecución.

| ID | CA | Tipo | Datos de entrada | Pasos | Resultado esperado | Prueba automática | Resultado real | Estado |
|---|---|---|---|---|---|---|---|---|
| CP-72 | CA-06.14 | Positivo | Tarea `Leer guía` Pendiente | Clic en el círculo desde Mis tareas → Pendiente | Pasa a Completada, vuelve a la misma página filtrada y muestra «¡Bien! Marcaste «Leer guía» como completada.» | `test_cp72_marcar_como_completada` | | |
| CP-73 | CA-06.14 | Positivo | Una tarea Completada y una En progreso | Clic en el círculo de cada una | La completada vuelve a Pendiente; la de En progreso pasa a Completada | `test_cp73_desmarcar_y_en_progreso` | | |
| CP-74 | CA-06.13, CA-06.14 | Seguridad (caja blanca) | Tarea de Beto; sesión de Ana | PATCH /tareas/{id de Beto}/completar | **403**; la tarea no cambia | `test_cp74_no_completa_tarea_ajena` | | |
| CP-75 | CA-06.9, CA-06.14 | Seguridad | Sin sesión / con GET | PATCH sin sesión; GET a la URL de completar | Redirige a /login; GET → 405. El estado no cambia | `test_cp75_visitante_y_get_no_completan` | | |
| CP-76 | CA-06.14 | Positivo | Tarea `Estudiar` Completada | Abrir Mis tareas | Cada tarea tiene su botón (PATCH + CSRF) y la completada aparece tachada | `test_cp76_listado_muestra_boton_de_completar` | | |
| CP-77 | CA-06.15 | Positivo | 1 pendiente y 2 completadas de Ana; 1 de Beto | Pestaña Completada | Solo las 2 completadas de Ana; contadores Todas 3, Pendiente 1, En progreso 0, Completada 2 | `test_cp77_filtrar_por_estado` | | |
| CP-78 | CA-06.15 | Positivo | `Informe de TESTING`, `Informe final` (completada), `Comprar café` | Buscar `  informe ` y luego `informe` + Pendiente | Sin distinguir mayúsculas ni espacios; combinado con el filtro solo queda la pendiente | `test_cp78_buscar_por_nombre` | | |
| CP-79 | CA-06.15 | Negativo (caja blanca) | `Subir nota al 100%` y `Repasar` | Buscar `%` y `_` | `%` encuentra solo la del 100 %; `_` no encuentra nada (los comodines se escapan) | `test_cp79_busqueda_escapa_comodines` | | |
| CP-80 | CA-06.15 | Negativo | `?estado=cancelada`, `?estado[]=…&q[]=…` | Escribir en la barra | Sin error 500: se muestran todas | `test_cp80_parametros_invalidos_se_ignoran` | | |
| CP-81 | CA-06.15 | Positivo | Sin tareas / filtro sin resultados | Abrir Mis tareas | «Aún no tienes tareas» con botón para crear / «No hay tareas con ese filtro» | `test_cp81_estados_vacios` | | |
| CP-82 | CA-06.16 | Valor límite | Fin 27/11 (ayer) y fin 28/11 (hoy) | Abrir Mis tareas y el detalle; luego completar la vencida | Solo la de ayer dice **Vencida**; al completarla deja de estarlo | `test_cp82_tareas_vencidas` | | |
| CP-83 | CA-06.17 | Positivo | 4 tareas: 1 vencida, 1 próxima pendiente, 2 completadas | Abrir Mi panel | 50 %, «2 de 4 tareas completadas», «1 tarea vencida», la próxima en la lista y las completadas no; las tarjetas enlazan al filtro | `test_cp83_panel_con_resumen` | | |
| CP-84 | CA-06.17 | Valor límite | Usuario sin tareas | Abrir Mi panel | Sin división entre cero: mensaje de avance vacío y sin aviso de vencidas | `test_cp84_panel_sin_tareas` | | |

### Pruebas agregadas por el análisis de cobertura (Sprint 3)

Ramas de los Sprints 1 y 2 que el reporte de cobertura mostró sin ejecutar. Detalle en [`05-caja-blanca-y-cobertura.md`](05-caja-blanca-y-cobertura.md).

| ID | Clase / rama | Resultado esperado | Prueba automática |
|---|---|---|---|
| CP-S8 | `SecurityHeaders`: `if ($request->isSecure())` | HTTP: sin HSTS. HTTPS: `Strict-Transport-Security: max-age=31536000; includeSubDomains` | `test_hsts_solo_por_https` |
| CP-S9 | `ResetPasswordController::store()`: `if (session.driver === 'database')` | Restablecer la contraseña borra las sesiones de esa cuenta y no las de otros | `test_restablecer_cierra_las_sesiones_abiertas_de_la_cuenta` |
| CP-S10 | `ResetPasswordController::create()`: `$email !== '' ? … : null` | Enlace sin `?email=` → aviso de enlace no válido, sin formulario | `test_enlace_sin_correo_se_informa_como_invalido` |

### Pruebas unitarias (Sprint 3)

| ID | HU / CA | Función validada | Datos de prueba | Resultado esperado | Resultado real | Estado |
|---|---|---|---|---|---|---|
| UT-11 | HU-06 / CA-06.2 | `FechaFinNoAnteriorAlInicio::validate()` — rama falsa | (`2026-11-12`, `2026-11-11`), (`2026-01-01`, `2025-12-31`), (`2026-11-12`, `2025-11-12`) | Falla con "La fecha de fin no puede ser anterior a la fecha de inicio." | Igual al esperado | Aprobada |
| UT-12 | HU-06 / CA-06.2 | `FechaFinNoAnteriorAlInicio::validate()` — rama verdadera | Fin = inicio; fin 1 día después; cambio de año | Pasa | Igual al esperado | Aprobada |
| UT-13 | HU-06 / CA-06.2 | `FechaFinNoAnteriorAlInicio::validate()` + `aFecha()` — fechas ausentes o inválidas | `null`, `''`, `ayer`, `2026-02-30`, `2026-1-5`, arreglo, `mañana`, `2026-11-31` | La regla no agrega error (lo reporta `required` / `date_format`) | Igual al esperado | Aprobada |
| UT-14 | HU-06 / CA-06.3 | `CalendarioMensual::desdeParametro()` | Válidos `2027-02`, `2000-01`, `2100-12`; inválidos `null`, `''`, `abc`, `2026-13`, `2026-00`, `2026-1`, `1999-12`, `2101-01`, arreglo, número | Válidos: ese mes. Inválidos: el mes de hoy (2026-11) | Igual al esperado | Aprobada |
| UT-15 | HU-06 / CA-06.3 | `CalendarioMensual::semanas()`, `inicioCuadricula()`, `finCuadricula()` | Noviembre 2026; febrero 2027 (empieza en lunes, 28 días); hoy = 28/11/2026 | Nov: 6 semanas del 26/10 al 06/12, lunes a domingo, días de otros meses marcados, solo el 28 es hoy. Feb 2027: 4 semanas exactas | Igual al esperado | Aprobada |
| UT-16 | HU-06 / CA-06.3 | `CalendarioMensual::semanas()` con tareas | Tarea de un día (05/11) y tarea del 30/10 al 02/11 | Cada tarea solo en los días de su rango, también en días de octubre visibles | Igual al esperado | Aprobada |
| UT-17 | HU-06 | `titulo()`, `mesAnterior()`, `mesSiguiente()` | Noviembre 2026, enero 2027, diciembre 2026 | "Noviembre 2026", "Enero 2027"; enero → 2026-12 / 2027-02; diciembre → 2027-01 | Igual al esperado | Aprobada |
| UT-18 | HU-06 / CA-06.3 | `Tarea::ocurreEl()` | Tarea 10–12/11; días 9 a 13 | 9 y 13: no; 10, 11 y 12: sí (extremos incluidos) | Igual al esperado | Aprobada |
| UT-19 | HU-06 / CA-06.13 | `TareaPolicy::view/update/delete()` | Dueño id 1, otro usuario id 2, tarea de user_id 1 | Dueño: true. Otro: false | Igual al esperado | Aprobada |
| UT-20 | HU-06 / CA-06.10 | `EstadoTarea::opciones()` / `tryFrom()` | — / `cancelada` | Exactamente pendiente, en_progreso, completada con su etiqueta; `cancelada` → null | Igual al esperado | Aprobada |
| UT-21 | HU-06 / CA-06.16 | `Tarea::estaVencida()` | Hoy 28/11; fin 27/11, 28/11 y 29/11; estados Pendiente, En progreso, Completada | Vencida solo si el fin es anterior a hoy y no está completada | Igual al esperado | Aprobada |
| UT-22 | HU-06 | `Hoy::fecha()` | 01/12/2026 03:00 UTC | 30/11/2026 a las 00:00 (día de Colombia) | Igual al esperado | Aprobada |

### Verificación de las pruebas del Sprint 3

Para comprobar que las pruebas detectan errores reales, se alteró el código a propósito (una alteración a la vez) y se verificó que fallaran:

| Cambio introducido | Pruebas que lo detectan |
|---|---|
| Comparar `fin <= inicio` en vez de `fin < inicio` (rechaza tareas de un día) | CP-47, UT-12 |
| Quitar la regla `FechaFinNoAnteriorAlInicio` de `TareaRequest` | CP-46, CP-54 |
| `TareaPolicy::esDueno()` que siempre devuelve true | CP-61, UT-19 |
| Quitar `Gate::authorize('delete')` de `destroy()` | CP-61 |
| Crear la tarea con todo lo enviado (`Tarea::forceCreate($request->all())`, acepta `user_id`) | CP-43, CP-44, CP-47, CP-49, CP-50, CP-59 |
| `ocurreEl()` con `<` en vez de `<=` (no muestra el último día) | CP-64, CP-65, UT-16, UT-18 |
| Quitar `Route::pattern('tarea', …)` (`/tareas/abc` da 500) | CP-58 |
| Calcular "hoy" en UTC en vez de la hora de Colombia | CP-70 |

## Matriz de trazabilidad

| HU | Criterio | Implementación | Caso(s) |
|---|---|---|---|
| HU-01 | CA-01.1 Formulario nombre, correo, contraseña, confirmación | `auth/register.blade.php` | CP-01 |
| HU-01 | CA-01.2 Campos obligatorios | `RegisterRequest::rules()` `required` | CP-02 |
| HU-01 | CA-01.3 Correo válido y único sin distinguir mayúsculas | `RegisterRequest` (`email:rfc,strict`, `unique`, minúsculas) + mutator `User::email()` + índice `LOWER(email)` | CP-03, CP-04 |
| HU-01 | CA-01.4 Mín. 8, mayúscula, minúscula, número | `Password::min(8)->mixedCase()->numbers()` | CP-05, CP-06 |
| HU-01 | CA-01.5 Contraseña = confirmación | regla `confirmed` | CP-07 |
| HU-01 | CA-01.6 Crea usuario + mensaje | `RegisterController::store()` | CP-01 |
| HU-01 | CA-01.7 Hash seguro | cast `'password' => 'hashed'` (bcrypt) | CP-08 |
| HU-02 | CA-02.1 Formulario correo y contraseña | `auth/login.blade.php` | CP-09 |
| HU-02 | CA-02.2 Login con credenciales válidas | `LoginController::store()` → `Auth::attempt()` | CP-09 |
| HU-02 | CA-02.3 Mensaje genérico | mismo error para correo y contraseña | CP-10, CP-11 |
| HU-02 | CA-02.4 No permite campos vacíos | `LoginRequest::rules()` `required` | CP-12 |
| HU-02 | CA-02.5 Redirige a página privada | `redirect()->intended(route('dashboard'))` | CP-09, CP-14 |
| HU-02 | CA-02.6 Visitante no accede a privadas | middleware `auth` en `/dashboard` | CP-13 |

| HU-03 | CA-03.1 Formulario para solicitar recuperación | `ForgotPasswordController::create()`, `auth/forgot-password.blade.php`, enlace en login | CP-15 |
| HU-03 | CA-03.2 Mensaje genérico exista o no el correo | `ForgotPasswordController::store()` ignora el resultado de `sendResetLink` | CP-16, CP-17 |
| HU-03 | CA-03.3 Token seguro de un solo uso enviado al correo | Password broker (token de 64 caracteres, guardado con hash) + `RestablecerContrasena` (enlace con APP_URL) | CP-16, CP-18, CP-19, CP-25 |
| HU-03 | CA-03.4 Expira a los 30 minutos | `config/auth.php` → `passwords.users.expire = 30` | CP-20, CP-21 |
| HU-03 | CA-03.5 Reglas de contraseña de HU-01 | trait `ValidaContrasena` (compartido con `RegisterRequest`) | CP-22 |
| HU-03 | CA-03.6 Token invalidado tras el cambio | `Password::reset()` borra el token | CP-23 |
| HU-03 | CA-03.7 La contraseña anterior deja de servir | `ResetPasswordController::store()` guarda el nuevo hash | CP-24 |
| HU-03 | CA-03.8 La nueva contraseña no puede ser igual a la actual *(agregado por solicitud de la docente)* | regla `App\Rules\DistintaDeLaActual`, evaluada en `ResetPasswordController::store()` después de validar el token | CP-40, CP-41, CP-42, UT-01, UT-02 |
| HU-04 | CA-04.1 Opción para cerrar sesión | botón en `layouts/app.blade.php` (POST + CSRF) | CP-26 |
| HU-04 | CA-04.2 Invalida la sesión en el servidor | `LoginController::destroy()` → `invalidate()` + `regenerateToken()` | CP-27 |
| HU-04 | CA-04.3 Redirige al login | `redirect()->route('login')` | CP-28 |
| HU-04 | CA-04.4 Sin acceso por URL ni botón Atrás | middleware `auth` + middleware `SinCache` (`Cache-Control: no-store`) | CP-29, CP-30 |
| HU-05 | CA-05.1 Máx. 5 fallos por cuenta + IP en 15 min | `LoginRequest::registrarIntentoFallido()` (clave = hash de correo + IP, ventana 15 min) | CP-32, CP-33, CP-38, CP-39 |
| HU-05 | CA-05.2 Bloqueo de 15 minutos | `LoginRequest::asegurarQueNoEstaBloqueado()` (clave `login-bloqueo`, 15 min) | CP-33, CP-35 |
| HU-05 | CA-05.3 Mensaje comprensible sin datos sensibles | `LoginRequest::lanzarBloqueo()` (igual exista o no la cuenta) | CP-34 |
| HU-05 | CA-05.4 Se puede reintentar tras el bloqueo | la clave de bloqueo expira a los 15 min | CP-36 |
| HU-05 | CA-05.5 Login exitoso reinicia el contador | `RateLimiter::clear()` en `LoginRequest::authenticate()` | CP-37 |
| HU-06 | CA-06.1 Crear con los cinco campos | `TareaController::create()/store()`, `tareas/_form.blade.php`, `$user->tareas()->create()` | CP-43, CP-44, CP-71 |
| HU-06 | CA-06.2 Obligatorios y fechas consistentes | `TareaRequest::rules()` + regla `FechaFinNoAnteriorAlInicio` (+ `CHECK` en BD) | CP-45 a CP-48, CP-54, UT-11 a UT-13 |
| HU-06 | CA-06.3 Aparece en listado y calendario en su rango | `TareaController::index()`, `CalendarioController`, `Tarea::scopeQueCruzaElRango()`, `Tarea::ocurreEl()`, `CalendarioMensual::semanas()` | CP-51, CP-64, CP-65, UT-14 a UT-16, UT-18 |
| HU-06 | CA-06.4 Consultar datos completos | `TareaController::show()`, `tareas/show.blade.php` | CP-52, CP-62 |
| HU-06 | CA-06.5 Modificar los campos | `TareaController::edit()/update()` | CP-53, CP-54 |
| HU-06 | CA-06.6 Cambios en listado y calendario | listado y calendario leen la misma tabla | CP-53, CP-66 |
| HU-06 | CA-06.7 Eliminar con confirmación | `TareaController::confirmarEliminacion()`, `tareas/eliminar.blade.php` (DELETE + CSRF) | CP-55 |
| HU-06 | CA-06.8 Eliminada desaparece | `TareaController::destroy()` | CP-56, CP-67 |
| HU-06 | CA-06.9 Visitante no gestiona tareas | middleware `auth` en todas las rutas de tareas y calendario | CP-57 |
| HU-06 | CA-06.10 Solo tres estados | enum `EstadoTarea` + `Rule::enum` (+ `CHECK` en BD) | CP-49, UT-20 |
| HU-06 | CA-06.11 Mensajes claros | `TareaRequest::messages()` / `attributes()` | CP-45, CP-48, CP-49, CP-50 |
| HU-06 | CA-06.12 Tarea inexistente → 404 | route model binding + `Route::pattern('tarea', '[0-9]{1,18}')` | CP-58 |
| HU-06 | CA-06.13 Solo tareas propias (403) *(seguridad)* | `TareaPolicy` + `Gate::authorize()`; consultas desde `$user->tareas()`; `user_id` fuera de `$fillable` | CP-59, CP-61, CP-62, CP-63, UT-19 |
| HU-06 | CA-06.14 Completar con un clic | `TareaController::alternarCompletada()` + `Tarea::alternarCompletada()`, ruta `PATCH tareas.completar`, `tareas/_item.blade.php` | CP-72, CP-73, CP-74, CP-75, CP-76 |
| HU-06 | CA-06.15 Filtrar y buscar | `TareaController::index()` (`EstadoTarea::tryFrom`, `scopeBuscar` con comodines escapados, `withQueryString`) | CP-77, CP-78, CP-79, CP-80, CP-81 |
| HU-06 | CA-06.16 Tareas vencidas | `Tarea::estaVencida()` + `App\Support\Hoy` (día de Colombia) | CP-82, UT-21, UT-22 |
| HU-06 | CA-06.17 Panel de resumen | `DashboardController` (conteo por estado, avance, próximas, vencidas) | CP-83, CP-84 |

**Cobertura de criterios:** Sprint 1: 13 / 13. Sprint 2: 17 / 17. Sprint 3: 17 / 17. Total: **47 / 47 criterios con al menos un caso (100 %)**.

**Pruebas automáticas:** 130 pruebas, 130 aprobadas (`php artisan test`): 105 funcionales (`tests/Feature`) y 25 unitarias (`tests/Unit`).

**Cobertura de código (Sprint 3):** líneas 100 % (417/417), métodos 99,0 % (96/97), ramas 98,9 % (188/190). Ver [`05-caja-blanca-y-cobertura.md`](05-caja-blanca-y-cobertura.md).
