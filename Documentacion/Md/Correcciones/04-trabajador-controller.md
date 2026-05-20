# Correcciones — TrabajadorController.php
**Ruta:** `controllers/TrabajadorController.php`

## Código crítico completo

```php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Trabajador.php';

$rolesPermitidos = ['administrador', 'secretaria'];
if (!isset($_SESSION['usuario']) || !in_array($_SESSION['usuario']['rol'], $rolesPermitidos)) {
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

    public function index()
    {
        $trabajadores = $this->trabajadorModel->obtenerTodosConCargo();
        $cargos       = $this->trabajadorModel->obtenerCargos();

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

    private function setAlert($icon, $title, $text)
    {
        $_SESSION['alert'] = [
            'icon'  => $icon,
            'title' => $title,
            'text'  => $text
        ];
    }
}

$controller = new TrabajadorController();
$accion     = $_GET['accion'] ?? 'index';

switch ($accion) {
    case 'index':       $controller->index();       break;
    case 'crear':       $controller->crear();       break;
    case 'editar':      $controller->editar();      break;
    case 'toggleEstado': $controller->toggleEstado(); break;
    default:            $controller->index();       break;
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar el rango de validación de `$idCargo`
**Síntoma:** No se pueden registrar trabajadores — aparece "Cargo inválido" aunque se seleccione un cargo del formulario.

**Código dañado:**
```php
if ($idCargo < 1 || $idCargo > 3) {   // Límite cambiado a 3, pero hay 4 cargos
```

**Código correcto:**
```php
if ($idCargo < 1 || $idCargo > 4) {
```

---

### Sabotaje 2: Eliminar la verificación de documento duplicado
**Síntoma:** Se pueden registrar dos trabajadores con el mismo número de documento, corrompiendo los datos.

**Código dañado:**
```php
// if ($this->trabajadorModel->existeDocumento($documento)) { ... }  ← BLOQUE ELIMINADO

$datos = [
    'nombre'    => $nombre,
    ...
```

**Código correcto:**
```php
if ($this->trabajadorModel->existeDocumento($documento)) {
    $this->setAlert('error', 'Documento existente', 'Ya existe un trabajador con ese documento');
    header("Location: TrabajadorController.php");
    exit;
}
```

---

### Sabotaje 3: Cambiar la lógica del toggle de estado (invertir los valores)
**Síntoma:** Al hacer clic en "Activar" el trabajador se desactiva, y al hacer clic en "Desactivar" se activa — comportamiento invertido.

**Código dañado:**
```php
$nuevoEstado = ($estadoActual === 'activo') ? 'activo' : 'inactivo';
```

**Código correcto:**
```php
$nuevoEstado = ($estadoActual === 'activo') ? 'inactivo' : 'activo';
```

---

### Sabotaje 4: Cambiar el nombre de la acción en el switch
**Síntoma:** Al intentar crear un trabajador, el sistema carga la vista de lista en lugar de procesar el formulario (acción no reconocida).

**Código dañado:**
```php
switch ($accion) {
    case 'index':   $controller->index();  break;
    case 'create':  $controller->crear();  break;   // 'create' en lugar de 'crear'
```

**Código correcto:**
```php
switch ($accion) {
    case 'index':  $controller->index();  break;
    case 'crear':  $controller->crear();  break;
```

---

### Sabotaje 5: Eliminar el `require_once` del modelo Trabajador
**Síntoma:** Error fatal — "Class 'Trabajador' not found" al cargar cualquier página de trabajadores.

**Código dañado:**
```php
require_once __DIR__ . '/../config/database.php';
// require_once __DIR__ . '/../models/Trabajador.php';  ← ELIMINADO
```

**Código correcto:**
```php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Trabajador.php';
```
