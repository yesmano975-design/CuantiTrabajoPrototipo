# Correcciones — ActividadController.php
**Ruta:** `controllers/ActividadController.php`

## Código crítico completo

```php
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

    public function indexTarifas()
    {
        // Solo administrador puede ver tarifas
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

$ctrl   = new ActividadController();
$accion = $_GET['accion'] ?? 'index';

switch ($accion) {
    case 'index':              $ctrl->index();              break;
    case 'tarifas':            $ctrl->indexTarifas();       break;
    case 'crearTipoConTarifa': $ctrl->crearTipoConTarifa(); break;
    case 'crearTipo':          $ctrl->crearTipo();          break;
    case 'editarTipo':         $ctrl->editarTipo();         break;
    case 'eliminarTipo':       $ctrl->eliminarTipo();       break;
    case 'crearValor':         $ctrl->crearValor();         break;
    case 'editarValor':        $ctrl->editarValor();        break;
    case 'eliminarValor':      $ctrl->eliminarValor();      break;
    case 'eliminarActividad':  $ctrl->eliminarActividad();  break;
    case 'crearActividad':     $ctrl->crearActividad();     break;
    case 'editarActividad':    $ctrl->editarActividad();    break;
    case 'cambiarEstado':      $ctrl->cambiarEstado();      break;
    default:                   $ctrl->index();              break;
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar los estados válidos en `cambiarEstado()`
**Síntoma:** No se puede confirmar ni rechazar ninguna actividad — aparece "Parámetros no válidos" aunque se use el botón correcto.

**Código dañado:**
```php
$estadosValidos = ['pendiente', 'confirmado'];   // Falta 'rechazado'
```

**Código correcto:**
```php
$estadosValidos = ['pendiente', 'confirmado', 'rechazado'];
```

---

### Sabotaje 2: Eliminar la restricción de rol en `indexTarifas()`
**Síntoma:** Las secretarias pueden acceder a la gestión de tarifas, lo que no está permitido por diseño.

**Código dañado:**
```php
public function indexTarifas()
{
    // if ($_SESSION['usuario']['rol'] !== 'administrador') { ... }  ← BLOQUE ELIMINADO
    $tipos   = $this->model->obtenerTipos();
```

**Código correcto:**
```php
public function indexTarifas()
{
    if ($_SESSION['usuario']['rol'] !== 'administrador') {
        header("Location: /CuantiTrabajoPrototipo/controllers/ActividadController.php");
        exit;
    }
    $tipos   = $this->model->obtenerTipos();
```

---

### Sabotaje 3: Eliminar `$_SESSION['usuario']['idUsuario']` al crear actividad
**Síntoma:** Error fatal — "Undefined index: idUsuario" o la actividad se guarda con `idUsuario = 0`, rompiendo la trazabilidad.

**Código dañado:**
```php
$r = $this->model->registrarActividad(compact(
    'idValorActividad', 'idLote', 'idTrabajador',
    'fecha', 'cantidad', 'numeroPasada', 'observacion'
));   // Falta + ['idUsuario' => ...]
```

**Código correcto:**
```php
$r = $this->model->registrarActividad(compact(
    'idValorActividad', 'idLote', 'idTrabajador',
    'fecha', 'cantidad', 'numeroPasada', 'observacion'
) + ['idUsuario' => $_SESSION['usuario']['idUsuario']]);
```

---

### Sabotaje 4: Cambiar la validación de `$cantidad`
**Síntoma:** Se pueden registrar actividades con cantidad 0 o negativa, generando subtotales de $0 o negativos en los pagos.

**Código dañado:**
```php
if (!$idValorActividad || !$idLote || !$idTrabajador || empty($fecha) || $cantidad < 0) {
```

**Código correcto:**
```php
if (!$idValorActividad || !$idLote || !$idTrabajador || empty($fecha) || $cantidad <= 0) {
```

---

### Sabotaje 5: Eliminar la acción `'cambiarEstado'` del switch de ruteo
**Síntoma:** Los botones de confirmar/rechazar actividades no hacen nada — el sistema carga la lista sin cambiar el estado.

**Código dañado:**
```php
switch ($accion) {
    case 'index':             $ctrl->index();             break;
    case 'crearActividad':    $ctrl->crearActividad();    break;
    // case 'cambiarEstado':  ← ELIMINADO
    default:                  $ctrl->index();             break;
}
```

**Código correcto:**
```php
switch ($accion) {
    case 'index':           $ctrl->index();           break;
    case 'crearActividad':  $ctrl->crearActividad();  break;
    case 'cambiarEstado':   $ctrl->cambiarEstado();   break;
    default:                $ctrl->index();           break;
}
```
