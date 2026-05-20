# Correcciones — ActividadLaboral.php
**Ruta:** `models/ActividadLaboral.php`

## Código crítico completo

```php
class ActividadLaboral
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // ── Registrar actividad laboral ───────────────────────────
    public function registrarActividad($datos)
    {
        try {
            $sql = "INSERT INTO Actividad_Laboral
                        (idValorActividad, idLote, idTrabajador, idUsuario, fecha,
                         cantidad, numeroPasada, observacion, estadoConfirmacion)
                    VALUES
                        (:idValorActividad, :idLote, :idTrabajador, :idUsuario, :fecha,
                         :cantidad, :numeroPasada, :observacion, 'pendiente')";
            $stmt             = $this->conn->prepare($sql);
            $idValorActividad = (int)$datos['idValorActividad'];
            $idLote           = (int)$datos['idLote'];
            $idTrabajador     = (int)$datos['idTrabajador'];
            $idUsuario        = (int)($datos['idUsuario'] ?? 1);
            $fecha            = $datos['fecha'];
            $cantidad         = (int)$datos['cantidad'];
            $numeroPasada     = (int)($datos['numeroPasada'] ?? 1);
            $observacion      = $datos['observacion'] ?? '';
            $stmt->bindParam(':idValorActividad', $idValorActividad, PDO::PARAM_INT);
            $stmt->bindParam(':idLote',           $idLote,           PDO::PARAM_INT);
            $stmt->bindParam(':idTrabajador',     $idTrabajador,     PDO::PARAM_INT);
            $stmt->bindParam(':idUsuario',        $idUsuario,        PDO::PARAM_INT);
            $stmt->bindParam(':fecha',            $fecha);
            $stmt->bindParam(':cantidad',         $cantidad,         PDO::PARAM_INT);
            $stmt->bindParam(':numeroPasada',     $numeroPasada,     PDO::PARAM_INT);
            $stmt->bindParam(':observacion',      $observacion);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al registrar actividad: " . $e->getMessage();
        }
    }

    // ── Cambiar estado de confirmación ────────────────────────
    public function cambiarEstadoActividad($id, $estado)
    {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE Actividad_Laboral SET estadoConfirmacion = :estado WHERE idActividadLaboral = :id"
            );
            $stmt->bindParam(':estado', $estado);
            $stmt->bindParam(':id',     $id, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al cambiar estado: " . $e->getMessage();
        }
    }

    // ── Obtener tarifas activas vigentes hoy ──────────────────
    public function obtenerValoresActivos()
    {
        $sql = "SELECT v.idValorActividad, v.valorUnitario, v.fechaInicio, v.fechaFin,
                       t.nombre AS nombreTipo, t.unidadMedida
                FROM ValorActividad v
                LEFT JOIN Tipo_Actividad t ON v.idTipoActividad = t.idTipoActividad
                WHERE v.estado = 'activo'
                  AND v.fechaInicio <= CURDATE()
                  AND (v.fechaFin IS NULL OR v.fechaFin >= CURDATE())
                ORDER BY t.nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Obtener todas las actividades con JOINs ───────────────
    public function obtenerActividadesCompletas()
    {
        $sql = "SELECT a.idActividadLaboral, a.fecha, a.cantidad, a.numeroPasada,
                       a.observacion, a.estadoConfirmacion,
                       a.idValorActividad, a.idLote, a.idTrabajador,
                       t.nombre  AS nombreTrabajador,
                       c.nombre  AS nombreCargo,
                       l.nombre  AS nombreLote,
                       l.referencia AS referenciaLote,
                       ta.nombre AS nombreTipo,
                       ta.unidadMedida,
                       v.valorUnitario,
                       (a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS subtotal
                FROM Actividad_Laboral a
                LEFT JOIN Trabajador     t  ON a.idTrabajador     = t.idTrabajador
                LEFT JOIN Cargo          c  ON t.idCargo          = c.idCargo
                LEFT JOIN Lote           l  ON a.idLote           = l.idLote
                LEFT JOIN ValorActividad v  ON a.idValorActividad = v.idValorActividad
                LEFT JOIN Tipo_Actividad ta ON v.idTipoActividad  = ta.idTipoActividad
                ORDER BY a.fecha DESC, a.idActividadLaboral DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Verificar tarifas antes de eliminar tipo ──────────────
    public function eliminarTipo($id)
    {
        try {
            $check = $this->conn->prepare(
                "SELECT COUNT(*) FROM ValorActividad WHERE idTipoActividad = :id"
            );
            $check->bindParam(':id', $id, PDO::PARAM_INT);
            $check->execute();
            if ($check->fetchColumn() > 0) {
                return "No se puede eliminar: tiene tarifas asociadas";
            }

            $stmt = $this->conn->prepare("DELETE FROM Tipo_Actividad WHERE idTipoActividad = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al eliminar tipo: " . $e->getMessage();
        }
    }
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar `'pendiente'` en el INSERT de `registrarActividad()`
**Síntoma:** Las nuevas actividades se crean con estado `'confirmado'` directamente, saltándose el proceso de revisión y pudiendo incluirse en pagos sin validación.

**Código dañado:**
```php
$sql = "INSERT INTO Actividad_Laboral
            (..., estadoConfirmacion)
        VALUES
            (..., 'confirmado')";   // Debería ser 'pendiente'
