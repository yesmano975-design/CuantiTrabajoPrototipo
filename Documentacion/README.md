# CuantiTrabajo — Documentacion del Sistema

Bienvenido a la documentacion tecnica de **CuantiTrabajo**, sistema de gestion de pagos y actividades laborales agricolas.

## Indice de documentos

| Archivo | Descripcion |
|---|---|
| [01-arquitectura.md](01-arquitectura.md) | Estructura de carpetas y patron MVC |
| [02-base-de-datos.md](02-base-de-datos.md) | Tablas, relaciones y campos |
| [03-autenticacion.md](03-autenticacion.md) | Login, sesiones y roles |
| [04-trabajadores.md](04-trabajadores.md) | Gestion de trabajadores y cargos |
| [05-lotes.md](05-lotes.md) | Gestion de lotes agricolas |
| [06-actividades.md](06-actividades.md) | Registro y confirmacion de actividades |
| [07-tarifas.md](07-tarifas.md) | Tipos de actividad y tarifas |
| [08-pagos.md](08-pagos.md) | Generacion y gestion de pagos semanales |
| [09-usuarios.md](09-usuarios.md) | Administracion de usuarios del sistema |
| [10-flujo-completo.md](10-flujo-completo.md) | Flujo de trabajo de inicio a fin |

## Stack tecnologico

- **Backend**: PHP 8.1 sin framework, patron MVC manual
- **Base de datos**: MySQL 8.0 — Laragon puerto 3320, BD llamada `pagos`
- **Frontend**: HTML + Tailwind CSS CDN + Font Awesome 6
- **Alertas**: SweetAlert2
- **Servidor local**: Laragon (Apache puerto 8081)

## Credenciales por defecto

- URL login: `http://127.0.0.1:8081/CuantiTrabajoPrototipo/views/usuarios/login.php`
- Email: `admin@cuantitrabajo.com`
- Contrasena: `Admin2026*`
