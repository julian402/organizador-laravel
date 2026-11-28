# 2. Diseño de base de datos (Sprints 1 a 3)

Motor: **PostgreSQL 17**. Bases: `organizador` (aplicación) y `organizador_test` (pruebas, requisito del plan TP-S01).

## Modelo entidad-relación

```mermaid
erDiagram
    USERS ||--o{ SESSIONS : "tiene"
    USERS ||--o{ TAREAS : "crea"
    USERS {
        bigint id PK
        varchar name "NOT NULL"
        varchar email "NOT NULL, UNIQUE, UNIQUE(LOWER(email))"
        timestamp email_verified_at "NULL"
        varchar password "NOT NULL, hash bcrypt"
        varchar remember_token "NULL"
        timestamp created_at
        timestamp updated_at
    }
    SESSIONS {
        varchar id PK
        bigint user_id FK "NULL (visitante)"
        varchar ip_address
        text user_agent
        text payload
        int last_activity
    }
    TAREAS {
        bigint id PK
        bigint user_id FK "NOT NULL, ON DELETE CASCADE"
        varchar nombre "NOT NULL, máx. 120"
        text descripcion "NULL"
        date fecha_inicio "NOT NULL"
        date fecha_fin "NOT NULL, CHECK >= fecha_inicio"
        varchar estado "NOT NULL, CHECK pendiente|en_progreso|completada"
        timestamp created_at
        timestamp updated_at
    }
    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at
    }
```

> Las tablas `cache`, `jobs` y `migrations` son de infraestructura de Laravel.
> Sprint 2 no requiere migraciones nuevas: usa tablas que ya existían.

## Tablas usadas en Sprint 2

| Tabla | HU | Uso |
|---|---|---|
| `password_reset_tokens` | HU-03 | Un registro por correo con el **hash** (bcrypt) del token de recuperación y su `created_at`. El token en claro solo viaja en el correo. Se valida que tenga menos de 30 minutos (`config/auth.php` → `expire = 30`) y se borra al usarse (un solo uso) o al pedir uno nuevo. |
| `sessions` | HU-04 | Al cerrar sesión se borra el registro de la sesión (`session()->invalidate()`). Al restablecer la contraseña se borran todas las sesiones de ese usuario. |
| `cache` | HU-05 | Contadores del límite de intentos: `login-fallos:<hash>` (fallos en la ventana de 15 min) y `login-bloqueo:<hash>` (bloqueo de 15 min). `<hash>` = SHA-256 de `correo|IP`, así no se guardan correos en la caché. |

## Diccionario de datos — `tareas` (Sprint 3, HU-06)

| Campo | Tipo | Restricción | Criterio |
|---|---|---|---|
| id | bigserial | PK | CA-06.12 (404 si no existe) |
| user_id | bigint | NOT NULL, FK → `users.id`, `ON DELETE CASCADE`. No es asignable desde el formulario: se toma de la sesión | CA-06.9, CA-06.13 |
| nombre | varchar(120) | NOT NULL | CA-06.1, CA-06.2 |
| descripcion | text | NULL (máx. 2000 caracteres validado en la app) | CA-06.1 |
| fecha_inicio | date | NOT NULL | CA-06.1, CA-06.2 |
| fecha_fin | date | NOT NULL, `CHECK (fecha_fin >= fecha_inicio)` | CA-06.2 |
| estado | varchar(20) | NOT NULL, default `pendiente`, `CHECK (estado IN ('pendiente','en_progreso','completada'))` | CA-06.10 |
| created_at / updated_at | timestamp | — | — |

Índice `(user_id, fecha_inicio, fecha_fin)`: el calendario consulta "tareas de este usuario que cruzan los días visibles" (`fecha_inicio <= último día` y `fecha_fin >= primer día`).
Las restricciones `CHECK` son defensa en profundidad: la validación principal está en `TareaRequest`, pero la BD tampoco acepta datos inconsistentes si algún día se insertan por otro camino.

## Diccionario de datos — `users`

| Campo | Tipo | Restricción | Criterio |
|---|---|---|---|
| id | bigserial | PK | — |
| name | varchar(255) | NOT NULL | CA-01.1, CA-01.2 |
| email | varchar(255) | NOT NULL, UNIQUE, índice único `LOWER(email)`; se guarda en minúsculas | CA-01.3 |
| password | varchar(255) | NOT NULL, hash bcrypt (`$2y$12$...`) | CA-01.7 |
| email_verified_at | timestamp | NULL | (futuro) |
| remember_token | varchar(100) | NULL | — |
| created_at / updated_at | timestamp | — | — |

## Migraciones

| Archivo | Contenido |
|---|---|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` |
| `0001_01_01_000001_create_cache_table.php` | caché (y en HU-05 el contador de intentos) |
| `0001_01_01_000002_create_jobs_table.php` | colas (envío de correos en HU-03) |
| `2026_10_20_000001_add_lower_email_unique_index_to_users_table.php` | `CREATE UNIQUE INDEX users_email_lower_unique ON users (LOWER(email))` |
| `2026_11_28_000001_create_tareas_table.php` | `tareas` + índice + `CHECK` de fechas y estado (Sprint 3) |
