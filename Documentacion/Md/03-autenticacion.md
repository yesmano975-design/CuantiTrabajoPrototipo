# 03 — Autenticación

## Flujo de login

```
1. Usuario abre:  /views/usuarios/login.php
2. Envía POST a:  /controllers/AuthController.php
3. AuthController::login()
   ├─ Valida campos vacíos
   ├─ Valida formato de email (filter_var)
   ├─ Usuario::obtenerPorEmail($email)
   │     └─ SELECT ... JOIN Rol WHERE email = ? AND estado = 'activo'
   ├─ password_verify($password, $hash)
   ├─ session_regenerate_id(true)   ← seguridad: previene session fixation
   ├─ $_SESSION['usuario'] = {idUsuario, nombre, email, rol}
   └─ header(Location: DashboardController.php)
```

## Datos de sesión

```php
$_SESSION['usuario'] = [
    'idUsuario' => 1,
    'nombre'    => 'Administrador',
    'email'     => 'admin@cuantitrabajo.com',
    'rol'       => 'administrador'   // viene del JOIN con tabla Rol
];
```

## Logout

```
GET /controllers/AuthController.php?accion=logout
  └─ session_unset()
  └─ session_destroy()
  └─ header(Location: /views/usuarios/login.php)
```

## Seguridad de contraseñas

- Almacenamiento: `password_hash($password, PASSWORD_DEFAULT)` → bcrypt
- Verificación: `password_verify($input, $hash)` — nunca comparación de texto plano
- Longitud mínima en registro: 6 caracteres

## Registro público

`UsuarioController::registrar()` permite auto-registro con rol fijo `secretaria` (idRol=2). Solo el administrador puede crear cuentas con rol `administrador` desde el panel de usuarios.

## Protección de controladores

Los controladores con acceso compartido usan `in_array()`:

```php
$rolesPermitidos = ['administrador', 'secretaria'];
if (!isset($_SESSION['usuario']) || !in_array($_SESSION['usuario']['rol'], $rolesPermitidos)) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}
```

Los exclusivos del administrador siguen con comparación directa:

```php
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}
```

| Controlador | Roles permitidos |
|-------------|-----------------|
| `DashboardController` | administrador, secretaria |
| `TrabajadorController` | administrador, secretaria |
| `LoteController` | administrador, secretaria |
| `ActividadController` (actividades) | administrador, secretaria |
| `ActividadController` (tarifas) | solo administrador |
| `PagoController` | administrador, secretaria |
| `AdminUsuarioController` | solo administrador |

El `header.php` también verifica sesión activa como segunda capa:

```php
if (!isset($_SESSION['usuario'])) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}
```
