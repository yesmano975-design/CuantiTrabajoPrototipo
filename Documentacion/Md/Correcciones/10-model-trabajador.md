# Correcciones — Trabajador.php
**Ruta:** `models/Trabajador.php`

## Código crítico completo

```php
class Trabajador
{
    private $conn;
    private $tabla = "Trabajador";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function existeDocumento($documento)
    {
        $sql  = "SELECT idTrabajador FROM {$this->tabla} WHERE documento = :documento LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":documento", $documento);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function registrar($datos)
    {
        try {
            $sql = "INSERT INTO {$this->tabla}
                        (nombre, apellido, documento, correo, telefono, estado, idCargo)
                    VALUES
                        (:nombre, :apellido, :documento, :correo, :telefono, 'activo', :idCargo)";

            $stmt     = $this->conn->prepare($sql);
            $nombre   = $datos['nombre'];
            $apellido = $datos['apellido'] ?? '';
            $doc      = $datos['documento'];
            $correo   = $datos['correo']   ?? '';
            $telefono = $datos['telefono'] ?? '';
            $idCargo  = (int)$datos['idCargo'];
            $stmt->bindParam(":nombre",    $nombre);
            $stmt->bindParam(":apellido",  $apellido);
            $stmt->bindParam(":documento", $doc);
            $stmt->bindParam(":correo",    $correo);
            $stmt->bindParam(":telefono",  $telefono);
            $stmt->bindParam(":idCargo",   $idCargo, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al registrar trabajador: " . $e->getMessage();
        }
    }

    public function obtenerTodosConCargo()
    {
        $sql  = "SELECT t.idTrabajador, t.nombre, t.apellido, t.documento, t.correo,
                        t.telefono, t.estado, t.idCargo,
                        c.nombre AS nombreCargo
                 FROM {$this->tabla} t
                 LEFT JOIN Cargo c ON t.idCargo = c.idCargo
                 ORDER BY t.nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerCargos()
    {
        $sql  = "SELECT idCargo, nombre FROM Cargo ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerTodos()
    {
        $sql  = "SELECT idTrabajador, nombre, apellido, documento, correo, telefono, estado, idCargo
                 FROM {$this->tabla}
                 ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function actualizar($idTrabajador, $datos)
    {
        try {
            $sql = "UPDATE {$this->tabla}
                    SET nombre = :nombre, apellido = :apellido, documento = :documento,
                        correo = :correo, telefono = :telefono, idCargo = :idCargo
                    WHERE idTrabajador = :idTrabajador";

            $stmt     = $this->conn->prepare($sql);
            $nombre   = $datos['nombre'];
            $apellido = $datos['apellido'] ?? '';
            $doc      = $datos['documento'];
            $correo   = $datos['correo']   ?? '';
            $telefono = $datos['telefono'] ?? '';
            $idCargo  = (int)$datos['idCargo'];
            $stmt->bindParam(":nombre",       $nombre);
            $stmt->bindParam(":apellido",     $apellido);
            $stmt->bindParam(":documento",    $doc);
            $stmt->bindParam(":correo",       $correo);
            $stmt->bindParam(":telefono",     $telefono);
            $stmt->bindParam(":idCargo",      $idCargo, PDO::PARAM_INT);
            $stmt->bindParam(":idTrabajador", $idTrabajador, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al actualizar trabajador: " . $e->getMessage();
        }
    }

    public function cambiarEstado($idTrabajador, $estado)
    {
        try {
            $sql  = "UPDATE {$this->tabla}
                     SET estado = :estado
                     WHERE idTrabajador = :idTrabajador";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(":estado",       $estado,       PDO::PARAM_STR);
            $stmt->bindParam(":idTrabajador", $idTrabajador, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al cambiar estado: " . $e->getMessage();
        }
    }
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar el nombre de la tabla en `$tabla`
**Síntoma:** Error SQL — "Table 'pagos.trabajadores' doesn't exist" en todas las operaciones de trabajadores.

**Código dañado:**
```php
private $tabla = "trabajadores";   // Minúsculas o nombre incorrecto
```

**Código correcto:**
```php
private $tabla = "Trabajador";
```

---

### Sabotaje 2: Cambiar `'activo'` por otro valor en el INSERT de `registrar()`
**Síntoma:** Los nuevos trabajadores se crean como inactivos y no aparecen en las listas de actividades ni en el contador del dashboard.

**Código dañado:**
```php
$sql = "INSERT INTO {$this->tabla}
            (nombre, apellido, documento, correo, telefono, estado, idCargo)
        VALUES
            (:nombre, :apellido, :documento, :correo, :telefono, 'inactivo', :idCargo)";
```

**Código correcto:**
```php
$sql = "INSERT INTO {$this->tabla}
            (nombre, apellido, documento, correo, telefono, estado, idCargo)
        VALUES
            (:nombre, :apellido, :documento, :correo, :telefono, 'activo', :idCargo)";
```

---

### Sabotaje 3: Cambiar `LEFT JOIN` por `JOIN` en `obtenerTodosConCargo()`
**Síntoma:** Los trabajadores sin cargo asignado (idCargo NULL) desaparecen de la lista de trabajadores.

**Código dañado:**
```php
$sql = "SELECT t.idTrabajador, t.nombre, ...
        FROM {$this->tabla} t
        JOIN Cargo c ON t.idCargo = c.idCargo
        ORDER BY t.nombre ASC";
```

**Código correcto:**
```php
$sql = "SELECT t.idTrabajador, t.nombre, ...
        FROM {$this->tabla} t
        LEFT JOIN Cargo c ON t.idCargo = c.idCargo
        ORDER BY t.nombre ASC";
```

---

### Sabotaje 4: Eliminar el `WHERE idTrabajador = :idTrabajador` en `cambiarEstado()`
**Síntoma:** Al activar o desactivar un trabajador, se cambia el estado de TODOS los trabajadores en la base de datos.

**Código dañado:**
```php
$sql = "UPDATE {$this->tabla}
        SET estado = :estado";
        // WHERE idTrabajador = :idTrabajador  ← ELIMINADO
```

**Código correcto:**
```php
$sql = "UPDATE {$this->tabla}
        SET estado = :estado
        WHERE idTrabajador = :idTrabajador";
```

---

### Sabotaje 5: Cambiar `rowCount() > 0` por `rowCount() == 0` en `existeDocumento()`
**Síntoma:** La lógica se invierte — el sistema dice que un documento existe cuando no existe, y viceversa. Se bloquean registros nuevos y se permiten duplicados.

**Código dañado:**
```php
return $stmt->rowCount() == 0;
```

**Código correcto:**
```php
return $stmt->rowCount() > 0;
```
