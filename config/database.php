<?php
// ============================================================
//  CuantiTrabajo — Conexión a la base de datos
//  Archivo: config/database.php
//  Descripción: Clase PDO para conectar con MySQL.
// ============================================================

class Database
{
    // --------------------------------------------------------
    // CONFIGURA AQUÍ TUS DATOS DE CONEXIÓN
    // --------------------------------------------------------
    private $host     = "127.0.0.1";
    private $port     = "3320";
    private $db_name  = "pagos";
    private $username = "root";
    private $password = "";
    // --------------------------------------------------------

    public $conn;

    public function conectar()
    {
        $this->conn = null;

        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset=utf8mb4";

            $this->conn = new PDO($dsn, $this->username, $this->password);

            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        } catch (PDOException $e) {
            // En producción puedes redirigir a una vista de error en lugar de mostrarlo
            die("Error de conexión: " . $e->getMessage());
        }

        return $this->conn;
    }
}
?>
