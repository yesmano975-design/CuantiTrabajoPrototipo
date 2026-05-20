<?php
// ============================================================
//  CuantiTrabajo ? Controlador de Pagos
//  Archivo: controllers/PagoController.php
// ============================================================

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Pago.php';

if (!isset($_SESSION['usuario']) || !in_array($_SESSION['usuario']['rol'], ['administrador', 'secretaria'])) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}

class PagoController
{
    private $model;

    public function __construct()
    {
        $database    = new Database();
        $db          = $database->conectar();
        $this->model = new Pago($db);
    }

    // --------------------------------------------------------
    // INDEX ? carga datos y renderiza la vista de pagos
    // --------------------------------------------------------
    public function index()
    {
        $semanas  = $this->model->obtenerSemanasConActividades();
        $historial = $this->model->obtenerHistorialPagos();

        $lunesActual  = $_GET['lunes']  ?? ($semanas[0]['lunes']  ?? null);
        $sabadoActual = $_GET['sabado'] ?? ($semanas[0]['sabado'] ?? null);

        $resumenSemana = [];
        if ($lunesActual && $sabadoActual) {
            $resumenSemana = $this->model->obtenerResumenSemana($lunesActual, $sabadoActual);
        }

        // Pre-cargar detalles de actividades por trabajador para la vista
        $detallesPorTrabajador = [];
        foreach ($resumenSemana as $tr) {
            $detallesPorTrabajador[$tr['idTrabajador']] = $this->model->obtenerActividadesTrabajadorSemana(
                $tr['idTrabajador'], $lunesActual, $sabadoActual
            );
        }

        $yaGenerado = ($lunesActual && $sabadoActual)
            ? $this->model->existePagoSemana($lunesActual, $sabadoActual)
            : false;

        $titulo = "Gestion de Pagos";
        require_once __DIR__ . '/../views/Layouts/header.php';
        require_once __DIR__ . '/../views/Layouts/sidebar.php';
        require_once __DIR__ . '/../views/dashboard/pagos.php';
        require_once __DIR__ . '/../views/Layouts/footer.php';
    }

    public function generarPago()
    {
        $lunes  = trim($_POST['lunes']  ?? '');
        $sabado = trim($_POST['sabado'] ?? '');

        if (empty($lunes) || empty($sabado)) {
            $this->setAlert('warning', 'Datos incompletos', 'Selecciona una semana valida');
            $this->redirigir();
        }

        // Verificar si ya existe
        if ($this->model->existePagoSemana($lunes, $sabado)) {
            $this->setAlert('warning', 'Ya existe', 'Ya se genero un pago para esta semana');
            $this->redirigir();
        }

        $result = $this->model->generarPagoSemana($lunes, $sabado);

        is_numeric($result)
            ? $this->setAlert('success', 'Pago generado', "Pago #$result registrado correctamente")
            : $this->setAlert('error', 'Error', $result);

        $this->redirigir();
    }

    public function marcarPagado()
    {
        $id = intval($_GET['id'] ?? 0);
        if (!$id) {
            $this->setAlert('error', 'Error', 'ID no valido');
            $this->redirigir();
        }

        $r = $this->model->marcarComoPagado($id);
        $r === true
            ? $this->setAlert('success', 'Pagado', "Pago #$id marcado como pagado")
            : $this->setAlert('error', 'Error', $r);

        $this->redirigir();
    }

    private function setAlert($icon, $title, $text)
    {
        $_SESSION['alert'] = compact('icon', 'title', 'text');
    }

    private function redirigir()
    {
        header("Location: PagoController.php");
        exit;
    }
}

$ctrl   = new PagoController();
$accion = $_GET['accion'] ?? 'index';

switch ($accion) {
    case 'index':        $ctrl->index();        break;
    case 'generarPago':  $ctrl->generarPago();  break;
    case 'marcarPagado': $ctrl->marcarPagado(); break;
    default:
        $ctrl->index();
        break;
}
?>
