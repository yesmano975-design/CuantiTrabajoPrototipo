# Correcciones — LoteController.php
**Ruta:** `controllers/LoteController.php`

## Código crítico completo

```php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Lote.php';

$rolesPermitidos = ['administrador', 'secretaria'];
if (!isset($_SESSION['usuario']) || !in_array($_SESSION['usuario']['rol'], $rolesPermitidos)) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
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

    public function index()
    {
        $lotes          = $this->loteModel->obtenerTodos();
        $totalLotes     = count($lotes);
        $totalHectareas = array_sum(array_column($lotes, 'tamanoHectareas'));
        $titulo         = "Gestión de Lotes";

        require_once __DIR__ . '/../views/Layouts/header.php';
        require_once __DIR__ . '/../views/Layouts/sidebar.php';
        require_once __DIR__ . '/../views/dashboard/lotes.php';
        require_once __DIR__ . '/../views/Layouts/footer.php';
    }

    public function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: LoteController.php");
            exit;
        }

        $nombre           = trim($_POST['nombre']           ?? '');
        $ubicacion        = trim($_POST['ubicacion']        ?? '');
        $referencia       = trim($_POST['referencia']       ?? '');
        $tamanioHectareas = trim($_POST['tamanioHectareas'] ?? '');

        if (empty($nombre) || empty($referencia)) {
            $this->setAlert('warning', 'Campos incompletos', 'El nombre y la referencia son obligatorios');
            header("Location: LoteController.php");
            exit;
        }

        if (!is_numeric($tamanioHectareas) || $tamanioHectareas <= 0) {
            $this->setAlert('warning', 'Tamaño inválido', 'Ingresa un tamaño en hectáreas válido (mayor a 0)');
            header("Location: LoteController.php");
            exit;
        }

        if ($this->loteModel->existeReferencia($referencia)) {
            $this->setAlert('error', 'Referencia duplicada', 'Ya existe un lote con esa referencia');
            header("Location: LoteController.php");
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

        header("Location: LoteController.php");
        exit;
    }

    public function editar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: LoteController.php");
            exit;
        }

        $idLote           = intval($_POST['idLote']           ?? 0);
        $nombre           = trim($_POST['nombre']             ?? '');
        $ubicacion        = trim($_POST['ubicacion']          ?? '');
        $referencia       = trim($_POST['referencia']         ?? '');
        $tamanioHectareas = trim($_POST['tamanioHectareas']   ?? '');

        if (!$idLote) {
            $this->setAlert('error', 'Error', 'ID de lote no proporcionado');
            header("Location: LoteController.php");
            exit;
        }

        if (empty($nombre) || empty($referencia)) {
            $this->setAlert('warning', 'Campos incompletos', 'El nombre y la referencia son obligatorios');
            header("Location: LoteController.php");
            exit;
        }

        if (!is_numeric($tamanioHectareas) || $tamanioHectareas <= 0) {
            $this->setAlert('warning', 'Tamaño inválido', 'Ingresa un tamaño en hectáreas válido (mayor a 0)');
            header("Location: LoteController.php");
            exit;
        }

        // El segundo parámetro excluye el lote actual de la verificación de duplicados
        if ($this->loteModel->existeReferencia($referencia, $idLote)) {
            $this->setAlert('error', 'Referencia duplicada', 'Ya existe otro lote con esa referencia');
            header("Location: LoteController.php");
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

        header("Location: LoteController.php");
        exit;
    }

    public function eliminar()
    {
        $idLote = intval($_GET['id'] ?? 0);

        if (!$idLote) {
            $this->setAlert('error', 'Error', 'ID de lote no válido');
            header("Location: LoteController.php");
            exit;
        }

        $resultado = $this->loteModel->eliminar($idLote);

        if ($resultado === true) {
            $this->setAlert('success', 'Eliminado', 'Lote eliminado correctamente');
        } else {
            $this->setAlert('error', 'No se puede eliminar', $resultado);
        }

        header("Location: LoteController.php");
        exit;
    }

    private function setAlert($icon, $title, $text)
    {
        $_SESSION['alert'] = [
            'icon'  => $icon,
            'title' => $title,
            'text'  => $text
        ];
    }
}

$controller = new LoteController();
$accion     = $_GET['accion'] ?? 'index';

switch ($accion) {
    case 'index':    $controller->index();    break;
    case 'crear':    $controller->crear();    break;
    case 'editar':   $controller->editar();   break;
    case 'eliminar': $controller->eliminar(); break;
    default:         $controller->index();    break;
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Eliminar la validación de tamaño de hectáreas
**Síntoma:** Se pueden registrar lotes con tamaño 0 o negativo, corrompiendo los cálculos del dashboard.

**Código dañado:**
```php
// if (!is_numeric($tamanioHectareas) || $tamanioHectareas <= 0) { ... }  ← BLOQUE ELIMINADO

if ($this->loteModel->existeReferencia($referencia)) {
```

**Código correcto:**
```php
if (!is_numeric($tamanioHectareas) || $tamanioHectareas <= 0) {
    $this->setAlert('warning', 'Tamaño inválido', 'Ingresa un tamaño en hectáreas válido (mayor a 0)');
    header("Location: LoteController.php");
    exit;
}
```

---

### Sabotaje 2: Eliminar el segundo parámetro `$idLote` en `existeReferencia` al editar
**Síntoma:** Al editar un lote sin cambiar la referencia, el sistema dice "Referencia duplicada" y no permite guardar los cambios.

**Código dañado:**
```php
if ($this->loteModel->existeReferencia($referencia)) {   // Falta el $idLote
    $this->setAlert('error', 'Referencia duplicada', 'Ya existe otro lote con esa referencia');
```

**Código correcto:**
```php
if ($this->loteModel->existeReferencia($referencia, $idLote)) {
    $this->setAlert('error', 'Referencia duplicada', 'Ya existe otro lote con esa referencia');
```

---

### Sabotaje 3: Cambiar la clave `'tamanioHectareas'` en el array `$datos`
**Síntoma:** Error SQL — "Column not found" o el tamaño se guarda como NULL en la base de datos.

**Código dañado:**
```php
$datos = [
    'nombre'      => $nombre,
    'ubicacion'   => $ubicacion,
    'referencia'  => $referencia,
    'hectareas'   => $tamanioHectareas   // clave incorrecta
];
```

**Código correcto:**
```php
$datos = [
    'nombre'           => $nombre,
    'ubicacion'        => $ubicacion,
    'referencia'       => $referencia,
    'tamanioHectareas' => $tamanioHectareas
];
```

---

### Sabotaje 4: Eliminar la acción `'eliminar'` del switch
**Síntoma:** Al intentar eliminar un lote, el sistema carga la lista en lugar de eliminar (acción no reconocida, va al `default`).

**Código dañado:**
```php
switch ($accion) {
    case 'index':  $controller->index();  break;
    case 'crear':  $controller->crear();  break;
    case 'editar': $controller->editar(); break;
    // case 'eliminar': ...  ← ELIMINADO
    default:       $controller->index(); break;
}
```

**Código correcto:**
```php
switch ($accion) {
    case 'index':    $controller->index();    break;
    case 'crear':    $controller->crear();    break;
    case 'editar':   $controller->editar();   break;
    case 'eliminar': $controller->eliminar(); break;
    default:         $controller->index();    break;
}
```
