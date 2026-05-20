# Correcciones — DashboardController.php
**Ruta:** `controllers/DashboardController.php`

## Código crítico completo

```php
session_start();

require_once __DIR__ . '/../config/database.php';

$rolesPermitidos = ['administrador', 'secretaria'];
if (!isset($_SESSION['usuario']) || !in_array($_SESSION['usuario']['rol'], $rolesPermitidos)) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}

class DashboardController
{
    private $db;

    public function __construct()
    {
        $database  = new Database();
        $this->db  = $database->conectar();
    }

    public function index()
    {
        $db = $this->db;

        // Trabajadores activos
        $stmtTrab = $db->query("SELECT COUNT(*) FROM Trabajador WHERE estado = 'activo'");
        $totalTrabajadores = (int)$stmtTrab->fetchColumn();

        // Actividades últimos 7 días
        $hace7dias = date('Y-m-d', strtotime('-7 days'));
        $hoy       = date('Y-m-d');
        $stmtActSemana = $db->prepare(
            "SELECT COUNT(*) FROM Actividad_Laboral WHERE fecha BETWEEN :desde AND :hoy"
        );
        $stmtActSemana->execute([':desde' => $hace7dias, ':hoy' => $hoy]);
        $actividadesSemana = (int)$stmtActSemana->fetchColumn();

        // Actividades pendientes de confirmación
        $stmtPend = $db->query("SELECT COUNT(*) FROM Actividad_Laboral WHERE estadoConfirmacion = 'pendiente'");
        $actPendientes = (int)$stmtPend->fetchColumn();

        // Total pagado
        $stmtPagado = $db->query("SELECT COALESCE(SUM(totalPago),0) FROM Pago WHERE estado = 'pagado'");
        $totalPagado = (float)$stmtPagado->fetchColumn();

        // Pagos pendientes
        $stmtPagosPend = $db->query("SELECT COUNT(*), COALESCE(SUM(totalPago),0) FROM Pago WHERE estado = 'pendiente'");
        $rowPagosPend   = $stmtPagosPend->fetch(PDO::FETCH_NUM);
        $numPagosPend   = (int)$rowPagosPend[0];
        $montoPagosPend = (float)$rowPagosPend[1];

        // Lotes activos (con actividades en los últimos 7 días)
        $stmtLotes = $db->prepare(
            "SELECT COUNT(DISTINCT idLote) FROM Actividad_Laboral WHERE fecha BETWEEN :desde AND :hoy"
        );
        $stmtLotes->execute([':desde' => $hace7dias, ':hoy' => $hoy]);
        $lotesActivos = (int)$stmtLotes->fetchColumn();

        // Últimas 5 actividades
        $stmtRecientes = $db->query(
            "SELECT a.fecha, a.cantidad, a.estadoConfirmacion,
                    t.nombre AS nombreTrabajador, t.documento,
                    c.nombre AS nombreCargo,
                    l.nombre AS nombreLote, l.tamanoHectareas,
                    ta.nombre AS nombreTipo, ta.unidadMedida,
                    v.valorUnitario,
                    (a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada,1)) AS subtotal
             FROM Actividad_Laboral a
             LEFT JOIN Trabajador t      ON a.idTrabajador    = t.idTrabajador
             LEFT JOIN Cargo c           ON t.idCargo         = c.idCargo
             LEFT JOIN Lote l            ON a.idLote          = l.idLote
             LEFT JOIN ValorActividad v  ON a.idValorActividad = v.idValorActividad
             LEFT JOIN Tipo_Actividad ta ON v.idTipoActividad  = ta.idTipoActividad
             ORDER BY a.idActividadLaboral DESC
             LIMIT 5"
        );
        $actRecientes = $stmtRecientes->fetchAll(PDO::FETCH_ASSOC);

        $titulo = "Dashboard Administrador";

        require_once __DIR__ . '/../views/Layouts/header.php';
        require_once __DIR__ . '/../views/Layouts/sidebar.php';
        require_once __DIR__ . '/../views/dashboard/admin.php';
        require_once __DIR__ . '/../views/Layouts/footer.php';
    }
}

$controller = new DashboardController();
$controller->index();
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar o eliminar los roles permitidos
**Síntoma:** El dashboard redirige al login aunque el usuario esté autenticado correctamente.

**Código dañado:**
```php
$rolesPermitidos = ['admin', 'secretaria'];   // 'admin' en lugar de 'administrador'
```

**Código correcto:**
```php
$rolesPermitidos = ['administrador', 'secretaria'];
```

---

### Sabotaje 2: Cambiar `'activo'` en la consulta de trabajadores
**Síntoma:** El contador de trabajadores activos en el dashboard muestra 0 aunque haya trabajadores activos.

**Código dañado:**
```php
$stmtTrab = $db->query("SELECT COUNT(*) FROM Trabajador WHERE estado = 'activos'");
```

**Código correcto:**
```php
$stmtTrab = $db->query("SELECT COUNT(*) FROM Trabajador WHERE estado = 'activo'");
```

---

### Sabotaje 3: Cambiar `'pendiente'` en la consulta de actividades pendientes
**Síntoma:** El contador de actividades pendientes muestra 0 aunque haya actividades sin confirmar.

**Código dañado:**
```php
$stmtPend = $db->query("SELECT COUNT(*) FROM Actividad_Laboral WHERE estadoConfirmacion = 'Pendiente'");
```

**Código correcto:**
```php
$stmtPend = $db->query("SELECT COUNT(*) FROM Actividad_Laboral WHERE estadoConfirmacion = 'pendiente'");
```

---

### Sabotaje 4: Cambiar `'pagado'` en la consulta de total pagado
**Síntoma:** El total pagado en el dashboard muestra $0.00 aunque haya pagos marcados como pagados.

**Código dañado:**
```php
$stmtPagado = $db->query("SELECT COALESCE(SUM(totalPago),0) FROM Pago WHERE estado = 'completado'");
```

**Código correcto:**
```php
$stmtPagado = $db->query("SELECT COALESCE(SUM(totalPago),0) FROM Pago WHERE estado = 'pagado'");
```

---

### Sabotaje 5: Eliminar el `require_once` de header, sidebar o footer
**Síntoma:** El dashboard carga sin estilos, sin menú lateral, o con el HTML incompleto (página rota visualmente).

**Código dañado:**
```php
$titulo = "Dashboard Administrador";
// require_once __DIR__ . '/../views/Layouts/header.php';  ← ELIMINADO
require_once __DIR__ . '/../views/Layouts/sidebar.php';
require_once __DIR__ . '/../views/dashboard/admin.php';
require_once __DIR__ . '/../views/Layouts/footer.php';
```

**Código correcto:**
```php
$titulo = "Dashboard Administrador";
require_once __DIR__ . '/../views/Layouts/header.php';
require_once __DIR__ . '/../views/Layouts/sidebar.php';
require_once __DIR__ . '/../views/dashboard/admin.php';
require_once __DIR__ . '/../views/Layouts/footer.php';
```

---

### Sabotaje 6: Cambiar `PDO::FETCH_NUM` por `PDO::FETCH_ASSOC` en pagos pendientes
**Síntoma:** Error fatal — "Undefined offset: 0" o "Undefined offset: 1" al cargar el dashboard.

**Código dañado:**
```php
$rowPagosPend = $stmtPagosPend->fetch(PDO::FETCH_ASSOC);
$numPagosPend   = (int)$rowPagosPend[0];    // [0] no existe en FETCH_ASSOC
$montoPagosPend = (float)$rowPagosPend[1];  // [1] no existe en FETCH_ASSOC
```

**Código correcto:**
```php
$rowPagosPend   = $stmtPagosPend->fetch(PDO::FETCH_NUM);
$numPagosPend   = (int)$rowPagosPend[0];
$montoPagosPend = (float)$rowPagosPend[1];
```
