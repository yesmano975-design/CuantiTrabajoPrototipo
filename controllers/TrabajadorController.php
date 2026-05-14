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

// -- Verificación de sesión y rol ------------------------------
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}

class TrabajadorController
{
    private $trabajadorModel;
    private $db;

    public function __construct()
    {
        $database                = new Database();
        $this->db                = $database->conectar();
        $this->trabajadorModel   = new Trabajador($this->db);
    }

    // --------------------------------------------------------
    // INDEX — carga datos y renderiza la vista
    // --------------------------------------------------------
    public function index()
    {
        $trabajadores = $this->trabajadorModel->obtenerTodosConCargo();
        $cargos       = $this->trabajadorModel->obtenerCargos();

        // Si la tabla Cargo está vacía, insertar los 4 cargos base automáticamente
        if (empty($cargos)) {
            $cargosBase = [
                [1, 'Tractorista', 'Operador de maquinaria agrícola y tractores'],
                [2, 'Abonador',    'Aplicación de abonos y fertilizantes en campo'],
                [3, 'Fumigador',   'Aplicación de pesticidas y control fitosanitario'],
                [4, 'Regador',     'Gestión y operación de sistemas de riego'],
            ];
            $stmtInsert = $this->db->prepare(
                "INSERT IGNORE INTO Cargo (idCargo, nombre, descripcion) VALUES (?, ?, ?)"
            );
            foreach ($cargosBase as $c) {
                $stmtInsert->execute($c);
            }
            $cargos = $this->trabajadorModel->obtenerCargos();
        }

        $titulo = "Gestión de Trabajadores";
        require_once __DIR__ . '/../views/Layouts/header.php';
        require_once __DIR__ . '/../views/Layouts/sidebar.php';
        require_once __DIR__ . '/../views/dashboard/trabajadores.php';
        require_once __DIR__ . '/../views/Layouts/footer.php';
    }

    // --------------------------------------------------------
    // CREAR trabajador
    // Campos: nombre, documento, correo, telefono, idCargo
    // --------------------------------------------------------
    public function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: TrabajadorController.php");
            exit;
        }

        $nombre    = trim($_POST['nombre']    ?? '');
        $documento = trim($_POST['documento'] ?? '');
        $correo    = trim($_POST['correo']    ?? '');
        $telefono  = trim($_POST['telefono']  ?? '');
        $idCargo   = intval($_POST['idCargo'] ?? 0);

        if (empty($nombre) || empty($documento) || empty($idCargo)) {
            $this->setAlert('warning', 'Campos incompletos', 'Nombre, documento y cargo son obligatorios');
            header("Location: TrabajadorController.php");
            exit;
        }

        // Validar cargos permitidos (IDs 1-4 según los inserts del SQL)
        if ($idCargo < 1 || $idCargo > 4) {
            $this->setAlert('error', 'Cargo inválido', 'Selecciona un cargo válido');
            header("Location: TrabajadorController.php");
            exit;
        }

        if ($this->trabajadorModel->existeDocumento($documento)) {
            $this->setAlert('error', 'Documento existente', 'Ya existe un trabajador con ese documento');
            header("Location: TrabajadorController.php");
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

        header("Location: TrabajadorController.php");
        exit;
    }

    // --------------------------------------------------------
    // EDITAR trabajador
    // Campos: idTrabajador, nombre, documento, correo, telefono, idCargo
    // --------------------------------------------------------
    public function editar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: TrabajadorController.php");
            exit;
        }

        $idTrabajador = intval($_POST['idTrabajador'] ?? 0);

        if (!$idTrabajador) {
            $this->setAlert('error', 'Error', 'ID de trabajador no proporcionado');
            header("Location: TrabajadorController.php");
            exit;
        }

        $idCargo = intval($_POST['idCargo'] ?? 0);

        if ($idCargo < 1 || $idCargo > 4) {
            $this->setAlert('error', 'Cargo inválido', 'Selecciona un cargo válido');
            header("Location: TrabajadorController.php");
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
            header("Location: TrabajadorController.php");
            exit;
        }

        $resultado = $this->trabajadorModel->actualizar($idTrabajador, $datos);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', 'Trabajador actualizado correctamente');
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: TrabajadorController.php");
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
            header("Location: TrabajadorController.php");
            exit;
        }

        $nuevoEstado = ($estadoActual === 'activo') ? 'inactivo' : 'activo';
        $resultado   = $this->trabajadorModel->cambiarEstado($idTrabajador, $nuevoEstado);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', "Trabajador {$nuevoEstado} correctamente");
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: TrabajadorController.php");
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
$controller = new TrabajadorController();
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
