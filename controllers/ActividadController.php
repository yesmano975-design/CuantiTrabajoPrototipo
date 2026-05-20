<?php
// ============================================================
//  CuantiTrabajo — Controlador de Actividades Laborales
//  Archivo: controllers/ActividadController.php
//  Acceso: administrador y secretaria
//  Nota: tarifas (indexTarifas) solo para administrador
// ============================================================

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ActividadLaboral.php';

$rolesPermitidos = ['administrador', 'secretaria'];
if (!isset($_SESSION['usuario']) || !in_array($_SESSION['usuario']['rol'], $rolesPermitidos)) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}

class ActividadController
{
    private $model;

    public function __construct()
    {
        $database    = new Database();
        $db          = $database->conectar();
        $this->model = new ActividadLaboral($db);
    }

    // --------------------------------------------------------
    // INDEX — carga datos y renderiza la vista de actividades
    // --------------------------------------------------------
    public function index()
    {
        require_once __DIR__ . '/../models/Trabajador.php';
        require_once __DIR__ . '/../models/Lote.php';

        $database        = new Database();
        $db              = $database->conectar();
        $trabajadorModel = new Trabajador($db);
        $loteModel       = new Lote($db);

        $actividades  = $this->model->obtenerActividadesCompletas();
        $tarifasVivas = $this->model->obtenerValoresActivos();
        $trabajadores = $trabajadorModel->obtenerTodos();
        $lotes        = $loteModel->obtenerTodos();
        $titulo       = "Actividades Laborales";

        require_once __DIR__ . '/../views/Layouts/header.php';
        require_once __DIR__ . '/../views/Layouts/sidebar.php';
        require_once __DIR__ . '/../views/dashboard/actividades.php';
        require_once __DIR__ . '/../views/Layouts/footer.php';
    }

    // --------------------------------------------------------
    // INDEX TARIFAS — solo administrador
    // --------------------------------------------------------
    public function indexTarifas()
    {
        if ($_SESSION['usuario']['rol'] !== 'administrador') {
            header("Location: /CuantiTrabajoPrototipo/controllers/ActividadController.php");
            exit;
        }
        $tipos   = $this->model->obtenerTipos();
        $tarifas = $this->model->obtenerValoresConTipo();
        $titulo  = "Tarifas y Valores";

        require_once __DIR__ . '/../views/Layouts/header.php';
        require_once __DIR__ . '/../views/Layouts/sidebar.php';
        require_once __DIR__ . '/../views/dashboard/tarifas.php';
        require_once __DIR__ . '/../views/Layouts/footer.php';
    }

