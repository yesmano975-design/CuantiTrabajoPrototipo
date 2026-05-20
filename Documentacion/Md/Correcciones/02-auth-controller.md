# Correcciones — AuthController.php
**Ruta:** `controllers/AuthController.php`

## Código crítico completo

```php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

class AuthController
{
    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
            exit;
        }

        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($email) || empty($password)) {
            $_SESSION['alert'] = [
                'icon'  => 'warning',
                'title' => 'Campos incompletos',
                'text'  => 'Debes ingresar correo y contraseña'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Correo inválido',
                'text'  => 'Ingresa un correo electrónico válido'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
            exit;
        }

        $database     = new Database();
        $db           = $database->conectar();
        $usuarioModel = new Usuario($db);
        $usuario      = $usuarioModel->obtenerPorEmail($email);

        if (!$usuario) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Usuario no encontrado',
                'text'  => 'El correo no está registrado o la cuenta está inactiva'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
            exit;
        }

        if (!password_verify($password, $usuario['password'])) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Contraseña incorrecta',
                'text'  => 'Verifica tus credenciales e inténtalo de nuevo'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
            exit;
        }

        session_regenerate_id(true);

        $_SESSION['usuario'] = [
            'idUsuario' => $usuario['idUsuario'],
            'nombre'    => $usuario['nombre'],
            'email'     => $usuario['email'],
            'rol'       => $usuario['nombreRol']   // viene del JOIN con tabla Rol
        ];

        switch ($usuario['nombreRol']) {
            case 'administrador':
                header("Location: /CuantiTrabajoPrototipo/controllers/DashboardController.php");
                exit;
            case 'secretaria':
                header("Location: /CuantiTrabajoPrototipo/controllers/DashboardController.php");
                exit;
            default:
                $_SESSION['alert'] = [
                    'icon'  => 'error',
                    'title' => 'Rol no válido',
                    'text'  => 'No se pudo determinar el acceso del usuario'
                ];
                header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
                exit;
        }
    }

    public function logout()
    {
        session_unset();
        session_destroy();
        header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
        exit;
    }
}

$controller = new AuthController();
$accion     = $_GET['accion'] ?? 'login';

if ($accion === 'logout') {
    $controller->logout();
} else {
    $controller->login();
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar `password_verify` por comparación directa
**Síntoma:** Nadie puede iniciar sesión aunque la contraseña sea correcta (o peor: cualquier contraseña funciona si se usa `==`).

**Código dañado:**
```php
if ($password !== $usuario['password']) {
```

**Código correcto:**
```php
if (!password_verify($password, $usuario['password'])) {
```

---

### Sabotaje 2: Eliminar `session_regenerate_id(true)`
**Síntoma:** El sistema funciona pero queda vulnerable a ataques de fijación de sesión (no visible para el usuario, pero es un fallo de seguridad grave).

**Código dañado:**
```php
// session_regenerate_id(true);  ← LÍNEA ELIMINADA
$_SESSION['usuario'] = [ ... ];
```

**Código correcto:**
```php
session_regenerate_id(true);
$_SESSION['usuario'] = [ ... ];
```

---

### Sabotaje 3: Cambiar la clave `'rol'` en `$_SESSION['usuario']`
**Síntoma:** Todos los controladores redirigen al login porque `$_SESSION['usuario']['rol']` no existe. El usuario ve la pantalla de login en bucle.

**Código dañado:**
```php
$_SESSION['usuario'] = [
    'idUsuario' => $usuario['idUsuario'],
    'nombre'    => $usuario['nombre'],
    'email'     => $usuario['email'],
    'role'      => $usuario['nombreRol']   // 'role' en lugar de 'rol'
];
```

**Código correcto:**
```php
$_SESSION['usuario'] = [
    'idUsuario' => $usuario['idUsuario'],
    'nombre'    => $usuario['nombre'],
    'email'     => $usuario['email'],
    'rol'       => $usuario['nombreRol']
];
```

---

### Sabotaje 4: Cambiar `'nombreRol'` por `'rol'` en el switch
**Síntoma:** Todos los usuarios van al caso `default` y son redirigidos al login con "Rol no válido", aunque sus credenciales sean correctas.

**Código dañado:**
```php
switch ($usuario['rol']) {   // 'rol' no existe en el array $usuario de la BD
    case 'administrador': ...
```

**Código correcto:**
```php
switch ($usuario['nombreRol']) {   // 'nombreRol' viene del JOIN con tabla Rol
    case 'administrador': ...
```

---

### Sabotaje 5: Eliminar el `exit` después de cada `header()`
**Síntoma:** El código continúa ejecutándose después del redirect, causando errores fatales o comportamiento impredecible (doble ejecución, headers ya enviados).

**Código dañado:**
```php
header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
// exit;  ← ELIMINADO
```

**Código correcto:**
```php
header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
exit;
```

---

### Sabotaje 6: Eliminar `session_unset()` o `session_destroy()` en logout
**Síntoma:** Al cerrar sesión, el usuario es redirigido al login pero puede volver al dashboard con el botón "atrás" del navegador porque la sesión sigue activa.

**Código dañado:**
```php
public function logout()
{
    // session_unset();    ← ELIMINADO
    session_destroy();
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}
```

**Código correcto:**
```php
public function logout()
{
    session_unset();
    session_destroy();
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}
```
