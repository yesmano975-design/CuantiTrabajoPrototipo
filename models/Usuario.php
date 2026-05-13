<?php
// ============================================================
//  CuantiTrabajo — Modelo de Usuario
//  Tabla: Usuario | Rol
// ============================================================

class Usuario
{
    private $conn;
    private $tabla = "Usuario";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function existeCorreo($email)
    {
        $stmt = $this->conn->prepare(
            "SELECT idUsuario FROM {$this->tabla} WHERE email = :email LIMIT 1"
        );
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function obtenerPorEmail($email)
    {
        $sql = "SELECT u.*, r.nombre AS nombreRol
                FROM {$this->tabla} u
                LEFT JOIN Rol r ON u.idRol = r.idRol
                WHERE u.email = :email AND u.estado = 'activo'
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function registrar($datos)
    {
        try {
            $sql = "INSERT INTO {$this->tabla}
                        (nombre, apellido, email, password, telefono, estado, idRol)
                    VALUES
                        (:nombre, :apellido, :email, :password, :telefono, 'activo', :idRol)";
            $stmt     = $this->conn->prepare($sql);
            $nombre   = $datos['nombre'];
            $apellido = $datos['apellido'] ?? '';
            $email    = $datos['email'];
            $password = $datos['password'];
            $telefono = $datos['telefono'] ?? '';
            $idRol    = (int)($datos['idRol'] ?? 2);
            $stmt->bindParam(":nombre",   $nombre);
            $stmt->bindParam(":apellido", $apellido);
            $stmt->bindParam(":email",    $email);
            $stmt->bindParam(":password", $password);
            $stmt->bindParam(":telefono", $telefono);
            $stmt->bindParam(":idRol",    $idRol, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al registrar: " . $e->getMessage();
        }
    }

    public function obtenerTodos()
    {
        $sql = "SELECT u.idUsuario, u.nombre, u.apellido, u.email,
                       u.telefono, u.estado, r.nombre AS nombreRol, u.idRol
                FROM {$this->tabla} u
                LEFT JOIN Rol r ON u.idRol = r.idRol
                ORDER BY u.idUsuario DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($idUsuario)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->tabla} WHERE idUsuario = :id LIMIT 1"
        );
        $stmt->bindParam(":id", $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerRoles()
    {
        $stmt = $this->conn->prepare("SELECT idRol, nombre FROM Rol ORDER BY nombre ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function actualizar($idUsuario, $datos)
    {
        try {
            $sql = "UPDATE {$this->tabla}
                    SET nombre = :nombre, apellido = :apellido,
                        telefono = :telefono, idRol = :idRol";
            if (!empty($datos['password'])) {
                $sql .= ", password = :password";
            }
            $sql .= " WHERE idUsuario = :idUsuario";

            $stmt     = $this->conn->prepare($sql);
            $nombre   = $datos['nombre'];
            $apellido = $datos['apellido'] ?? '';
            $telefono = $datos['telefono'] ?? '';
            $idRol    = (int)($datos['idRol'] ?? 2);
            $stmt->bindParam(":nombre",    $nombre);
            $stmt->bindParam(":apellido",  $apellido);
            $stmt->bindParam(":telefono",  $telefono);
            $stmt->bindParam(":idRol",     $idRol, PDO::PARAM_INT);
            $stmt->bindParam(":idUsuario", $idUsuario, PDO::PARAM_INT);
            if (!empty($datos['password'])) {
                $stmt->bindParam(":password", $datos['password']);
            }
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error al actualizar: " . $e->getMessage();
        }
    }

    public function cambiarEstado($idUsuario, $estado)
    {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE {$this->tabla} SET estado = :estado WHERE idUsuario = :id"
            );
            $stmt->bindParam(":estado", $estado);
            $stmt->bindParam(":id",     $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}
?>
