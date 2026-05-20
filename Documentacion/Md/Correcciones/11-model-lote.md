# Correcciones — Lote.php
**Ruta:** `models/Lote.php`

## Código crítico completo

```php
class Lote
{
    private $conn;
    private $tabla = "Lote";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function existeReferencia($referencia, $excluirId = null)
    {
        $sql  = "SELECT idLote FROM {$this->tabla} WHERE referencia = :referencia";
        if ($excluirId) {
            $sql .= " AND idLote != :excluirId";
        }
        $sql .= " LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":referencia", $referencia);
        if ($excluirId) {
            $stmt->bindParam(":excluirId", $excluirId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function registrar($datos)
    {
        try {
            $sql = "INSERT INTO {$this->tabla}
                        (nombre, ubicacion, referencia, tamanoHectareas)
                    VALUES
                        (:nombre, :ubicacion, :referencia, :tamanoHectareas)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(":nombre",          $datos['nombre']);
            $stmt->bindParam(":ubicacion",       $datos['ubicacion']);
            $stmt->bindParam(":referencia",      $datos['referencia']);
            $stmt->bindParam(":tamanoHectareas", $datos['tamanioHectareas']);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al registrar lote: " . $e->getMessage();
        }
    }

    public function obtenerTodos()
    {
        $sql  = "SELECT idLote, nombre, ubicacion, referencia, tamanoHectareas
                 FROM {$this->tabla}
                 ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($idLote)
    {
        $sql  = "SELECT * FROM {$this->tabla} WHERE idLote = :idLote LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":idLote", $idLote, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function actualizar($idLote, $datos)
    {
        try {
            $sql = "UPDATE {$this->tabla}
                    SET nombre          = :nombre,
                        ubicacion       = :ubicacion,
                        referencia      = :referencia,
                        tamanoHectareas = :tamanoHectareas
                    WHERE idLote = :idLote";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(":nombre",          $datos['nombre']);
            $stmt->bindParam(":ubicacion",       $datos['ubicacion']);
            $stmt->bindParam(":referencia",      $datos['referencia']);
            $stmt->bindParam(":tamanoHectareas", $datos['tamanioHectareas']);
            $stmt->bindParam(":idLote",          $idLote, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al actualizar lote: " . $e->getMessage();
        }
    }

    public function eliminar($idLote)
    {
        try {
            // Verificar que no tenga actividades laborales vinculadas
            $check = $this->conn->prepare(
                "SELECT COUNT(*) FROM Actividad_Laboral WHERE idLote = :idLote"
            );
            $check->bindParam(":idLote", $idLote, PDO::PARAM_INT);
            $check->execute();

            if ($check->fetchColumn() > 0) {
                return "No se puede eliminar: el lote tiene actividades laborales registradas";
            }

            $sql  = "DELETE FROM {$this->tabla} WHERE idLote = :idLote";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(":idLote", $idLote, PDO::PARAM_INT);
            $stmt->execute();
            return true;

        } catch (Exception $e) {
            return "Error al eliminar lote: " . $e->getMessage();
        }
    }
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar el nombre del campo en el INSERT (`tamanoHectareas` vs `tamanioHectareas`)
**Síntoma:** Error SQL — "Column 'tamanioHectareas' not found" al registrar un lote. El campo en la BD se llama `tamanoHectareas` (sin la 'i').

**Código dañado:**
```php
$stmt->bindParam(":tamanoHectareas", $datos['tamanoHectareas']);
// El array $datos usa la clave 'tamanioHectareas' (con 'i') pero el bind usa 'tamanoHectareas'
```

**Nota importante:** El controlador envía la clave `'tamanioHectareas'` (con 'i') en el array `$datos`, pero el modelo hace el bind al parámetro `:tamanoHectareas` (sin 'i') que corresponde al campo real de la BD. Esta asimetría es intencional y debe mantenerse exactamente así.

**Código correcto:**
```php
$stmt->bindParam(":tamanoHectareas", $datos['tamanioHectareas']);
//                 ↑ campo BD (sin i)   ↑ clave del array (con i)
```

---

### Sabotaje 2: Eliminar la verificación de actividades en `eliminar()`
**Síntoma:** Se pueden eliminar lotes que tienen actividades laborales registradas, dejando registros huérfanos en la tabla `Actividad_Laboral` y rompiendo los cálculos de pagos.

**Código dañado:**
```php
public function eliminar($idLote)
{
    try {
        // $check = ... ← BLOQUE DE VERIFICACIÓN ELIMINADO

        $sql  = "DELETE FROM {$this->tabla} WHERE idLote = :idLote";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":idLote", $idLote, PDO::PARAM_INT);
        $stmt->execute();
        return true;
    }
```

**Código correcto:**
```php
    $check = $this->conn->prepare(
        "SELECT COUNT(*) FROM Actividad_Laboral WHERE idLote = :idLote"
    );
    $check->bindParam(":idLote", $idLote, PDO::PARAM_INT);
    $check->execute();

    if ($check->fetchColumn() > 0) {
        return "No se puede eliminar: el lote tiene actividades laborales registradas";
    }
```

---

### Sabotaje 3: Eliminar el parámetro `$excluirId` en `existeReferencia()`
**Síntoma:** Al editar un lote sin cambiar la referencia, el sistema siempre dice "Referencia duplicada" porque encuentra el propio lote en la búsqueda.

**Código dañado:**
```php
public function existeReferencia($referencia)   // Sin $excluirId
{
    $sql  = "SELECT idLote FROM {$this->tabla} WHERE referencia = :referencia LIMIT 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(":referencia", $referencia);
    $stmt->execute();
    return $stmt->rowCount() > 0;
}
```

**Código correcto:**
```php
public function existeReferencia($referencia, $excluirId = null)
{
    $sql  = "SELECT idLote FROM {$this->tabla} WHERE referencia = :referencia";
    if ($excluirId) {
        $sql .= " AND idLote != :excluirId";
    }
    $sql .= " LIMIT 1";

    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(":referencia", $referencia);
    if ($excluirId) {
        $stmt->bindParam(":excluirId", $excluirId, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->rowCount() > 0;
}
```

---

### Sabotaje 4: Eliminar el `WHERE idLote = :idLote` en `actualizar()`
**Síntoma:** Al editar un lote, se actualizan TODOS los lotes de la base de datos con los mismos datos.

**Código dañado:**
```php
$sql = "UPDATE {$this->tabla}
        SET nombre          = :nombre,
            ubicacion       = :ubicacion,
            referencia      = :referencia,
            tamanoHectareas = :tamanoHectareas";
        // WHERE idLote = :idLote  ← ELIMINADO
```

**Código correcto:**
```php
$sql = "UPDATE {$this->tabla}
        SET nombre          = :nombre,
            ubicacion       = :ubicacion,
            referencia      = :referencia,
            tamanoHectareas = :tamanoHectareas
        WHERE idLote = :idLote";
```
