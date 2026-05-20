# Correcciones — PagoController.php
**Ruta:** `controllers/PagoController.php`

## Código crítico completo

```php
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

        // Verificar si ya existe pago para esa semana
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
    default:             $ctrl->index();        break;
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Eliminar la verificación de pago duplicado en `generarPago()`
**Síntoma:** Se pueden generar múltiples pagos para la misma semana, duplicando los registros en la tabla `Pago` y los montos en el historial.

**Código dañado:**
```php
public function generarPago()
{
    $lunes  = trim($_POST['lunes']  ?? '');
    $sabado = trim($_POST['sabado'] ?? '');

    if (empty($lunes) || empty($sabado)) {
        $this->setAlert('warning', 'Datos incompletos', 'Selecciona una semana valida');
        $this->redirigir();
    }

    // if ($this->model->existePagoSemana($lunes, $sabado)) { ... }  ← BLOQUE ELIMINADO

    $result = $this->model->generarPagoSemana($lunes, $sabado);
```

**Código correcto:**
```php
    if ($this->model->existePagoSemana($lunes, $sabado)) {
        $this->setAlert('warning', 'Ya existe', 'Ya se genero un pago para esta semana');
        $this->redirigir();
    }
```

---

### Sabotaje 2: Cambiar la condición de `is_numeric($result)` por `$result === true`
**Síntoma:** Aunque el pago se genere correctamente, el sistema muestra "Error" en lugar de "Pago generado" porque `generarPagoSemana()` devuelve el ID numérico, no `true`.

**Código dañado:**
```php
$result === true
    ? $this->setAlert('success', 'Pago generado', "Pago #$result registrado correctamente")
    : $this->setAlert('error', 'Error', $result);
```

**Código correcto:**
```php
is_numeric($result)
    ? $this->setAlert('success', 'Pago generado', "Pago #$result registrado correctamente")
    : $this->setAlert('error', 'Error', $result);
```

---

### Sabotaje 3: Cambiar `$_GET['lunes']` por `$_POST['lunes']` en `index()`
**Síntoma:** Al navegar entre semanas usando los parámetros de URL, el sistema siempre muestra la primera semana disponible en lugar de la seleccionada.

**Código dañado:**
```php
$lunesActual  = $_POST['lunes']  ?? ($semanas[0]['lunes']  ?? null);
$sabadoActual = $_POST['sabado'] ?? ($semanas[0]['sabado'] ?? null);
```

**Código correcto:**
```php
$lunesActual  = $_GET['lunes']  ?? ($semanas[0]['lunes']  ?? null);
$sabadoActual = $_GET['sabado'] ?? ($semanas[0]['sabado'] ?? null);
```

---

### Sabotaje 4: Eliminar la acción `'marcarPagado'` del switch
**Síntoma:** El botón "Marcar como pagado" no hace nada — el sistema carga la lista de pagos sin cambiar el estado.

**Código dañado:**
```php
switch ($accion) {
    case 'index':       $ctrl->index();       break;
    case 'generarPago': $ctrl->generarPago(); break;
    // case 'marcarPagado': ← ELIMINADO
    default:            $ctrl->index();       break;
}
```

**Código correcto:**
```php
switch ($accion) {
    case 'index':        $ctrl->index();        break;
    case 'generarPago':  $ctrl->generarPago();  break;
    case 'marcarPagado': $ctrl->marcarPagado(); break;
    default:             $ctrl->index();        break;
}
```

---

### Sabotaje 5: Eliminar el `require_once` del modelo Pago
**Síntoma:** Error fatal — "Class 'Pago' not found" al cargar cualquier página de pagos.

**Código dañado:**
```php
require_once __DIR__ . '/../config/database.php';
// require_once __DIR__ . '/../models/Pago.php';  ← ELIMINADO
```

**Código correcto:**
```php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Pago.php';
```
