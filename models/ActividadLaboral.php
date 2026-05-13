<?php
// ============================================================
//  CuantiTrabajo — Modelo de Actividad Laboral
//  Archivo: models/ActividadLaboral.php
//  Tablas: Tipo_Actividad | ValorActividad | ActividadLaboral
// ============================================================

class ActividadLaboral
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // ============================================================
    //  TIPO DE ACTIVIDAD
    // ============================================================

    public function registrarTipo($datos)
    {
        try {
            $sql = "INSERT INTO Tipo_Actividad (nombre, descripcion, unidadMedida)
                    VALUES (:nombre, :descripcion, :unidadMedida)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':nombre',       $datos['nombre']);
            $stmt->bindParam(':descripcion',  $datos['descripcion']);
            $stmt->bindParam(':unidadMedida', $datos['unidadMedida']);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al registrar tipo: " . $e->getMessage();
        }
    }

    public function actualizarTipo($id, $datos)
    {
        try {
            $sql = "UPDATE Tipo_Actividad
                    SET nombre = :nombre, descripcion = :descripcion, unidadMedida = :unidadMedida
                    WHERE idTipoActividad = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':nombre',       $datos['nombre']);
            $stmt->bindParam(':descripcion',  $datos['descripcion']);
            $stmt->bindParam(':unidadMedida', $datos['unidadMedida']);
            $stmt->bindParam(':id',           $id, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al actualizar tipo: " . $e->getMessage();
        }
    }

    public function eliminarTipo($id)
    {
        try {
            // Verificar que no tenga valores o actividades vinculadas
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

    public function ultimoIdTipo()
    {
        return (int) $this->conn->lastInsertId();
    }

    public function obtenerTipos()
    {
        $sql  = "SELECT * FROM Tipo_Actividad ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ============================================================
    //  VALOR / TARIFA DE ACTIVIDAD
    // ============================================================

    public function registrarValor($datos)
    {
        try {
            $sql = "INSERT INTO ValorActividad
                        (idTipoActividad, valorUnitario, fechaInicio, fechaFin, estado)
                    VALUES
                        (:idTipoActividad, :valorUnitario, :fechaInicio, :fechaFin, 'activo')";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':idTipoActividad', $datos['idTipoActividad'], PDO::PARAM_INT);
            $stmt->bindParam(':valorUnitario',   $datos['valorUnitario']);
            $stmt->bindParam(':fechaInicio',     $datos['fechaInicio']);
            $stmt->bindParam(':fechaFin',        $datos['fechaFin']);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al registrar tarifa: " . $e->getMessage();
        }
    }

    public function actualizarValor($id, $datos)
    {
        try {
            $sql = "UPDATE ValorActividad
                    SET idTipoActividad = :idTipoActividad,
                        valorUnitario   = :valorUnitario,
                        fechaInicio     = :fechaInicio,
                        fechaFin        = :fechaFin,
                        estado          = :estado
                    WHERE idValorActividad = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':idTipoActividad', $datos['idTipoActividad'], PDO::PARAM_INT);
            $stmt->bindParam(':valorUnitario',   $datos['valorUnitario']);
            $stmt->bindParam(':fechaInicio',     $datos['fechaInicio']);
            $stmt->bindParam(':fechaFin',        $datos['fechaFin']);
            $stmt->bindParam(':estado',          $datos['estado']);
            $stmt->bindParam(':id',              $id, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al actualizar tarifa: " . $e->getMessage();
        }
    }

    public function eliminarValor($id)
    {
        try {
            $check = $this->conn->prepare(
                "SELECT COUNT(*) FROM Actividad_Laboral WHERE idValorActividad = :id"
            );
            $check->bindParam(':id', $id, PDO::PARAM_INT);
            $check->execute();
            if ($check->fetchColumn() > 0) {
                return "No se puede eliminar: tiene actividades laborales asociadas";
            }

            $stmt = $this->conn->prepare("DELETE FROM ValorActividad WHERE idValorActividad = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al eliminar tarifa: " . $e->getMessage();
        }
    }

    public function obtenerValoresConTipo()
    {
        $sql = "SELECT v.idValorActividad, v.valorUnitario, v.fechaInicio, v.fechaFin,
                       v.estado, v.idTipoActividad,
                       t.nombre AS nombreTipo, t.unidadMedida
                FROM ValorActividad v
                LEFT JOIN Tipo_Actividad t ON v.idTipoActividad = t.idTipoActividad
                ORDER BY v.fechaInicio DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Tarifas activas vigentes hoy (para el select al registrar actividad)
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

    // ============================================================
    //  ACTIVIDAD LABORAL
    // ============================================================

    public function eliminarActividad($id)
    {
        try {
            $stmt = $this->conn->prepare(
                "DELETE FROM Actividad_Laboral WHERE idActividadLaboral = :id"
            );
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al eliminar: " . $e->getMessage();
        }
    }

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

    public function actualizarActividad($id, $datos)
    {
        try {
            $sql = "UPDATE Actividad_Laboral
                    SET idValorActividad  = :idValorActividad,
                        idLote            = :idLote,
                        idTrabajador      = :idTrabajador,
                        fecha             = :fecha,
                        cantidad          = :cantidad,
                        numeroPasada      = :numeroPasada,
                        observacion       = :observacion
                    WHERE idActividadLaboral = :id";
            $stmt             = $this->conn->prepare($sql);
            $idValorActividad = (int)$datos['idValorActividad'];
            $idLote           = (int)$datos['idLote'];
            $idTrabajador     = (int)$datos['idTrabajador'];
            $fecha            = $datos['fecha'];
            $cantidad         = (int)$datos['cantidad'];
            $numeroPasada     = (int)($datos['numeroPasada'] ?? 1);
            $observacion      = $datos['observacion'] ?? '';
            $stmt->bindParam(':idValorActividad', $idValorActividad, PDO::PARAM_INT);
            $stmt->bindParam(':idLote',           $idLote,           PDO::PARAM_INT);
            $stmt->bindParam(':idTrabajador',     $idTrabajador,     PDO::PARAM_INT);
            $stmt->bindParam(':fecha',            $fecha);
            $stmt->bindParam(':cantidad',         $cantidad,         PDO::PARAM_INT);
            $stmt->bindParam(':numeroPasada',     $numeroPasada,     PDO::PARAM_INT);
            $stmt->bindParam(':observacion',      $observacion);
            $stmt->bindParam(':id',               $id,               PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al actualizar actividad: " . $e->getMessage();
        }
    }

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
}
?>
