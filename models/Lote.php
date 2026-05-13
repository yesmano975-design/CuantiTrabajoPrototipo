<?php
// ============================================================
//  CuantiTrabajo — Modelo de Lote
//  Archivo: models/Lote.php
//  Descripción: CRUD sobre la tabla `Lote`.
//  Campos: idLote, nombre, ubicacion, referencia, tamanioHectareas
// ============================================================

class Lote
{
    private $conn;
    private $tabla = "Lote";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // --------------------------------------------------------
    // Verifica si una referencia ya existe
    // --------------------------------------------------------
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

    // --------------------------------------------------------
    // Registra un nuevo lote
    // --------------------------------------------------------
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

    // --------------------------------------------------------
    // Retorna todos los lotes
    // --------------------------------------------------------
    public function obtenerTodos()
    {
        $sql  = "SELECT idLote, nombre, ubicacion, referencia, tamanoHectareas
                 FROM {$this->tabla}
                 ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --------------------------------------------------------
    // Retorna un lote por ID
    // --------------------------------------------------------
    public function obtenerPorId($idLote)
    {
        $sql  = "SELECT * FROM {$this->tabla} WHERE idLote = :idLote LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":idLote", $idLote, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // --------------------------------------------------------
    // Actualiza un lote
    // --------------------------------------------------------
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

    // --------------------------------------------------------
    // Elimina un lote (solo si no tiene actividades asociadas)
    // --------------------------------------------------------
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
?>
