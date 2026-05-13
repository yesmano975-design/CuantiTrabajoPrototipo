<?php
// ============================================================
//  CuantiTrabajo — Controlador de Autenticación
//  Archivo: controllers/AuthController.php
//  Descripción: Login y logout del sistema.
//  Roles válidos: 'administrador', 'secretaria'
// ============================================================

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

class AuthController
{
    // --------------------------------------------------------
    // LOGIN
    // --------------------------------------------------------
    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/usuarios/login.php");
            exit;
        }

        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        // Validar campos vacíos
        if (empty($email) || empty($password)) {
            $_SESSION['alert'] = [
                'icon'  => 'warning',
                'title' => 'Campos incompletos',
                'text'  => 'Debes ingresar correo y contraseña'
            ];
            header("Location: ../views/usuarios/login.php");
            exit;
        }

        // Validar formato del correo
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Correo inválido',
                'text'  => 'Ingresa un correo electrónico válido'
            ];
            header("Location: ../views/usuarios/login.php");
            exit;
        }

        // Conectar y buscar usuario
        $database     = new Database();
        $db           = $database->conectar();
        $usuarioModel = new Usuario($db);
        $usuario      = $usuarioModel->obtenerPorEmail($email);

        // Verificar existencia
        if (!$usuario) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Usuario no encontrado',
                'text'  => 'El correo no está registrado o la cuenta está inactiva'
            ];
            header("Location: ../views/usuarios/login.php");
            exit;
        }

        // Verificar contraseña
        if (!password_verify($password, $usuario['password'])) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Contraseña incorrecta',
                'text'  => 'Verifica tus credenciales e inténtalo de nuevo'
            ];
            header("Location: ../views/usuarios/login.php");
            exit;
        }

        // Regenerar sesión por seguridad
        session_regenerate_id(true);

        // Guardar datos de sesión
        $_SESSION['usuario'] = [
            'idUsuario' => $usuario['idUsuario'],
            'nombre'    => $usuario['nombre'],
            'email'     => $usuario['email'],
            'rol'       => $usuario['nombreRol']  // viene del JOIN con Rol
        ];

        // Redirigir según el rol
        switch ($usuario['nombreRol']) {
            case 'administrador':
                header("Location: ../views/dashboard/admin.php");
                exit;

            case 'secretaria':
                header("Location: ../views/dashboard/admin.php");
                exit;

            default:
                $_SESSION['alert'] = [
                    'icon'  => 'error',
                    'title' => 'Rol no válido',
                    'text'  => 'No se pudo determinar el acceso del usuario'
                ];
                header("Location: ../views/usuarios/login.php");
                exit;
        }
    }

    // --------------------------------------------------------
    // LOGOUT
    // --------------------------------------------------------
    public function logout()
    {
        session_unset();
        session_destroy();
        header("Location: ../views/usuarios/login.php");
        exit;
    }
}

// ── Instanciar y ejecutar ──
$controller = new AuthController();
$accion     = $_GET['accion'] ?? 'login';

if ($accion === 'logout') {
    $controller->logout();
} else {
    $controller->login();
}
?>
