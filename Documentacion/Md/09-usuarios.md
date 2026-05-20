# 09 — Usuarios del Sistema

## Controladores

Hay dos controladores para usuarios con propósitos distintos:

### AdminUsuarioController.php
Gestión desde el panel de administración. Acceso: solo `administrador`.

| Acción (`?accion=`) | Método | Descripción |
|---------------------|--------|-------------|
| `index` (default) | GET | Lista usuarios con rol, renderiza vista |
| `crear` | POST | Crea usuario con cualquier rol |
| `editar` | POST | Actualiza nombre, apellido, teléfono, rol, contraseña (opcional) |
| `toggleEstado` | GET | Alterna activo ↔ inactivo (`?id=X&estado=activo`) |

### UsuarioController.php
Registro público. Sin restricción de rol.

- **registrar()** — POST desde `views/usuarios/registre.php`. Siempre asigna `idRol = 2` (secretaria). Valida: campos no vacíos, email válido, contraseña mínimo 6 caracteres, email no duplicado.

## Modelo

`models/Usuario.php`

| Método | Descripción |
|--------|-------------|
| `existeCorreo($email)` | Verifica duplicado |
| `obtenerPorEmail($email)` | JOIN con Rol, solo usuarios `activo` (para login) |
| `registrar($datos)` | INSERT con estado `activo` |
| `obtenerTodos()` | JOIN con Rol, ORDER BY idUsuario DESC |
| `obtenerPorId($id)` | SELECT por ID |
| `obtenerRoles()` | Lista tabla Rol |
| `actualizar($id, $datos)` | UPDATE — contraseña solo si viene en `$datos` |
| `cambiarEstado($id, $estado)` | UPDATE estado |

## Roles

| idRol | Nombre | Módulos accesibles |
|-------|--------|--------------------|
| 1 | `administrador` | Dashboard, Trabajadores, Lotes, Actividades, Pagos, Tarifas, Usuarios |
| 2 | `secretaria` | Dashboard, Trabajadores, Lotes, Actividades, Pagos |

## Seguridad de contraseñas

- Al crear: `password_hash($password, PASSWORD_DEFAULT)` — bcrypt
- Al editar: si el campo `password` viene vacío en el POST, no se actualiza
- El email no se puede cambiar desde el panel de edición (campo readonly en la vista)

## Vista

`views/dashboard/usuarios.php` — variables inyectadas:

```php
$usuarios     // array con JOIN de rol
$roles        // array de roles disponibles
$admins       // filtrado: solo administradores
$secretarias  // filtrado: solo secretarias
$activos      // filtrado: solo activos
$titulo       // "Usuarios del Sistema"
```

La vista incluye:
- 3 tarjetas de resumen (admins, secretarias, activos)
- Tabla con buscador por texto y filtro por rol
- Modal de creación (con selector de rol)
- Modal de edición (email readonly, contraseña opcional)
- Botones de activar/desactivar con `confirm()` nativo
