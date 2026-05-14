<?php
// ============================================================
//  CuantiTrabajo — Controlador del Dashboard Administrador
//  Archivo: controllers/DashboardController.php
//  Descripción: Carga todas las métricas del panel principal
//               y renderiza la vista admin.php
//  Acceso: solo administrador
// ============================================================

session_start();

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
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

        // ── Métricas reales ───────────────────────────────────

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

        if ($montoPagosPend == 0) {
            $stmtMonto = $db->query(
                "SELECT COALESCE(SUM(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada,1)),0)
                 FROM Actividad_Laboral a
                 LEFT JOIN ValorActividad v ON a.idValorActividad = v.idValorActividad
                 WHERE a.estadoConfirmacion = 'confirmado'"
            );
            $montoPagosPend = (float)$stmtMonto->fetchColumn();
            $numPagosPend   = 0;
        }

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

        // Distribución por cargo
        $stmtCargos = $db->query(
            "SELECT c.nombre,
                    COUNT(t.idTrabajador)                                 AS total,
                    SUM(CASE WHEN t.estado = 'activo' THEN 1 ELSE 0 END) AS activos
             FROM Trabajador t
             LEFT JOIN Cargo c ON t.idCargo = c.idCargo
             GROUP BY c.nombre
             ORDER BY activos DESC"
        );
        $distCargos   = $stmtCargos->fetchAll(PDO::FETCH_ASSOC);
        $totalParaPct = max(1, array_sum(array_column($distCargos, 'activos')));

        // Pagos pendientes recientes
        $stmtPagosRec = $db->query(
            "SELECT idPago, periodoInicio, periodoFin, totalPago, estado, fechaGeneracion
             FROM Pago WHERE estado = 'pendiente'
             ORDER BY fechaGeneracion DESC LIMIT 3"
        );
        $pagosRecientes = $stmtPagosRec->fetchAll(PDO::FETCH_ASSOC);

        $titulo = "Dashboard Administrador";

        require_once __DIR__ . '/../views/Layouts/header.php';
        require_once __DIR__ . '/../views/Layouts/sidebar.php';
        require_once __DIR__ . '/../views/dashboard/admin.php';
        require_once __DIR__ . '/../views/Layouts/footer.php';
    }
}

// ── Instanciar y ejecutar ─────────────────────────────────────
$controller = new DashboardController();
$controller->index();
?>
