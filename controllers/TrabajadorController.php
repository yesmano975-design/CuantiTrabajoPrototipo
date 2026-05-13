<?php
// ============================================================
//  CuantiTrabajo — Controlador de Gestión de Trabajadores
//  Archivo: controllers/TrabajadorController.php
//  Descripción: CRUD de trabajadores de campo.
//  Acciones: crear | editar | toggleEstado
//  Acceso: solo administrador
// ============================================================

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Trabajador.php';

// ── Verificación de sesión y rol ──────────────────────────────
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
    exit;
}

class TrabajadorController
{
    private $trabajadorModel;

    public function __construct()
    {
        $database                = new Database();
        $db                      = $database->conectar();
        $this->trabajadorModel   = new Trabajador($db);
    }

    // --------------------------------------------------------
    // CREAR trabajador
    // Campos: nombre, documento, correo, telefono, idCargo
    // --------------------------------------------------------
    public function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/trabajadores.php");
            exit;
        }

        $nombre    = trim($_POST['nombre']    ?? '');
        $documento = trim($_POST['documento'] ?? '');
        $correo    = trim($_POST['correo']    ?? '');
        $telefono  = trim($_POST['telefono']  ?? '');
        $idCargo   = intval($_POST['idCargo'] ?? 0);

        if (empty($nombre) || empty($documento) || empty($idCargo)) {
            $this->setAlert('warning', 'Campos incompletos', 'Nombre, documento y cargo son obligatorios');
            header("Location: ../views/dashboard/trabajadores.php");
            exit;
        }

        // Validar cargos permitidos (IDs 1-4 según los inserts del SQL)
        if ($idCargo < 1 || $idCargo > 4) {
            $this->setAlert('error', 'Cargo inválido', 'Selecciona un cargo válido');
            header("Location: ../views/dashboard/trabajadores.php");
            exit;
        }

        if ($this->trabajadorModel->existeDocumento($documento)) {
            $this->setAlert('error', 'Documento existente', 'Ya existe un trabajador con ese documento');
            header("Location: ../views/dashboard/trabajadores.php");
            exit;
        }

        $datos = [
            'nombre'    => $nombre,
            'documento' => $documento,
            'correo'    => $correo,
            'telefono'  => $telefono,
            'idCargo'   => $idCargo
        ];

        $resultado = $this->trabajadorModel->registrar($datos);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', 'Trabajador registrado correctamente');
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: ../views/dashboard/trabajadores.php");
        exit;
    }

    // --------------------------------------------------------
    // EDITAR trabajador
    // Campos: idTrabajador, nombre, documento, correo, telefono, idCargo
    // --------------------------------------------------------
    public function editar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/trabajadores.php");
            exit;
        }

        $idTrabajador = intval($_POST['idTrabajador'] ?? 0);

        if (!$idTrabajador) {
            $this->setAlert('error', 'Error', 'ID de trabajador no proporcionado');
            header("Location: ../views/dashboard/trabajadores.php");
            exit;
        }

        $idCargo = intval($_POST['idCargo'] ?? 0);

        if ($idCargo < 1 || $idCargo > 4) {
            $this->setAlert('error', 'Cargo inválido', 'Selecciona un cargo válido');
            header("Location: ../views/dashboard/trabajadores.php");
            exit;
        }

        $datos = [
            'nombre'    => trim($_POST['nombre']    ?? ''),
            'documento' => trim($_POST['documento'] ?? ''),
            'correo'    => trim($_POST['correo']    ?? ''),
            'telefono'  => trim($_POST['telefono']  ?? ''),
            'idCargo'   => $idCargo
        ];

        if (empty($datos['nombre']) || empty($datos['documento'])) {
            $this->setAlert('warning', 'Campos incompletos', 'Nombre y documento son obligatorios');
            header("Location: ../views/dashboard/trabajadores.php");
            exit;
        }

        $resultado = $this->trabajadorModel->actualizar($idTrabajador, $datos);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', 'Trabajador actualizado correctamente');
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: ../views/dashboard/trabajadores.php");
        exit;
    }

    // --------------------------------------------------------
    // ACTIVAR / DESACTIVAR trabajador
    // Parámetros GET: id, estado (valor actual: 'activo' / 'inactivo')
    // --------------------------------------------------------
    public function toggleEstado()
    {
        $idTrabajador = intval($_GET['id']     ?? 0);
        $estadoActual = $_GET['estado']        ?? '';

        if (!$idTrabajador || empty($estadoActual)) {
            $this->setAlert('error', 'Error', 'Parámetros no válidos');
            header("Location: ../views/dashboard/trabajadores.php");
            exit;
        }

        $nuevoEstado = ($estadoActual === 'activo') ? 'inactivo' : 'activo';
        $resultado   = $this->trabajadorModel->cambiarEstado($idTrabajador, $nuevoEstado);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', "Trabajador {$nuevoEstado} correctamente");
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: ../views/dashboard/trabajadores.php");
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
$controller = new TrabajadorController();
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
        header("Location: ../views/dashboard/trabajadores.php");
        exit;
}
?>
