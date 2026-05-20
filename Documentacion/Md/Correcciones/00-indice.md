# Índice de Documentación de Correcciones — CuantiTrabajo

Esta carpeta contiene un archivo `.md` por cada archivo PHP crítico del sistema.
Cada documento incluye el código exacto de las partes más importantes, los sabotajes más probables que puede hacer un instructor y cómo restaurar el código correcto.

---

## Archivos documentados

| Archivo | Ruta PHP | Descripción |
|---------|----------|-------------|
| [01-database.md](01-database.md) | `config/database.php` | Conexión PDO a MySQL — host, puerto, nombre de BD |
| [02-auth-controller.md](02-auth-controller.md) | `controllers/AuthController.php` | Login, logout, verificación de contraseña y sesión |
| [03-dashboard-controller.md](03-dashboard-controller.md) | `controllers/DashboardController.php` | Métricas del dashboard, control de roles |
| [04-trabajador-controller.md](04-trabajador-controller.md) | `controllers/TrabajadorController.php` | CRUD de trabajadores, toggle de estado |
| [05-lote-controller.md](05-lote-controller.md) | `controllers/LoteController.php` | CRUD de lotes, validación de hectáreas |
| [06-actividad-controller.md](06-actividad-controller.md) | `controllers/ActividadController.php` | Registro y confirmación de actividades laborales |
| [07-pago-controller.md](07-pago-controller.md) | `controllers/PagoController.php` | Generación y marcado de pagos semanales |
| [08-adminusuario-controller.md](08-adminusuario-controller.md) | `controllers/AdminUsuarioController.php` | Gestión de usuarios del sistema (solo admin) |
| [09-model-usuario.md](09-model-usuario.md) | `models/Usuario.php` | Modelo de usuario — login, roles, estado activo |
| [10-model-trabajador.md](10-model-trabajador.md) | `models/Trabajador.php` | Modelo de trabajador — CRUD, cargos, estado |
| [11-model-lote.md](11-model-lote.md) | `models/Lote.php` | Modelo de lote — referencia única, protección de eliminación |
| [12-model-actividad.md](12-model-actividad.md) | `models/ActividadLaboral.php` | Modelo de actividad — estados, fórmula de subtotal |
| [13-model-pago.md](13-model-pago.md) | `models/Pago.php` | Modelo de pago — transacciones, estados, fórmulas |
| [14-sidebar.md](14-sidebar.md) | `views/Layouts/sidebar.php` | Menú lateral — roles, links, logout |
| [15-header.md](15-header.md) | `views/Layouts/header.php` | Cabecera HTML — sesión, CDNs, layout base |

---

## Sabotajes más peligrosos (resumen rápido)

| Sabotaje | Archivo | Síntoma inmediato |
|----------|---------|-------------------|
| Cambiar puerto `3320` → `3306` | `01-database.md` | "Error de conexión" en todo el sistema |
| Cambiar `password_verify` por `==` | `02-auth-controller.md` | Nadie puede iniciar sesión |
| Eliminar clave `'rol'` en `$_SESSION` | `02-auth-controller.md` | Bucle infinito en el login |
| Cambiar `'activo'` → `'activos'` en query | `03-dashboard-controller.md` | Contador de trabajadores = 0 |
| Invertir lógica del toggle de estado | `04-trabajador-controller.md` | Activar desactiva y viceversa |
| Eliminar `WHERE idLote = :idLote` | `11-model-lote.md` | Se actualizan TODOS los lotes |
| Cambiar `'pendiente'` → `'confirmado'` en INSERT | `12-model-actividad.md` | Actividades saltan la revisión |
| Eliminar `beginTransaction()` / `commit()` | `13-model-pago.md` | Pagos incompletos sin rollback |
| Eliminar verificación de sesión en header | `15-header.md` | Acceso sin autenticación a todo el sistema |
