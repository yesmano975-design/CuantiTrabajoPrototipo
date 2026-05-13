<?php
// ============================================================
//  CuantiTrabajo — Controlador de Pagos
//  Archivo: controllers/PagoController.php
// ============================================================

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Pago.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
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
        header("Location: ../views/dashboard/pagos.php");
        exit;
    }
}

$ctrl   = new PagoController();
$accion = $_GET['accion'] ?? '';

switch ($accion) {
    case 'generarPago':  $ctrl->generarPago();  break;
    case 'marcarPagado': $ctrl->marcarPagado(); break;
    default:
        header("Location: ../views/dashboard/pagos.php");
        exit;
}
?>
