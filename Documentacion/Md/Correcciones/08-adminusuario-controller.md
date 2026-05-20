# Correcciones — AdminUsuarioController.php
**Ruta:** `controllers/AdminUsuarioController.php`

## Código crítico completo

```php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

// Solo administrador puede gestionar usuarios
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}

class AdminUsuarioController
{
    private $usuarioModel;

    public function __construct()
    {
        $database           = new Database();
        $db                 = $database->conectar();
        $this->usuarioModel = new Usuario($db);
    }

    public function index()
    {
        $usuarios    = $this->usuarioModel->obtenerTodos();
        $roles       = $this->usuarioModel->obtenerRoles();
        $admins      = array_filter($usuarios, fn($u) => $u['nombreRol'] === 'administrador');
        $secretarias = array_filter($usuarios, fn($u) => $u['nombreRol'] === 'secretaria');
        $activos     = array_filter($usuarios, fn($u) => $u['estado'] === 'activo');
        $titulo      = "Usuarios del Sistema";

        require_once __DIR__ . '/../views/Layouts/header.php';
        require_once __DIR__ . '/../views/Layouts/sidebar.php';
        require_once __DIR__ . '/../views/dashboard/usuarios.php';
        require_once __DIR__ . '/../views/Layouts/footer.php';
    }

    public function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: AdminUsuarioController.php");
            exit;
        }

        $nombre   = trim($_POST['nombre']   ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');
        $idRol    = intval($_POST['idRol']  ?? 0);

        if (empty($nombre) || empty($email) || empty($password) || !$idRol) {
            $this->setAlert('warning', 'Campos incompletos', 'Completa todos los campos obligatorios');
            header("Location: AdminUsuarioController.php");
            exit;
        }

        if ($this->usuarioModel->existeCorreo($email)) {
            $this->setAlert('error', 'Correo existente', 'Este correo ya está registrado');
            header("Location: AdminUsuarioController.php");
            exit;
        }

        $datos = [
            'nombre'   => $nombre,
            'apellido' => trim($_POST['apellido'] ?? ''),
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'telefono' => trim($_POST['telefono'] ?? ''),
            'idRol'    => $idRol
        ];

        $resultado = $this->usuarioModel->registrar($datos);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', 'Usuario creado correctamente');
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: AdminUsuarioController.php");
        exit;
    }

    public function editar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: AdminUsuarioController.php");
            exit;
        }

        $idUsuario = $_POST['idUsuario'] ?? null;

        if (!$idUsuario) {
            $this->setAlert('error', 'Error', 'ID de usuario no proporcionado');
            header("Location: AdminUsuarioController.php");
            exit;
        }

        $datos = [
            'nombre'   => trim($_POST['nombre']   ?? ''),
            'apellido' => trim($_POST['apellido'] ?? ''),
            'telefono' => trim($_POST['telefono'] ?? ''),
            'idRol'    => intval($_POST['idRol']  ?? 0)
        ];

        if (!empty($_POST['password'])) {
            $datos['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }

        $resultado = $this->usuarioModel->actualizar($idUsuario, $datos);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', 'Usuario actualizado correctamente');
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: AdminUsuarioController.php");
        exit;
    }

    public function toggleEstado()
    {
        $idUsuario    = $_GET['id']     ?? null;
        $estadoActual = $_GET['estado'] ?? null;

        if ($idUsuario === null || $estadoActual === null) {
            $this->setAlert('error', 'Error', 'Parámetros no válidos');
            header("Location: AdminUsuarioController.php");
            exit;
        }

        $nuevoEstado = ($estadoActual === 'activo') ? 'inactivo' : 'activo';
        $resultado   = $this->usuarioModel->cambiarEstado($idUsuario, $nuevoEstado);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', "Usuario {$nuevoEstado} correctamente");
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: AdminUsuarioController.php");
        exit;
    }

    private function setAlert($icon, $title, $text)
    {
        $_SESSION['alert'] = [
            'icon'  => $icon,
            'title' => $title,
            'text'  => $text
        ];
    }
}

$controller = new AdminUsuarioController();
$accion     = $_GET['accion'] ?? 'index';

switch ($accion) {
    case 'index':        $controller->index();        break;
    case 'crear':        $controller->crear();        break;
    case 'editar':       $controller->editar();       break;
    case 'toggleEstado': $controller->toggleEstado(); break;
    default:             $controller->index();        break;
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar la verificación de rol de `!==` a `===`
**Síntoma:** Solo los administradores son redirigidos al login; las secretarias pueden acceder a la gestión de usuarios (acceso no autorizado).

**Código dañado:**
```php
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] === 'administrador') {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}
```

**Código correcto:**
```php
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}
```

---

### Sabotaje 2: Eliminar `password_hash()` al crear usuario
**Síntoma:** La contraseña se guarda en texto plano en la base de datos. El usuario puede iniciar sesión pero es un fallo de seguridad grave. Además, `password_verify()` en el login fallará porque espera un hash.

**Código dañado:**
```php
$datos = [
    'nombre'   => $nombre,
    'email'    => $email,
    'password' => $password,   // Sin hash
    'idRol'    => $idRol
];
```

**Código correcto:**
```php
$datos = [
    'nombre'   => $nombre,
    'email'    => $email,
    'password' => password_hash($password, PASSWORD_DEFAULT),
    'idRol'    => $idRol
];
```

---

### Sabotaje 3: Eliminar la verificación de correo duplicado
**Síntoma:** Se pueden crear dos usuarios con el mismo correo electrónico, lo que rompe el login (siempre encontrará el primero).

**Código dañado:**
```php
// if ($this->usuarioModel->existeCorreo($email)) { ... }  ← BLOQUE ELIMINADO

$datos = [
    'nombre' => $nombre,
```

**Código correcto:**
```php
if ($this->usuarioModel->existeCorreo($email)) {
    $this->setAlert('error', 'Correo existente', 'Este correo ya está registrado');
    header("Location: AdminUsuarioController.php");
    exit;
}
```

---

### Sabotaje 4: Cambiar la lógica del toggle de estado (invertir valores)
**Síntoma:** Al activar un usuario se desactiva, y al desactivarlo se activa — comportamiento completamente invertido.

**Código dañado:**
```php
$nuevoEstado = ($estadoActual === 'activo') ? 'activo' : 'inactivo';
```

**Código correcto:**
```php
$nuevoEstado = ($estadoActual === 'activo') ? 'inactivo' : 'activo';
```

---

### Sabotaje 5: Eliminar `password_hash()` al editar contraseña
**Síntoma:** Si el administrador cambia la contraseña de un usuario, se guarda en texto plano. El usuario no podrá iniciar sesión porque `password_verify()` fallará.

**Código dañado:**
```php
if (!empty($_POST['password'])) {
    $datos['password'] = $_POST['password'];   // Sin hash
}
```

**Código correcto:**
```php
if (!empty($_POST['password'])) {
    $datos['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
}
```