```

**Código correcto:**
```php
$sql = "INSERT INTO Actividad_Laboral
            (..., estadoConfirmacion)
        VALUES
            (..., 'pendiente')";
```

---

### Sabotaje 2: Cambiar la fórmula del subtotal en `obtenerActividadesCompletas()`
**Síntoma:** Los subtotales mostrados en la lista de actividades son incorrectos — no multiplican por `numeroPasada`, mostrando montos menores a los reales.

**Código dañado:**
```php
(a.cantidad * v.valorUnitario) AS subtotal
```

**Código correcto:**
```php
(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS subtotal
```

---

### Sabotaje 3: Cambiar `v.estado = 'activo'` en `obtenerValoresActivos()`
**Síntoma:** En el formulario de registro de actividades aparecen tarifas desactivadas o vencidas, permitiendo registrar actividades con tarifas inválidas.

**Código dañado:**
```php
WHERE v.estado = 'inactivo'
  AND v.fechaInicio <= CURDATE()
  AND (v.fechaFin IS NULL OR v.fechaFin >= CURDATE())
```

**Código correcto:**
```php
WHERE v.estado = 'activo'
  AND v.fechaInicio <= CURDATE()
  AND (v.fechaFin IS NULL OR v.fechaFin >= CURDATE())
```

---

### Sabotaje 4: Eliminar la verificación de tarifas en `eliminarTipo()`
**Síntoma:** Se pueden eliminar tipos de actividad que tienen tarifas asociadas, dejando registros huérfanos en `ValorActividad` y rompiendo los cálculos de pagos.

**Código dañado:**
```php
public function eliminarTipo($id)
{
    try {
        // $check = ... ← BLOQUE DE VERIFICACIÓN ELIMINADO

        $stmt = $this->conn->prepare("DELETE FROM Tipo_Actividad WHERE idTipoActividad = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return true;
    }
```

**Código correcto:**
```php
    $check = $this->conn->prepare(
        "SELECT COUNT(*) FROM ValorActividad WHERE idTipoActividad = :id"
    );
    $check->bindParam(':id', $id, PDO::PARAM_INT);
    $check->execute();
    if ($check->fetchColumn() > 0) {
        return "No se puede eliminar: tiene tarifas asociadas";
    }
```

---

### Sabotaje 5: Eliminar el `WHERE idActividadLaboral = :id` en `cambiarEstadoActividad()`
**Síntoma:** Al confirmar o rechazar una actividad, se cambia el estado de TODAS las actividades en la base de datos.

**Código dañado:**
```php
$stmt = $this->conn->prepare(
    "UPDATE Actividad_Laboral SET estadoConfirmacion = :estado"
    // WHERE idActividadLaboral = :id  ← ELIMINADO
);
$stmt->bindParam(':estado', $estado);
$stmt->execute();
```

**Código correcto:**
```php
$stmt = $this->conn->prepare(
    "UPDATE Actividad_Laboral SET estadoConfirmacion = :estado WHERE idActividadLaboral = :id"
);
$stmt->bindParam(':estado', $estado);
$stmt->bindParam(':id',     $id, PDO::PARAM_INT);
$stmt->execute();
```
