# 03 — Autenticacion y Sesiones

## Login

**Vista:** `views/usuarios/login.php`
**Controlador:** `controllers/AuthController.php` — metodo `login()`
**Modelo:** `models/Usuario.php` — metodo `obtenerPorEmail()`

### Flujo paso a paso

1. El usuario ingresa email y contrasena en `login.php`
2. El formulario hace POST a `controllers/AuthController.php`
3. `AuthController::login()` valida que los campos no esten vacios
4. Llama a `Usuario::obtenerPorEmail($email)` que ejecuta:
   ```sql
   SELECT u.*, r.nombre AS nombreRol
   FROM Usuario u
   LEFT JOIN Rol r ON u.idRol = r.idRol
   WHERE u.email = :email AND u.estado = 'activo'
   ```
5. Si no encuentra el usuario → alerta de error, redirige al login
6. Verifica la contrasena con `password_verify($password, $usuario['password'])`
7. Si es correcta → `session_regenerate_id(true)` por seguridad
8. Guarda en `$_SESSION['usuario']`:
   ```php
   [
     'idUsuario' => ...,
     'nombre'    => ...,
     'email'     => ...,
     'rol'       => 'administrador' // o 'secretaria'
   ]
   ```
9. Redirige segun el rol:
   - administrador → `views/dashboard/admin.php`
   - secretaria → `views/dashboard/admin.php` (mismo dashboard por ahora)

## Logout

**Controlador:** `controllers/AuthController.php` — metodo `logout()`

Simplemente hace:
```php
session_unset();
session_destroy();
header("Location: ../views/usuarios/login.php");
```

El enlace en el sidebar apunta a:
`controllers/AuthController.php?accion=logout`

## Proteccion de paginas

Cada vista del dashboard verifica la sesion al inicio:
```php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../usuarios/login.php");
    exit;
}
```

Si no hay sesion activa o el rol no es administrador, redirige al login.

## Registro de nuevos usuarios

**Vista:** `views/usuarios/registre.php`
**Controlador:** `controllers/UsuarioController.php`
**Modelo:** `models/Usuario.php` — metodo `registrar()`

- El registro publico siempre asigna `idRol = 2` (secretaria)
- La contrasena se hashea con `password_hash($password, PASSWORD_DEFAULT)`
- Solo el admin puede crear cuentas de administrador desde `views/dashboard/usuarios.php`

## Roles disponibles

| idRol | nombre | Acceso |
|---|---|---|
| 1 | administrador | Todo el sistema |
| 2 | secretaria | Dashboard (acceso limitado en desarrollo) |
