<?php
// ============================================================
//  CuantiTrabajo — Controlador de Gestión de Lotes
//  Archivo: controllers/LoteController.php
//  Descripción: CRUD de lotes agrícolas.
//  Acciones: crear | editar | eliminar
//  Acceso: solo administrador
// ============================================================

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Lote.php';

// ── Verificación de sesión y rol ──────────────────────────────
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
    exit;
}

class LoteController
{
    private $loteModel;

    public function __construct()
    {
        $database        = new Database();
        $db              = $database->conectar();
        $this->loteModel = new Lote($db);
    }

    // --------------------------------------------------------
    // CREAR lote
    // Campos: nombre, ubicacion, referencia, tamanioHectareas
    // --------------------------------------------------------
    public function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        $nombre           = trim($_POST['nombre']           ?? '');
        $ubicacion        = trim($_POST['ubicacion']        ?? '');
        $referencia       = trim($_POST['referencia']       ?? '');
        $tamanioHectareas = trim($_POST['tamanioHectareas'] ?? '');

        if (empty($nombre) || empty($referencia)) {
            $this->setAlert('warning', 'Campos incompletos', 'El nombre y la referencia son obligatorios');
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        if (!is_numeric($tamanioHectareas) || $tamanioHectareas <= 0) {
            $this->setAlert('warning', 'Tamaño inválido', 'Ingresa un tamaño en hectáreas válido (mayor a 0)');
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        if ($this->loteModel->existeReferencia($referencia)) {
            $this->setAlert('error', 'Referencia duplicada', 'Ya existe un lote con esa referencia');
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        $datos = [
            'nombre'           => $nombre,
            'ubicacion'        => $ubicacion,
            'referencia'       => $referencia,
            'tamanioHectareas' => $tamanioHectareas
        ];

        $resultado = $this->loteModel->registrar($datos);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', 'Lote registrado correctamente');
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: ../views/dashboard/lotes.php");
        exit;
    }

    // --------------------------------------------------------
    // EDITAR lote
    // --------------------------------------------------------
    public function editar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        $idLote           = intval($_POST['idLote']           ?? 0);
        $nombre           = trim($_POST['nombre']             ?? '');
        $ubicacion        = trim($_POST['ubicacion']          ?? '');
        $referencia       = trim($_POST['referencia']         ?? '');
        $tamanioHectareas = trim($_POST['tamanioHectareas']   ?? '');

        if (!$idLote) {
            $this->setAlert('error', 'Error', 'ID de lote no proporcionado');
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        if (empty($nombre) || empty($referencia)) {
            $this->setAlert('warning', 'Campos incompletos', 'El nombre y la referencia son obligatorios');
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        if (!is_numeric($tamanioHectareas) || $tamanioHectareas <= 0) {
            $this->setAlert('warning', 'Tamaño inválido', 'Ingresa un tamaño en hectáreas válido (mayor a 0)');
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        if ($this->loteModel->existeReferencia($referencia, $idLote)) {
            $this->setAlert('error', 'Referencia duplicada', 'Ya existe otro lote con esa referencia');
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        $datos = [
            'nombre'           => $nombre,
            'ubicacion'        => $ubicacion,
            'referencia'       => $referencia,
            'tamanioHectareas' => $tamanioHectareas
        ];

        $resultado = $this->loteModel->actualizar($idLote, $datos);

        if ($resultado === true) {
            $this->setAlert('success', 'Éxito', 'Lote actualizado correctamente');
        } else {
            $this->setAlert('error', 'Error', $resultado);
        }

        header("Location: ../views/dashboard/lotes.php");
        exit;
    }

    // --------------------------------------------------------
    // ELIMINAR lote
    // Parámetro GET: id
    // --------------------------------------------------------
    public function eliminar()
    {
        $idLote = intval($_GET['id'] ?? 0);

        if (!$idLote) {
            $this->setAlert('error', 'Error', 'ID de lote no válido');
            header("Location: ../views/dashboard/lotes.php");
            exit;
        }

        $resultado = $this->loteModel->eliminar($idLote);

        if ($resultado === true) {
            $this->setAlert('success', 'Eliminado', 'Lote eliminado correctamente');
        } else {
            $this->setAlert('error', 'No se puede eliminar', $resultado);
        }

        header("Location: ../views/dashboard/lotes.php");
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
$controller = new LoteController();
$accion     = $_GET['accion'] ?? '';

switch ($accion) {
    case 'crear':
        $controller->crear();
        break;
    case 'editar':
        $controller->editar();
        break;
    case 'eliminar':
        $controller->eliminar();
        break;
    default:
        header("Location: ../views/dashboard/lotes.php");
        exit;
}
?>
