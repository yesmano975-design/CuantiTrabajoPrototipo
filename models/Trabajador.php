<?php
// ============================================================
//  CuantiTrabajo — Modelo de Trabajador
//  Archivo: models/Trabajador.php
//  Descripción: CRUD sobre la tabla `Trabajador`.
//  Campos: idTrabajador, nombre, documento, correo, telefono,
//          estado, huella (ignorado por ahora), idCargo
// ============================================================

class Trabajador
{
    private $conn;
    private $tabla = "Trabajador";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // --------------------------------------------------------
    // Verifica si un documento ya existe
    // --------------------------------------------------------
    public function existeDocumento($documento)
    {
        $sql  = "SELECT idTrabajador FROM {$this->tabla} WHERE documento = :documento LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":documento", $documento);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // --------------------------------------------------------
    // Registra un nuevo trabajador
    // --------------------------------------------------------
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
            $stmt->bindParam(":nombre",   $nombre);
            $stmt->bindParam(":apellido", $apellido);
            $stmt->bindParam(":documento",$doc);
            $stmt->bindParam(":correo",   $correo);
            $stmt->bindParam(":telefono", $telefono);
            $stmt->bindParam(":idCargo",  $idCargo, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al registrar trabajador: " . $e->getMessage();
        }
    }

    // --------------------------------------------------------
    // Retorna todos los trabajadores con nombre de cargo (JOIN)
    // --------------------------------------------------------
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

    // --------------------------------------------------------
    // Retorna todos los cargos disponibles (para el <select>)
    // --------------------------------------------------------
    public function obtenerCargos()
    {
        $sql  = "SELECT idCargo, nombre FROM Cargo ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --------------------------------------------------------
    // Retorna todos los trabajadores (sin JOIN, compatibilidad)
    // --------------------------------------------------------
    public function obtenerTodos()
    {
        $sql  = "SELECT idTrabajador, nombre, apellido, documento, correo, telefono, estado, idCargo
                 FROM {$this->tabla}
                 ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --------------------------------------------------------
    // Actualiza datos de un trabajador
    // --------------------------------------------------------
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

    // --------------------------------------------------------
    // Activa o desactiva un trabajador ('activo' / 'inactivo')
    // --------------------------------------------------------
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
?>
