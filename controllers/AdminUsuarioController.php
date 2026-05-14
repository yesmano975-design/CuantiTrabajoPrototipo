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

// -- Verificación de sesión y rol ------------------------------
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

    // --------------------------------------------------------
    // INDEX — carga datos y renderiza la vista de usuarios
    // --------------------------------------------------------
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

    // --------------------------------------------------------
    // CREAR usuario desde el panel admin
    // Campos: nombre, email, password, rol
    // --------------------------------------------------------
    public function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: AdminUsuarioController.php");
            exit;
        }

        $nombre   = trim($_POST['nombre']   ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');
        $idRol = intval($_POST['idRol'] ?? 0);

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

    // --------------------------------------------------------
    // EDITAR usuario (nombre, rol y contraseña opcional)
    // --------------------------------------------------------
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

    // -- Helper de alertas -------------------------------------
    private function setAlert($icon, $title, $text)
    {
        $_SESSION['alert'] = [
            'icon'  => $icon,
            'title' => $title,
            'text'  => $text
        ];
    }
}

// -- Instanciar y rutear ---------------------------------------
$controller = new AdminUsuarioController();
$accion     = $_GET['accion'] ?? 'index';

switch ($accion) {
    case 'index':
        $controller->index();
        break;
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
        $controller->index();
        break;
}
?>
