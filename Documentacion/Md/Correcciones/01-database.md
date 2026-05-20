# Correcciones — database.php
**Ruta:** `config/database.php`

## Código crítico completo

```php
class Database
{
    private $host     = "127.0.0.1";
    private $port     = "3320";
    private $db_name  = "pagos";
    private $username = "root";
    private $password = "";

    public $conn;

    public function conectar()
    {
        $this->conn = null;

        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset=utf8mb4";

            $this->conn = new PDO($dsn, $this->username, $this->password);

            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        } catch (PDOException $e) {
            error_log("DB Error: " . $e->getMessage());
            die("Error de conexión con la base de datos. Contacta al administrador.");
        }

        return $this->conn;
    }
}
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar el puerto de conexión
**Síntoma:** Pantalla en blanco o mensaje "Error de conexión con la base de datos. Contacta al administrador." en todas las páginas del sistema.

**Código dañado:**
```php
private $port = "3306";   // Puerto estándar de MySQL — INCORRECTO para Laragon
```

**Código correcto:**
```php
private $port = "3320";   // Puerto que usa Laragon por defecto
```

---

### Sabotaje 2: Cambiar el nombre de la base de datos
**Síntoma:** "Error de conexión con la base de datos" o errores SQL de tabla no encontrada en todas las páginas.

**Código dañado:**
```php
private $db_name = "cuantitrabajo";
```

**Código correcto:**
```php
private $db_name = "pagos";
```

---

### Sabotaje 3: Cambiar el host
**Síntoma:** "Error de conexión con la base de datos" inmediatamente al cargar cualquier página.

**Código dañado:**
```php
private $host = "localhost";
```

**Código correcto:**
```php
private $host = "127.0.0.1";
```

---

### Sabotaje 4: Eliminar el `return $this->conn`
**Síntoma:** Error fatal de PHP — "Call to a member function prepare() on null" en cualquier controlador.

**Código dañado:**
```php
    public function conectar()
    {
        $this->conn = null;
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            error_log("DB Error: " . $e->getMessage());
            die("Error de conexión con la base de datos. Contacta al administrador.");
        }
        // return $this->conn;  ← LÍNEA ELIMINADA
    }
```

**Código correcto:**
```php
    public function conectar()
    {
        $this->conn = null;
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            error_log("DB Error: " . $e->getMessage());
            die("Error de conexión con la base de datos. Contacta al administrador.");
        }
        return $this->conn;
    }
```

---

### Sabotaje 5: Eliminar el atributo ERRMODE_EXCEPTION
**Síntoma:** Los errores SQL silenciosos no se capturan; las operaciones fallan sin mensaje de error visible, los datos no se guardan pero no aparece ningún aviso.

**Código dañado:**
```php
$this->conn = new PDO($dsn, $this->username, $this->password);
// $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); ← ELIMINADO
```

**Código correcto:**
```php
$this->conn = new PDO($dsn, $this->username, $this->password);
$this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
```

---

### Sabotaje 6: Romper el DSN (quitar el punto y coma entre parámetros)
**Síntoma:** "Error de conexión con la base de datos" al cargar cualquier página.

**Código dañado:**
```php
$dsn = "mysql:host={$this->host}port={$this->port}dbname={$this->db_name}charset=utf8mb4";
```

**Código correcto:**
```php
$dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset=utf8mb4";
```
