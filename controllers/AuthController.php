<?php
// ============================================================
//  CuantiTrabajo ? Controlador de Autenticaci�n
//  Archivo: controllers/AuthController.php
//  Descripci�n: Login y logout del sistema.
//  Roles v�lidos: 'administrador', 'secretaria'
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
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
            exit;
        }

        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        // Validar campos vac�os
        if (empty($email) || empty($password)) {
            $_SESSION['alert'] = [
                'icon'  => 'warning',
                'title' => 'Campos incompletos',
                'text'  => 'Debes ingresar correo y contrase�a'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
            exit;
        }

        // Validar formato del correo
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Correo inv�lido',
                'text'  => 'Ingresa un correo electr�nico v�lido'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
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
                'text'  => 'El correo no est� registrado o la cuenta est� inactiva'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
            exit;
        }

        // Verificar contrase�a
        if (!password_verify($password, $usuario['password'])) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Contrase�a incorrecta',
                'text'  => 'Verifica tus credenciales e int�ntalo de nuevo'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
            exit;
        }

        // Regenerar sesi�n por seguridad
        session_regenerate_id(true);

        // Guardar datos de sesi�n
        $_SESSION['usuario'] = [
            'idUsuario' => $usuario['idUsuario'],
            'nombre'    => $usuario['nombre'],
            'email'     => $usuario['email'],
            'rol'       => $usuario['nombreRol']  // viene del JOIN con Rol
        ];

        // Redirigir seg�n el rol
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
                    'title' => 'Rol no v�lido',
                    'text'  => 'No se pudo determinar el acceso del usuario'
                ];
                header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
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
        header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
        exit;
    }
}

// -- Instanciar y ejecutar --
$controller = new AuthController();
$accion     = $_GET['accion'] ?? 'login';

if ($accion === 'logout') {
    $controller->logout();
} else {
    $controller->login();
}
?>
