# Correcciones — Pago.php
**Ruta:** `models/Pago.php`

## Código crítico completo

```php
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

    // ── Generar pago semanal (transacción) ────────────────────
    public function generarPagoSemana($lunes, $sabado)
    {
        try {
            $this->conn->beginTransaction();

            // 1. Calcular total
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

            // 2. Insertar cabecera Pago
            $stmtPago = $this->conn->prepare(
                "INSERT INTO Pago (fechaGeneracion, periodoInicio, periodoFin, totalPago, estado)
                 VALUES (CURDATE(), :lunes, :sabado, :total, 'pendiente')"
            );
            $stmtPago->bindParam(':lunes',  $lunes);
            $stmtPago->bindParam(':sabado', $sabado);
            $stmtPago->bindParam(':total',  $total);
            $stmtPago->execute();
            $idPago = $this->conn->lastInsertId();

            // 3. Insertar detalles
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
                $stmtDet->bindParam(':idPago',        $idPago,                    PDO::PARAM_INT);
                $stmtDet->bindParam(':idAct',         $act['idActividadLaboral'], PDO::PARAM_INT);
                $stmtDet->bindParam(':cantidad',      $act['cantidad'],           PDO::PARAM_INT);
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
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar `'confirmado'` por `'pendiente'` en `obtenerSemanasConActividades()`
**Síntoma:** La vista de pagos muestra semanas con actividades pendientes (no confirmadas) como disponibles para generar pago, incluyendo actividades que aún no han sido validadas.

**Código dañado:**
```php
WHERE a.estadoConfirmacion = 'pendiente'
```

**Código correcto:**
```php
WHERE a.estadoConfirmacion = 'confirmado'
```

---

### Sabotaje 2: Eliminar `$this->conn->beginTransaction()` y `$this->conn->commit()`
**Síntoma:** Si falla la inserción de algún detalle de pago, la cabecera `Pago` queda registrada pero sin detalles, generando un pago incompleto e inconsistente en la base de datos.

**Código dañado:**
```php
public function generarPagoSemana($lunes, $sabado)
{
    try {
        // $this->conn->beginTransaction();  ← ELIMINADO

        // ... cálculo e inserciones ...

        // $this->conn->commit();  ← ELIMINADO
        return $idPago;

    } catch (Exception $e) {
        $this->conn->rollBack();
        return "Error al generar pago: " . $e->getMessage();
    }
}
```

**Código correcto:**
```php
public function generarPagoSemana($lunes, $sabado)
{
    try {
        $this->conn->beginTransaction();

        // ... cálculo e inserciones ...

        $this->conn->commit();
        return $idPago;

    } catch (Exception $e) {
        $this->conn->rollBack();
        return "Error al generar pago: " . $e->getMessage();
    }
}
```

---

### Sabotaje 3: Cambiar `'pendiente'` por `'pagado'` en el INSERT de `generarPagoSemana()`
**Síntoma:** Los pagos generados aparecen directamente como "pagado" sin pasar por el proceso de revisión y confirmación manual.

**Código dañado:**
```php
$stmtPago = $this->conn->prepare(
    "INSERT INTO Pago (fechaGeneracion, periodoInicio, periodoFin, totalPago, estado)
     VALUES (CURDATE(), :lunes, :sabado, :total, 'pagado')"
);
```

**Código correcto:**
```php
$stmtPago = $this->conn->prepare(
    "INSERT INTO Pago (fechaGeneracion, periodoInicio, periodoFin, totalPago, estado)
     VALUES (CURDATE(), :lunes, :sabado, :total, 'pendiente')"
);
```

---

### Sabotaje 4: Cambiar `'pagado'` en `marcarComoPagado()`
**Síntoma:** Al marcar un pago como pagado, el estado se guarda con un valor diferente. El dashboard no lo cuenta en el total pagado y el historial muestra el estado incorrecto.

**Código dañado:**
```php
$stmt = $this->conn->prepare(
    "UPDATE Pago SET estado = 'completado' WHERE idPago = :id"
);
```

**Código correcto:**
```php
$stmt = $this->conn->prepare(
    "UPDATE Pago SET estado = 'pagado' WHERE idPago = :id"
);
```

---

### Sabotaje 5: Cambiar la fórmula del total en `generarPagoSemana()`
**Síntoma:** El total del pago generado no coincide con la suma de los subtotales de las actividades — el monto en la cabecera `Pago` es incorrecto.

**Código dañado:**
```php
"SELECT SUM(a.cantidad * v.valorUnitario) AS total
 FROM Actividad_Laboral a
 LEFT JOIN ValorActividad v ON a.idValorActividad = v.idValorActividad
 WHERE a.estadoConfirmacion = 'confirmado'
   AND a.fecha BETWEEN :lunes AND :sabado"
```

**Código correcto:**
```php
"SELECT SUM(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS total
 FROM Actividad_Laboral a
 LEFT JOIN ValorActividad v ON a.idValorActividad = v.idValorActividad
 WHERE a.estadoConfirmacion = 'confirmado'
   AND a.fecha BETWEEN :lunes AND :sabado"
```