    public function crearTipoConTarifa()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirigir(); }

        $nombre       = trim($_POST['nombre']       ?? '');
        $descripcion  = trim($_POST['descripcion']  ?? '');
        $unidadMedida = trim($_POST['unidadMedida'] ?? '');
        $valorUnitario = trim($_POST['valorUnitario'] ?? '');

        if (empty($nombre) || empty($unidadMedida) || !is_numeric($valorUnitario) || $valorUnitario <= 0) {
            $this->setAlert('warning', 'Campos incompletos', 'Nombre, unidad de medida y valor son obligatorios');
            $this->redirigir('actividades');
        }

        // 1. Crear el tipo
        $r = $this->model->registrarTipo(compact('nombre', 'descripcion', 'unidadMedida'));
        if ($r !== true) {
            $this->setAlert('error', 'Error', $r);
            $this->redirigir('actividades');
        }

        // 2. Obtener el ID recién creado y crear la tarifa
        $idTipoActividad = $this->model->ultimoIdTipo();
        $fechaInicio = date('Y-m-d');
        $fechaFin    = null;
        $r2 = $this->model->registrarValor(compact('idTipoActividad', 'valorUnitario', 'fechaInicio', 'fechaFin'));

        $r2 === true
            ? $this->setAlert('success', 'Creado', "Tipo \"{$nombre}\" con tarifa \${$valorUnitario} registrado")
            : $this->setAlert('warning', 'Tipo creado', 'Pero hubo un error al guardar la tarifa: ' . $r2);

        $this->redirigir('actividades');
    }

    // -- TIPOS DE ACTIVIDAD ------------------------------------

    public function crearTipo()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirigir(); }

        $nombre       = trim($_POST['nombre']       ?? '');
        $descripcion  = trim($_POST['descripcion']  ?? '');
        $unidadMedida = trim($_POST['unidadMedida'] ?? '');

        if (empty($nombre) || empty($unidadMedida)) {
            $this->setAlert('warning', 'Campos incompletos', 'Nombre y unidad de medida son obligatorios');
            $this->redirigir('tipos');
        }

        $r = $this->model->registrarTipo(compact('nombre', 'descripcion', 'unidadMedida'));
        $r === true
            ? $this->setAlert('success', 'Éxito', 'Tipo de actividad creado')
            : $this->setAlert('error', 'Error', $r);

        $this->redirigir('tipos');
    }

    public function editarTipo()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirigir(); }

        $id           = intval($_POST['idTipoActividad'] ?? 0);
        $nombre       = trim($_POST['nombre']            ?? '');
        $descripcion  = trim($_POST['descripcion']       ?? '');
        $unidadMedida = trim($_POST['unidadMedida']      ?? '');

        if (!$id || empty($nombre) || empty($unidadMedida)) {
            $this->setAlert('warning', 'Campos incompletos', 'Nombre y unidad de medida son obligatorios');
            $this->redirigir('tipos');
        }

        $r = $this->model->actualizarTipo($id, compact('nombre', 'descripcion', 'unidadMedida'));
        $r === true
            ? $this->setAlert('success', 'Éxito', 'Tipo de actividad actualizado')
            : $this->setAlert('error', 'Error', $r);

        $this->redirigir('tipos');
    }

    public function eliminarTipo()
    {
        $id = intval($_GET['id'] ?? 0);
        if (!$id) { $this->setAlert('error', 'Error', 'ID no válido'); $this->redirigir('tipos'); }

        $r = $this->model->eliminarTipo($id);
        $r === true
            ? $this->setAlert('success', 'Eliminado', 'Tipo de actividad eliminado')
            : $this->setAlert('error', 'No se puede eliminar', $r);

        $this->redirigir('tipos');
    }

    // -- VALORES / TARIFAS -------------------------------------

    public function crearValor()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirigir(); }

        $idTipoActividad = intval($_POST['idTipoActividad'] ?? 0);
        $valorUnitario   = trim($_POST['valorUnitario']     ?? '');
        $fechaInicio     = trim($_POST['fechaInicio']       ?? '');
        $fechaFin        = trim($_POST['fechaFin']          ?? '') ?: null;

        if (!$idTipoActividad || !is_numeric($valorUnitario) || $valorUnitario <= 0 || empty($fechaInicio)) {
            $this->setAlert('warning', 'Campos incompletos', 'Tipo, valor y fecha de inicio son obligatorios');
            $this->redirigir('tarifas');
        }

        if ($fechaFin && $fechaFin < $fechaInicio) {
            $this->setAlert('warning', 'Fechas inválidas', 'La fecha de fin no puede ser anterior a la de inicio');
            $this->redirigir('tarifas');
        }

        $r = $this->model->registrarValor(compact('idTipoActividad', 'valorUnitario', 'fechaInicio', 'fechaFin'));
        $r === true
            ? $this->setAlert('success', 'Éxito', 'Tarifa registrada correctamente')
            : $this->setAlert('error', 'Error', $r);

        $this->redirigir('tarifas');
    }

    public function editarValor()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirigir(); }

        $id              = intval($_POST['idValorActividad'] ?? 0);
        $idTipoActividad = intval($_POST['idTipoActividad']  ?? 0);
        $valorUnitario   = trim($_POST['valorUnitario']      ?? '');
        $fechaInicio     = trim($_POST['fechaInicio']        ?? '');
        $fechaFin        = trim($_POST['fechaFin']           ?? '') ?: null;
        $estado          = trim($_POST['estado']             ?? 'activo');

        if (!$id || !$idTipoActividad || !is_numeric($valorUnitario) || $valorUnitario <= 0 || empty($fechaInicio)) {
            $this->setAlert('warning', 'Campos incompletos', 'Completa todos los campos obligatorios');
            $this->redirigir('tarifas');
        }

        $r = $this->model->actualizarValor($id, compact('idTipoActividad', 'valorUnitario', 'fechaInicio', 'fechaFin', 'estado'));
        $r === true
            ? $this->setAlert('success', 'Éxito', 'Tarifa actualizada correctamente')
            : $this->setAlert('error', 'Error', $r);

        $this->redirigir('tarifas');
    }

    public function eliminarValor()
    {
        $id = intval($_GET['id'] ?? 0);
        if (!$id) { $this->setAlert('error', 'Error', 'ID no válido'); $this->redirigir('tarifas'); }

        $r = $this->model->eliminarValor($id);
        $r === true
            ? $this->setAlert('success', 'Eliminado', 'Tarifa eliminada')
            : $this->setAlert('error', 'No se puede eliminar', $r);

        $this->redirigir('tarifas');
    }

    // -- ACTIVIDADES LABORALES ---------------------------------

    public function crearActividad()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirigir(); }

        $idValorActividad = intval($_POST['idValorActividad'] ?? 0);
        $idLote           = intval($_POST['idLote']           ?? 0);
        $idTrabajador     = intval($_POST['idTrabajador']     ?? 0);
        $fecha            = trim($_POST['fecha']              ?? '');
        $cantidad         = intval($_POST['cantidad']         ?? 0);
        $numeroPasada     = intval($_POST['numeroPasada']     ?? 0) ?: null;
        $observacion      = trim($_POST['observacion']        ?? '');

        if (!$idValorActividad || !$idLote || !$idTrabajador || empty($fecha) || $cantidad <= 0) {
            $this->setAlert('warning', 'Campos incompletos', 'Tipo/tarifa, lote, trabajador, fecha y cantidad son obligatorios');
            $this->redirigir('actividades');
        }

        $r = $this->model->registrarActividad(compact(
            'idValorActividad', 'idLote', 'idTrabajador',
            'fecha', 'cantidad', 'numeroPasada', 'observacion'
        ) + ['idUsuario' => $_SESSION['usuario']['idUsuario']]);
        $r === true
            ? $this->setAlert('success', 'Éxito', 'Actividad registrada correctamente')
            : $this->setAlert('error', 'Error', $r);

        $this->redirigir('actividades');
    }

    public function editarActividad()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirigir(); }

        $id               = intval($_POST['idActividadLaboral'] ?? 0);
        $idValorActividad = intval($_POST['idValorActividad']   ?? 0);
        $idLote           = intval($_POST['idLote']             ?? 0);
        $idTrabajador     = intval($_POST['idTrabajador']       ?? 0);
        $fecha            = trim($_POST['fecha']                ?? '');
        $cantidad         = intval($_POST['cantidad']           ?? 0);
        $numeroPasada     = intval($_POST['numeroPasada']       ?? 0) ?: null;
        $observacion      = trim($_POST['observacion']          ?? '');

        if (!$id || !$idValorActividad || !$idLote || !$idTrabajador || empty($fecha) || $cantidad <= 0) {
            $this->setAlert('warning', 'Campos incompletos', 'Completa todos los campos obligatorios');
            $this->redirigir('actividades');
        }

        $r = $this->model->actualizarActividad($id, compact(
            'idValorActividad', 'idLote', 'idTrabajador',
            'fecha', 'cantidad', 'numeroPasada', 'observacion'
        ));
        $r === true
            ? $this->setAlert('success', 'Éxito', 'Actividad actualizada')
            : $this->setAlert('error', 'Error', $r);

        $this->redirigir('actividades');
    }

    public function cambiarEstado()
    {
        $id     = intval($_GET['id']     ?? 0);
        $estado = trim($_GET['estado']   ?? '');

        $estadosValidos = ['pendiente', 'confirmado', 'rechazado'];
        if (!$id || !in_array($estado, $estadosValidos)) {
            $this->setAlert('error', 'Error', 'Parámetros no válidos');
            $this->redirigir('actividades');
        }

        $r = $this->model->cambiarEstadoActividad($id, $estado);
        $r === true
            ? $this->setAlert('success', 'Éxito', "Actividad marcada como {$estado}")
            : $this->setAlert('error', 'Error', $r);

        $this->redirigir('actividades');
    }

    public function eliminarActividad()
    {
        $id = intval($_GET['id'] ?? 0);
        if (!$id) {
            $this->setAlert('error', 'Error', 'ID no válido');
            $this->redirigir('actividades');
        }

        $r = $this->model->eliminarActividad($id);
        $r === true
            ? $this->setAlert('success', 'Eliminada', 'Actividad eliminada correctamente')
            : $this->setAlert('error', 'No se puede eliminar', $r);

        $this->redirigir('actividades');
    }

    // -- Helpers -----------------------------------------------

    private function setAlert($icon, $title, $text)
    {
        $_SESSION['alert'] = compact('icon', 'title', 'text');
    }

    private function redirigir($tab = 'index')
    {
        $accion = ($tab === 'actividades' || $tab === 'index') ? 'index' : $tab;
        header("Location: ActividadController.php?accion={$accion}");
        exit;
    }
}

// -- Ruteo -----------------------------------------------------
$ctrl   = new ActividadController();
$accion = $_GET['accion'] ?? 'index';

switch ($accion) {
    case 'index':           $ctrl->index();              break;
    case 'tarifas':         $ctrl->indexTarifas();       break;
    case 'crearTipoConTarifa': $ctrl->crearTipoConTarifa(); break;
    case 'crearTipo':       $ctrl->crearTipo();          break;
    case 'editarTipo':      $ctrl->editarTipo();         break;
    case 'eliminarTipo':    $ctrl->eliminarTipo();       break;
    case 'crearValor':      $ctrl->crearValor();         break;
    case 'editarValor':     $ctrl->editarValor();        break;
    case 'eliminarValor':   $ctrl->eliminarValor();      break;
    case 'eliminarActividad': $ctrl->eliminarActividad(); break;
    case 'crearActividad':  $ctrl->crearActividad();     break;
    case 'editarActividad': $ctrl->editarActividad();    break;
    case 'cambiarEstado':   $ctrl->cambiarEstado();      break;
    default:
        $ctrl->index();
        break;
}
?>
