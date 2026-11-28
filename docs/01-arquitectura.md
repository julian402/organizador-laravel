# 1. Arquitectura

## Stack

| Capa | Tecnología |
|---|---|
| Framework | Laravel 12 (PHP 8.2+) — patrón **MVC** |
| Vistas | Blade + CSS propio (`public/css/app.css`), sin build de npm |
| Base de datos | PostgreSQL 17 |
| Autenticación | Guard `web` de Laravel (sesiones en BD, contraseñas con bcrypt) |
| Servidor (AWS) | Ubuntu Server 26.04 LTS + Nginx + PHP 8.5-FPM, PostgreSQL 18, HTTPS con Let's Encrypt |

## MVC en el proyecto

```mermaid
flowchart LR
    U[Navegador] -->|HTTP| R[routes/web.php]
    R --> MW{Middleware<br/>guest / auth / sin-cache / throttle}
    MW --> C[Controller<br/>RegisterController<br/>LoginController<br/>ForgotPasswordController<br/>ResetPasswordController<br/>DashboardController<br/>TareaController<br/>CalendarioController]
    C --> FR[Form Request<br/>RegisterRequest<br/>LoginRequest<br/>ForgotPasswordRequest<br/>ResetPasswordRequest<br/>TareaRequest]
    C --> P[Policy<br/>TareaPolicy]
    C --> S[Support<br/>CalendarioMensual]
    C --> M[Model<br/>User, Tarea]
    M --> DB[(PostgreSQL)]
    M --> N[Notification<br/>RestablecerContrasena]
    C --> V[View Blade<br/>auth/register, auth/login<br/>auth/forgot-password<br/>auth/reset-password<br/>dashboard<br/>tareas/*, calendario/index]
    V --> U
```

| Elemento | Archivo |
|---|---|
| Rutas | `src/routes/web.php` |
| Modelos | `src/app/Models/User.php`, `Tarea.php` (HU-06) y el enum `src/app/Enums/EstadoTarea.php` |
| Controladores | `src/app/Http/Controllers/Auth/RegisterController.php`, `LoginController.php`, `ForgotPasswordController.php`, `ResetPasswordController.php`, `DashboardController.php`, `TareaController.php` y `CalendarioController.php` (HU-06) |
| Validaciones | `src/app/Http/Requests/Auth/RegisterRequest.php`, `LoginRequest.php` (incluye el límite de intentos de HU-05), `ForgotPasswordRequest.php`, `ResetPasswordRequest.php`, `Concerns/ValidaContrasena.php` (reglas de contraseña compartidas), `src/app/Http/Requests/TareaRequest.php` y la regla `src/app/Rules/FechaFinNoAnteriorAlInicio.php` (HU-06) |
| Autorización | `src/app/Policies/TareaPolicy.php`: cada usuario solo ve, edita y elimina sus tareas (HU-06) |
| Calendario | `src/app/Support/CalendarioMensual.php`: arma la cuadrícula del mes, sin BD ni HTTP (HU-06) |
| Middleware | `src/app/Http/Middleware/SecurityHeaders.php`, `SinCache.php` (HU-04) |
| Notificaciones | `src/app/Notifications/RestablecerContrasena.php` (correo de HU-03) |
| Vistas | `src/resources/views/layouts/app.blade.php`, `auth/register.blade.php`, `auth/login.blade.php`, `auth/forgot-password.blade.php`, `auth/reset-password.blade.php`, `dashboard.blade.php`, `tareas/` (index, create, edit, _form, show, eliminar) y `calendario/index.blade.php` |
| Migraciones | `src/database/migrations/` |
| Pruebas | `src/tests/Feature/Auth/RegistroTest.php`, `LoginTest.php`, `RecuperarContrasenaTest.php`, `LogoutTest.php`, `LimiteIntentosTest.php`, `src/tests/Feature/SeguridadTest.php`, `src/tests/Feature/Tareas/` (TareaCrudTest, TareaAutorizacionTest, CalendarioTest) y `src/tests/Unit/` |

## Rutas

| Método | URL | Acceso | Descripción | HU |
|---|---|---|---|---|
| GET | `/` | público | Página de inicio | — |
| GET | `/salud` | público | "Hola mundo" en JSON para verificar despliegue | infra |
| GET | `/up` | público | Health check nativo de Laravel | infra |
| GET/POST | `/registro` | solo visitantes | Formulario y registro | HU-01 |
| GET/POST | `/login` | solo visitantes | Formulario e inicio de sesión (con límite de intentos fallidos) | HU-02, HU-05 |
| GET/POST | `/recuperar` | solo visitantes | Solicitar enlace de recuperación | HU-03 |
| GET | `/restablecer/{token}?email=` | solo visitantes | Formulario de nueva contraseña (enlace del correo) | HU-03 |
| POST | `/restablecer` | solo visitantes | Guardar la nueva contraseña | HU-03 |
| GET | `/dashboard` | autenticado, sin caché | Área privada | HU-02 |
| POST | `/logout` | autenticado | Cierre de sesión (solo POST con token CSRF) | HU-04 |
| GET | `/tareas` | autenticado, sin caché | Listado de mis tareas (10 por página) | HU-06 |
| GET | `/tareas/crear` | autenticado | Formulario de nueva tarea | HU-06 |
| POST | `/tareas` | autenticado | Guardar tarea | HU-06 |
| GET | `/tareas/{tarea}` | autenticado, dueño | Detalle de la tarea | HU-06 |
| GET | `/tareas/{tarea}/editar` | autenticado, dueño | Formulario de edición | HU-06 |
| PUT/PATCH | `/tareas/{tarea}` | autenticado, dueño | Guardar cambios | HU-06 |
| GET | `/tareas/{tarea}/eliminar` | autenticado, dueño | Confirmación antes de eliminar | HU-06 |
| DELETE | `/tareas/{tarea}` | autenticado, dueño | Eliminar (solo DELETE con token CSRF) | HU-06 |
| GET | `/calendario?mes=AAAA-MM` | autenticado, sin caché | Calendario mensual con mis tareas | HU-06 |

`{tarea}` solo acepta números (`Route::pattern`): una tarea inexistente o un id no numérico responde **404**; la tarea de otro usuario responde **403** (`TareaPolicy`).

## Despliegue en AWS (2 máquinas)

En producción: https://organizador-laravel.duckdns.org

```mermaid
flowchart LR
    I((Internet)) -->|443 HTTPS<br/>80 redirige a 443| APP
    subgraph VPC
      subgraph "EC2 #1 — App (Ubuntu 26.04, Elastic IP)"
        APP[Nginx] --> FPM[PHP-FPM 8.5<br/>Laravel]
      end
      subgraph "EC2 #2 — BD (Ubuntu 26.04)"
        PG[(PostgreSQL 18)]
      end
      FPM -->|5432 solo desde<br/>Security Group de la App| PG
    end
    FPM -->|587 SMTP TLS| G[Gmail SMTP]
```

- **Local:** todo en el mismo equipo (`DB_HOST=127.0.0.1`).
- **AWS:** solo cambia el `.env` (`DB_HOST=<IP privada de la EC2 de BD>`). El código es el mismo.
- Ver `infra/aws/README.md` para los pasos.
