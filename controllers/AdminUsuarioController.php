<?php
// ============================================================
//  CuantiTrabajo — Controlador de Gestión de Usuarios (Admin)
//  Archivo: controllers/AdminUsuarioController.php
//  Descripción: CRUD de usuarios desde el panel de administrador.
//  Acciones: crear | editar | toggleEstado
// ============================================================

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

// ── Verificación de sesión y rol ──────────────────────────────
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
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

    // --------------------------------------------------------
    // CREAR usuario desde el panel admin
    // Campos: nombre, email, password, rol
    // --------------------------------------------------------
    public function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/admin.php");
            exit;
        }

        $nombre   = trim($_POST['nombre']   ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');
        $idRol = intval($_POST['idRol'] ?? 0);

        if (empty($nombre) || empty($email) || empty($password) || !$idRol) {
            $this->setAlert('warning', 'Campos incompletos', 'Completa todos los campos obligatorios');
            header("Location: ../views/dashboard/usuarios.php");
            exit;
        }

        if ($this->usuarioModel->existeCorreo($email)) {
            $this->setAlert('error', 'Correo existente', 'Este correo ya está registrado');
            header("Location: ../views/dashboard/usuarios.php");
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

        header("Location: ../views/dashboard/usuarios.php");
        exit;
    }

    // --------------------------------------------------------
    // EDITAR usuario (nombre, rol y contraseña opcional)
    // --------------------------------------------------------
    public function editar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/admin.php");
            exit;
        }

        $idUsuario = $_POST['idUsuario'] ?? null;

        if (!$idUsuario) {
            $this->setAlert('error', 'Error', 'ID de usuario no proporcionado');
            header("Location: ../views/dashboard/admin.php");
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

        header("Location: ../views/dashboard/usuarios.php");
        exit;
    }

    // --------------------------------------------------------
    // ACTIVAR / DESACTIVAR usuario
    // Parámetros GET: id, estado (valor actual: 1 activo / 0 inactivo)
    // --------------------------------------------------------
    public function toggleEstado()
    {
        $idUsuario   = $_GET['id']     ?? null;
        $estadoActual = $_GET['estado'] ?? null;

        if ($idUsuario === null || $estadoActual === null) {
            $this->setAlert('error', 'Error', 'Parámetros no válidos');
            header("Location: ../views/dashboard/admin.php");
            exit;
        }

        $nuevoEstado = ($estadoActual === 'activo') ? 'inactivo' : 'activo';
        $resultado   = $this->usuarioModel->cambiarEstado($idUsuario, $nuevoEstado);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', "Usuario {$nuevoEstado} correctamente");
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: ../views/dashboard/usuarios.php");
        exit;
    }

    // ── Helper de alertas ─────────────────────────────────────
    private function setAlert($icon, $title, $text)
    {
        $_SESSION['alert'] = [
            'icon'  => $icon,
            'title' => $title,
            'text'  => $text
        ];
    }
}

// ── Instanciar y rutear ───────────────────────────────────────
$controller = new AdminUsuarioController();
$accion     = $_GET['accion'] ?? '';

switch ($accion) {
    case 'crear':
        $controller->crear();
        break;
    case 'editar':
        $controller->editar();
        break;
    case 'toggleEstado':
        $controller->toggleEstado();
        break;
    default:
        header("Location: ../views/dashboard/admin.php");
        exit;
}
?>
