<?php
// ============================================================
//  CuantiTrabajo — Modelo de Pagos
//  Archivo: models/Pago.php
//  Tablas: Pago | Detalle_Pago | ActividadLaboral
// ============================================================

class Pago
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // ── Semanas disponibles con actividades confirmadas ───────
    public function obtenerSemanasConActividades()
    {
        $sql = "SELECT
                    DATE_SUB(a.fecha, INTERVAL (DAYOFWEEK(a.fecha) + 5) % 7 DAY) AS lunes,
                    DATE_ADD(DATE_SUB(a.fecha, INTERVAL (DAYOFWEEK(a.fecha) + 5) % 7 DAY), INTERVAL 5 DAY) AS sabado,
                    COUNT(DISTINCT a.idTrabajador) AS numTrabajadores,
                    COUNT(a.idActividadLaboral)    AS numActividades,
                    SUM(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS totalSemana
                FROM Actividad_Laboral a
                LEFT JOIN ValorActividad v ON a.idValorActividad = v.idValorActividad
                WHERE a.estadoConfirmacion = 'confirmado'
                GROUP BY lunes, sabado
                ORDER BY lunes DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Detalle por trabajador de una semana ──────────────────
    public function obtenerResumenSemana($lunes, $sabado)
    {
        $sql = "SELECT
                    t.idTrabajador,
                    t.nombre        AS nombreTrabajador,
                    c.nombre        AS nombreCargo,
                    COUNT(a.idActividadLaboral) AS numActividades,
                    SUM(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS totalTrabajador
                FROM Actividad_Laboral a
                LEFT JOIN Trabajador     t ON a.idTrabajador     = t.idTrabajador
                LEFT JOIN Cargo          c ON t.idCargo          = c.idCargo
                LEFT JOIN ValorActividad v ON a.idValorActividad = v.idValorActividad
                WHERE a.estadoConfirmacion = 'confirmado'
                  AND a.fecha BETWEEN :lunes AND :sabado
                GROUP BY t.idTrabajador, t.nombre, c.nombre
                ORDER BY t.nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':lunes',  $lunes);
        $stmt->bindParam(':sabado', $sabado);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Actividades detalladas de un trabajador en una semana ─
    public function obtenerActividadesTrabajadorSemana($idTrabajador, $lunes, $sabado)
    {
        $sql = "SELECT
                    a.idActividadLaboral, a.fecha, a.cantidad, a.numeroPasada, a.observacion,
                    l.nombre        AS nombreLote,
                    l.referencia    AS referenciaLote,
                    ta.nombre       AS nombreTipo,
                    ta.unidadMedida,
                    v.valorUnitario,
                    (a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS subtotal
                FROM Actividad_Laboral a
                LEFT JOIN Lote           l  ON a.idLote           = l.idLote
                LEFT JOIN ValorActividad v  ON a.idValorActividad = v.idValorActividad
                LEFT JOIN Tipo_Actividad ta ON v.idTipoActividad  = ta.idTipoActividad
                WHERE a.idTrabajador = :idTrabajador
                  AND a.estadoConfirmacion = 'confirmado'
                  AND a.fecha BETWEEN :lunes AND :sabado
                ORDER BY a.fecha ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':idTrabajador', $idTrabajador, PDO::PARAM_INT);
        $stmt->bindParam(':lunes',  $lunes);
        $stmt->bindParam(':sabado', $sabado);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Verificar si ya existe pago para esa semana ───────────
    public function existePagoSemana($lunes, $sabado)
    {
        $stmt = $this->conn->prepare(
            "SELECT idPago FROM Pago WHERE periodoInicio = :lunes AND periodoFin = :sabado LIMIT 1"
        );
        $stmt->bindParam(':lunes',  $lunes);
        $stmt->bindParam(':sabado', $sabado);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ── Generar pago semanal ──────────────────────────────────
    public function generarPagoSemana($lunes, $sabado)
    {
        try {
            $this->conn->beginTransaction();

            // Calcular total
            $stmtTotal = $this->conn->prepare(
                "SELECT SUM(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS total
                 FROM Actividad_Laboral a
                 LEFT JOIN ValorActividad v ON a.idValorActividad = v.idValorActividad
                 WHERE a.estadoConfirmacion = 'confirmado'
                   AND a.fecha BETWEEN :lunes AND :sabado"
            );
            $stmtTotal->bindParam(':lunes',  $lunes);
            $stmtTotal->bindParam(':sabado', $sabado);
            $stmtTotal->execute();
            $total = $stmtTotal->fetchColumn();

            // Insertar cabecera Pago
            $stmtPago = $this->conn->prepare(
                "INSERT INTO Pago (fechaGeneracion, periodoInicio, periodoFin, totalPago, estado)
                 VALUES (CURDATE(), :lunes, :sabado, :total, 'pendiente')"
            );
            $stmtPago->bindParam(':lunes',  $lunes);
            $stmtPago->bindParam(':sabado', $sabado);
            $stmtPago->bindParam(':total',  $total);
            $stmtPago->execute();
            $idPago = $this->conn->lastInsertId();

            // Insertar detalles
            $stmtActs = $this->conn->prepare(
                "SELECT a.idActividadLaboral, a.cantidad,
                        v.valorUnitario,
                        (a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS subtotal
                 FROM Actividad_Laboral a
                 LEFT JOIN ValorActividad v ON a.idValorActividad = v.idValorActividad
                 WHERE a.estadoConfirmacion = 'confirmado'
                   AND a.fecha BETWEEN :lunes AND :sabado"
            );
            $stmtActs->bindParam(':lunes',  $lunes);
            $stmtActs->bindParam(':sabado', $sabado);
            $stmtActs->execute();
            $actividades = $stmtActs->fetchAll(PDO::FETCH_ASSOC);

            $stmtDet = $this->conn->prepare(
                "INSERT INTO Detalle_Pago (idPago, idActividadLaboral, cantidad, valorUnitario, subtotal)
                 VALUES (:idPago, :idAct, :cantidad, :valorUnitario, :subtotal)"
            );
            foreach ($actividades as $act) {
                $stmtDet->bindParam(':idPago',        $idPago,                PDO::PARAM_INT);
                $stmtDet->bindParam(':idAct',         $act['idActividadLaboral'], PDO::PARAM_INT);
                $stmtDet->bindParam(':cantidad',      $act['cantidad'],       PDO::PARAM_INT);
                $stmtDet->bindParam(':valorUnitario', $act['valorUnitario']);
                $stmtDet->bindParam(':subtotal',      $act['subtotal']);
                $stmtDet->execute();
            }

            $this->conn->commit();
            return $idPago;

        } catch (Exception $e) {
            $this->conn->rollBack();
            return "Error al generar pago: " . $e->getMessage();
        }
    }

    // ── Marcar pago como pagado ───────────────────────────────
    public function marcarComoPagado($idPago)
    {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE Pago SET estado = 'pagado' WHERE idPago = :id"
            );
            $stmt->bindParam(':id', $idPago, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    // ── Historial de pagos generados ─────────────────────────
    public function obtenerHistorialPagos()
    {
        $sql = "SELECT p.idPago, p.fechaGeneracion, p.periodoInicio, p.periodoFin,
                       p.totalPago, p.estado,
                       COUNT(dp.idDetallePago) AS numDetalles
                FROM Pago p
                LEFT JOIN Detalle_Pago dp ON p.idPago = dp.idPago
                GROUP BY p.idPago
                ORDER BY p.fechaGeneracion DESC, p.idPago DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
