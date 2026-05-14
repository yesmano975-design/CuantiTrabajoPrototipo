<?php
// ============================================================
//  CuantiTrabajo — Controlador de Registro de Usuarios
//  Archivo: controllers/UsuarioController.php
//  Descripción: Registro de nuevos usuarios (secretaria).
//  Campos recibidos del formulario: nombre, email, password
// ============================================================

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

class UsuarioController
{
    public function registrar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/registre.php");
            exit;
        }

        // Recoger campos del formulario (coinciden con registre.php)
        $nombre   = trim($_POST['nombre']   ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        // El rol por defecto para el auto-registro es 'secretaria'.
        // Solo el administrador puede crear cuentas de 'administrador'.
        $rol = 'secretaria';

        // -- Validaciones --------------------------------------

        if (empty($nombre) || empty($email) || empty($password)) {
            $_SESSION['alert'] = [
                'icon'  => 'warning',
                'title' => 'Campos incompletos',
                'text'  => 'Debes completar todos los campos'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/registre.php");
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Correo inválido',
                'text'  => 'Ingresa un correo electrónico válido'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/registre.php");
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['alert'] = [
                'icon'  => 'warning',
                'title' => 'Contraseña muy corta',
                'text'  => 'La contraseña debe tener al menos 6 caracteres'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/registre.php");
            exit;
        }

        // -- Conectar y verificar si el correo ya existe --------

        $database     = new Database();
        $db           = $database->conectar();
        $usuarioModel = new Usuario($db);

        if ($usuarioModel->existeCorreo($email)) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Correo ya registrado',
                'text'  => 'Este correo ya tiene una cuenta en el sistema'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/registre.php");
            exit;
        }

        // -- Registrar ------------------------------------------

        $datos = [
            'nombre'   => $nombre,
            'apellido' => '',
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'idRol'    => 2   // secretaria por defecto
        ];

        $resultado = $usuarioModel->registrar($datos);

        if ($resultado === true) {
            $_SESSION['alert'] = [
                'icon'     => 'success',
                'title'    => 'Registro exitoso',
                'text'     => 'Tu cuenta fue creada. Ya puedes iniciar sesión.',
                'redirect' => 'login.php'
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/registre.php");
            exit;

        } else {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Error al registrar',
                'text'  => $resultado
            ];
            header("Location: /CuantiTrabajoPrototipo/views/usuarios/registre.php");
            exit;
        }
    }
}

// -- Instanciar y ejecutar --
$controller = new UsuarioController();
$controller->registrar();
?>
