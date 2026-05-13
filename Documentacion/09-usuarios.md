# 09 — Administracion de Usuarios del Sistema

Gestion de las cuentas que acceden al sistema (administradores y secretarias).

## Archivos involucrados

| Archivo | Rol |
|---|---|
| `views/dashboard/usuarios.php` | Vista con tabla, modales y tarjetas |
| `controllers/AdminUsuarioController.php` | CRUD desde el panel admin |
| `controllers/UsuarioController.php` | Registro publico (secretaria) |
| `models/Usuario.php` | Consultas SQL a `Usuario` y `Rol` |

## Diferencia entre los dos controladores

| Controlador | Quien lo usa | Que hace |
|---|---|---|
| `UsuarioController` | Cualquier persona en `registre.php` | Crea cuenta de secretaria (idRol=2) |
| `AdminUsuarioController` | Solo el admin desde el dashboard | CRUD completo con seleccion de rol |

## Crear usuario (desde el admin)

1. Admin hace clic en **"+ Agregar Usuario"**
2. Modal con campos: Nombre, Apellido, Correo, Telefono, Contrasena, Rol
3. El select de Rol carga desde `Usuario::obtenerRoles()`:
   ```sql
   SELECT idRol, nombre FROM Rol ORDER BY nombre ASC
   ```
4. POST a `AdminUsuarioController.php?accion=crear`
5. Verifica que el correo no exista
6. Hashea la contrasena: `password_hash($password, PASSWORD_DEFAULT)`
7. Llama a `Usuario::registrar($datos)`:
   ```sql
   INSERT INTO Usuario (nombre, apellido, email, password, telefono, estado, idRol)
   VALUES (..., 'activo', :idRol)
   ```

## Editar usuario

- Boton de lapiz abre modal pre-cargado
- El correo es de solo lectura (no se puede cambiar)
- La contrasena es opcional — si se deja vacia no se actualiza
- POST a `AdminUsuarioController.php?accion=editar`

## Activar / Desactivar usuario

- GET a `AdminUsuarioController.php?accion=toggleEstado&id=X&estado=activo/inactivo`
- Cambia el campo `estado` en la tabla `Usuario`

## Tarjetas de resumen

La vista calcula en PHP:
```php
$admins      = array_filter($usuarios, fn($u) => $u['nombreRol'] === 'administrador');
$secretarias = array_filter($usuarios, fn($u) => $u['nombreRol'] === 'secretaria');
$activos     = array_filter($usuarios, fn($u) => $u['estado'] === 'activo');
```

## Filtros en la tabla

- **Buscador de texto**: filtra por nombre o correo en tiempo real
- **Filtro por rol**: muestra solo administradores o solo secretarias

## Metodos del modelo

| Metodo | Descripcion |
|---|---|
| `registrar($datos)` | INSERT nuevo usuario |
| `actualizar($id, $datos)` | UPDATE datos (contrasena opcional) |
| `cambiarEstado($id, $estado)` | UPDATE estado activo/inactivo |
| `obtenerTodos()` | SELECT con JOIN a Rol |
| `obtenerPorEmail($email)` | SELECT para login (con JOIN a Rol) |
| `obtenerPorId($id)` | SELECT un usuario |
| `obtenerRoles()` | SELECT todos los roles |
| `existeCorreo($email)` | Verifica duplicados |
