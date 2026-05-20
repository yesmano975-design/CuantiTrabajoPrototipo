# 11 — Guía de Diagnóstico y Solución de Errores

Esta guía cubre los sabotajes más comunes por módulo. Para cada síntoma visible se indica la causa probable y la corrección exacta.

---

## LOGIN

### Síntoma: "Usuario no encontrado" aunque el usuario existe
**Causa probable:** `obtenerPorEmail()` en `models/Usuario.php` tiene un filtro `AND estado = 'activo'` o el JOIN con Rol fue eliminado.

**Verificar en `models/Usuario.php`:**
```php
// DEBE tener este JOIN y este WHERE
$sql = "SELECT u.*, r.nombre AS nombreRol
        FROM Usuario u
        LEFT JOIN Rol r ON u.idRol = r.idRol
        WHERE u.email = :email AND u.estado = 'activo'
        LIMIT 1";
```

---

### Síntoma: "Contraseña incorrecta" aunque es correcta
**Causa probable:** Se cambió `password_verify()` por comparación directa, o se borró el hash de la BD.

**Verificar en `controllers/AuthController.php`:**
```php
// DEBE usar password_verify, NO comparación directa
if (!password_verify($password, $usuario['password'])) { ... }
// MAL: if ($password !== $usuario['password']) { ... }
```

**Si el hash fue borrado en la BD**, restaurar con:
```sql
UPDATE Usuario
SET password = '$2y$10$X0qNb03p6tmwEwaBVqowgeAO0d4.qo3AdMsnVeLRi5zTsb2svYqWC'
WHERE email = 'admin@cuantitrabajo.com';
-- Contraseña: Admin2026*
```

---

### Síntoma: Login redirige a página en blanco o error 404
**Causa probable:** La ruta de redirección fue cambiada.

**Verificar en `controllers/AuthController.php`:**
```php
// DEBE redirigir al controlador, no a la vista
header("Location: /CuantiTrabajoPrototipo/controllers/DashboardController.php");
// MAL: header("Location: ../views/dashboard/admin.php");
```

---

### Síntoma: La sesión no persiste, redirige al login en cada clic
**Causa probable:** Se eliminó `session_start()` o se cambió el nombre de la clave de sesión.

**Verificar que TODOS los controladores tengan al inicio:**
```php
session_start();
// Y que la clave sea exactamente 'usuario'
$_SESSION['usuario']['rol']
// MAL: $_SESSION['user']['rol'] o $_SESSION['admin']['rol']
```

---

## REGISTRO DE USUARIOS

### Síntoma: El formulario de registro no guarda nada / redirige sin crear
**Causa probable:** El `action` del formulario fue cambiado o `UsuarioController.php` fue modificado.

**Verificar en `views/usuarios/registre.php`:**
```html
<!-- DEBE apuntar al controlador -->
<form action="../../controllers/UsuarioController.php" method="POST">
```

**Verificar en `controllers/UsuarioController.php`:**
```php
// El rol por defecto DEBE ser 2 (secretaria)
$datos = [
    'idRol' => 2,
    'password' => password_hash($password, PASSWORD_DEFAULT),
    ...
];
```

---

### Síntoma: "Correo ya registrado" aunque no existe
**Causa probable:** `existeCorreo()` fue modificado para siempre retornar `true`.

**Verificar en `models/Usuario.php`:**
```php
public function existeCorreo($email)
{
    $stmt = $this->conn->prepare(
        "SELECT idUsuario FROM Usuario WHERE email = :email LIMIT 1"
    );
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC); // retorna false si no existe
}
```

---

## TRABAJADORES

### Síntoma: La tabla de trabajadores aparece vacía aunque hay datos en la BD
**Causa probable:** `obtenerTodosConCargo()` fue modificado con un WHERE incorrecto o el JOIN fue roto.

**Verificar en `models/Trabajador.php`:**
```php
public function obtenerTodosConCargo()
{
    $sql = "SELECT t.*, c.nombre AS nombreCargo
            FROM Trabajador t
            LEFT JOIN Cargo c ON t.idCargo = c.idCargo
            ORDER BY t.nombre ASC";
    // DEBE ser LEFT JOIN, no INNER JOIN (para no perder trabajadores sin cargo)
}
```

---

### Síntoma: No se puede crear trabajador — "Documento existente" siempre
**Causa probable:** `existeDocumento()` fue modificado para siempre retornar `true`.

**Verificar en `models/Trabajador.php`:**
```php
public function existeDocumento($documento)
{
    $stmt = $this->conn->prepare(
        "SELECT idTrabajador FROM Trabajador WHERE documento = :documento LIMIT 1"
    );
    $stmt->bindParam(':documento', $documento);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC); // false = no existe = puede crear
}
```

---

### Síntoma: El select de cargos aparece vacío en el modal
**Causa probable:** `obtenerCargos()` fue modificado o la tabla Cargo está vacía.

**Verificar en `controllers/TrabajadorController.php` método `index()`:**
```php
// DEBE tener la lógica de auto-insertar cargos si están vacíos
if (empty($cargos)) {
    $cargosBase = [
        [1, 'Tractorista', '...'],
        [2, 'Abonador',    '...'],
        [3, 'Fumigador',   '...'],
        [4, 'Regador',     '...'],
    ];
    // INSERT IGNORE INTO Cargo ...
}
```

**O restaurar directamente en la BD:**
```sql
INSERT IGNORE INTO Cargo (idCargo, nombre, descripcion) VALUES
  (1, 'Tractorista', 'Operador de maquinaria agrícola y tractores'),
  (2, 'Abonador',    'Aplicación de abonos y fertilizantes en campo'),
  (3, 'Fumigador',   'Aplicación de pesticidas y control fitosanitario'),
  (4, 'Regador',     'Gestión y operación de sistemas de riego');
```

---

## LOTES

### Síntoma: No se puede eliminar un lote — error aunque no tiene actividades
**Causa probable:** `eliminar()` fue modificado para siempre retornar un error.

**Verificar en `models/Lote.php`:**
```php
public function eliminar($id)
{
    try {
        // Primero verifica actividades
        $check = $this->conn->prepare(
            "SELECT COUNT(*) FROM Actividad_Laboral WHERE idLote = :id"
        );
        $check->bindParam(':id', $id, PDO::PARAM_INT);
        $check->execute();
        if ($check->fetchColumn() > 0) {
            return "No se puede eliminar: tiene actividades asociadas";
        }
        // Luego elimina
        $stmt = $this->conn->prepare("DELETE FROM Lote WHERE idLote = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return true;
    } catch (Exception $e) { ... }
}
```

---

### Síntoma: "Referencia duplicada" al editar aunque la referencia no cambió
**Causa probable:** `existeReferencia()` no está excluyendo el propio lote al editar.

**Verificar en `models/Lote.php`:**
```php
public function existeReferencia($referencia, $excluirId = null)
{
    $sql = "SELECT idLote FROM Lote WHERE referencia = :referencia";
    if ($excluirId) {
        $sql .= " AND idLote != :excluirId"; // ESTA LÍNEA ES CRÍTICA
    }
    ...
}
```

---

## ACTIVIDADES LABORALES

### Síntoma: El subtotal siempre da 0 o es incorrecto
**Causa probable:** La fórmula en `obtenerActividadesCompletas()` fue modificada.

**Verificar en `models/ActividadLaboral.php`:**
```php
// La fórmula DEBE ser:
(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS subtotal
// MAL: (a.cantidad * v.valorUnitario) AS subtotal  ← ignora pasadas
// MAL: (a.cantidad + v.valorUnitario) AS subtotal  ← suma en vez de multiplicar
```

---

### Síntoma: El select de tarifas aparece vacío al registrar actividad
**Causa probable:** `obtenerValoresActivos()` fue modificado o las tarifas tienen `estado = 'inactivo'`.

**Verificar en `models/ActividadLaboral.php`:**
```php
public function obtenerValoresActivos()
{
    $sql = "SELECT ... FROM ValorActividad v
            LEFT JOIN Tipo_Actividad t ON v.idTipoActividad = t.idTipoActividad
            WHERE v.estado = 'activo'           -- DEBE estar
              AND v.fechaInicio <= CURDATE()    -- DEBE estar
              AND (v.fechaFin IS NULL OR v.fechaFin >= CURDATE())"; // DEBE estar
}
```

**Verificar en la BD:**
```sql
SELECT * FROM ValorActividad WHERE estado = 'activo';
-- Si está vacío, las tarifas fueron desactivadas. Restaurar:
UPDATE ValorActividad SET estado = 'activo';
```

---

### Síntoma: No se puede confirmar una actividad — el botón no hace nada o da error
**Causa probable:** La acción `cambiarEstado` fue eliminada del switch en `ActividadController.php`.

**Verificar en `controllers/ActividadController.php` al final del archivo:**
```php
switch ($accion) {
    case 'cambiarEstado':   $ctrl->cambiarEstado();      break; // DEBE existir
    ...
}
```

**Y que los estados válidos incluyan 'confirmado':**
```php
$estadosValidos = ['pendiente', 'confirmado', 'rechazado']; // los 3 DEBEN estar
```

---

## TARIFAS

### Síntoma: Al crear una tarifa, se crea el tipo pero no el valor (precio)
**Causa probable:** El segundo paso de `crearTipoConTarifa()` fue eliminado.

**Verificar en `controllers/ActividadController.php`:**
```php
public function crearTipoConTarifa()
{
    // Paso 1: crear tipo
    $r = $this->model->registrarTipo(...);

    // Paso 2: DEBE existir — obtener ID y crear tarifa
    $idTipoActividad = $this->model->ultimoIdTipo(); // CRÍTICO
    $r2 = $this->model->registrarValor(compact('idTipoActividad', 'valorUnitario', ...));
}
```

---

## PAGOS

### Síntoma: No aparecen semanas en el selector de pagos
**Causa probable:** `obtenerSemanasConActividades()` fue modificado o no hay actividades `confirmado`.

**Verificar en `models/Pago.php`:**
```php
// DEBE filtrar solo confirmadas
WHERE a.estadoConfirmacion = 'confirmado'
// MAL: WHERE a.estadoConfirmacion = 'pendiente'
// MAL: sin WHERE (mostraría semanas sin actividades confirmadas)
```

**Verificar en la BD:**
```sql
SELECT COUNT(*) FROM Actividad_Laboral WHERE estadoConfirmacion = 'confirmado';
-- Si es 0, no hay nada que pagar. Confirmar actividades primero.
```

---

### Síntoma: El total del pago generado es 0 o incorrecto
**Causa probable:** La fórmula en `generarPagoSemana()` fue modificada.

**Verificar en `models/Pago.php`:**
```php
// La query de cálculo DEBE ser:
SUM(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS total
```

---

### Síntoma: "Ya existe un pago para esta semana" aunque no existe
**Causa probable:** `existePagoSemana()` fue modificado para siempre retornar `true`.

**Verificar en `models/Pago.php`:**
```php
public function existePagoSemana($lunes, $sabado)
{
    $stmt = $this->conn->prepare(
        "SELECT idPago FROM Pago
         WHERE periodoInicio = :lunes AND periodoFin = :sabado LIMIT 1"
    );
    $stmt->bindParam(':lunes',  $lunes);
    $stmt->bindParam(':sabado', $sabado);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC); // false = no existe = puede generar
}
```

**Verificar en la BD:**
```sql
SELECT * FROM Pago ORDER BY idPago DESC LIMIT 5;
-- Si hay un pago duplicado, eliminarlo:
DELETE FROM Detalle_Pago WHERE idPago = X;
DELETE FROM Pago WHERE idPago = X;
```

---

## USUARIOS (panel admin)

### Síntoma: No se puede crear usuario — siempre falla silenciosamente
**Causa probable:** `password_hash()` fue reemplazado por texto plano, o falta el campo `idRol`.

**Verificar en `controllers/AdminUsuarioController.php`:**
```php
$datos = [
    'nombre'   => $nombre,
    'email'    => $email,
    'password' => password_hash($password, PASSWORD_DEFAULT), // DEBE tener hash
    'idRol'    => $idRol,  // DEBE existir
    ...
];
```

---

## ESTILOS / CSS

### Síntoma: El sidebar pierde estilos (links en azul subrayado)
**Causa probable:** Las rutas de CSS en `header.php` fueron cambiadas a rutas relativas.

**Verificar en `views/Layouts/header.php`:**
```php
// DEBEN ser rutas absolutas con /CuantiTrabajoPrototipo/
<link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/main.css?v=...">
<link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/sidebar.css?v=...">
<link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/dashboard.css?v=...">
// MAL: href="../../public/dashboard.css"  ← ruta relativa rota
```

---

### Síntoma: El logo del sidebar no aparece
**Verificar en `views/Layouts/sidebar.php`:**
```php
// DEBE ser ruta absoluta
<img src="/CuantiTrabajoPrototipo/img/Logo_B.png" ...>
// MAL: src="../../img/Logo_B.png"
```

---

## BASE DE DATOS

### Síntoma: "Error de conexión" al cargar cualquier página
**Verificar en `config/database.php`:**
```php
private $host     = "127.0.0.1"; // no cambiar
private $port     = "3320";      // puerto de Laragon — CRÍTICO
private $db_name  = "pagos";     // nombre de la BD
private $username = "root";
private $password = "";          // vacío en desarrollo
```

El puerto `3320` es específico de Laragon. Si se cambia a `3306` (MySQL estándar) la conexión falla.

---

## CHECKLIST RÁPIDO

Si algo deja de funcionar, revisar en este orden:

1. ¿El `action` del formulario apunta al controlador correcto?
2. ¿El `switch($accion)` en el controlador tiene el `case` correspondiente?
3. ¿El método del modelo retorna `true` en éxito o un string de error?
4. ¿Las rutas de CSS/imágenes son absolutas (`/CuantiTrabajoPrototipo/...`)?
5. ¿La BD tiene los datos base (Rol, Cargo, al menos un usuario admin)?
6. ¿`session_start()` está al inicio de cada controlador?
7. ¿La clave de sesión es exactamente `$_SESSION['usuario']['rol']`?

---

## ROL SECRETARIA

### Síntoma: La secretaria ve "Acceso denegado" o redirige al login al entrar a cualquier módulo
**Causa probable:** Los controladores fueron revertidos a solo permitir `administrador`.

**Verificar en `DashboardController.php`, `TrabajadorController.php`, `LoteController.php`, `ActividadController.php`, `PagoController.php`:**
```php
// DEBE ser así (permite ambos roles):
$rolesPermitidos = ['administrador', 'secretaria'];
if (!isset($_SESSION['usuario']) || !in_array($_SESSION['usuario']['rol'], $rolesPermitidos)) {

// MAL (bloquea a secretaria):
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
```

---

### Síntoma: La secretaria ve Tarifas o Usuarios en el sidebar aunque no debería
**Causa probable:** El sidebar fue modificado para mostrar todos los links sin verificar el rol.

**Verificar en `views/Layouts/sidebar.php`:**
```php
// Tarifas y Usuarios SOLO deben aparecer dentro del bloque de administrador
<?php if ($rol === 'administrador'): ?>
    <a href=".../ActividadController.php?accion=tarifas">Tarifas y Valores</a>
    <a href=".../AdminUsuarioController.php">Usuarios del Sistema</a>
<?php endif; ?>

// MAL: si estos links están fuera del if, los ve todo el mundo
```

---

### Síntoma: La secretaria puede acceder a Tarifas por URL directa
**Causa probable:** `indexTarifas()` en `ActividadController.php` perdió su verificación de rol.

**Verificar en `controllers/ActividadController.php` método `indexTarifas()`:**
```php
public function indexTarifas()
{
    // DEBE tener esta verificación al inicio
    if ($_SESSION['usuario']['rol'] !== 'administrador') {
        header("Location: /CuantiTrabajoPrototipo/controllers/ActividadController.php");
        exit;
    }
    ...
}
```

---

### Síntoma: El sidebar muestra "Administrador" para todos los roles
**Causa probable:** El subtítulo del sidebar fue hardcodeado en vez de ser dinámico.

**Verificar en `views/Layouts/sidebar.php`:**
```php
// DEBE ser dinámico:
<div><?= ucfirst(htmlspecialchars($rol)) ?></div>

// MAL (hardcodeado):
<div>Administrador</div>
```

---

## MODELOS — SABOTAJES EN QUERIES

### Síntoma: Los datos se guardan pero no aparecen en la tabla
**Causa probable:** El ORDER BY fue cambiado a un campo que no existe, o se agregó un WHERE que filtra todo.

**Verificar en el modelo correspondiente que el SELECT no tenga:**
```sql
-- Filtros extra que no deberían estar:
WHERE estado = 'inactivo'   -- mostraría solo inactivos
WHERE 1 = 0                 -- no retorna nada nunca
LIMIT 0                     -- no retorna nada nunca
ORDER BY campoQueNoExiste   -- causa error silencioso
```

---

### Síntoma: Al guardar un registro, siempre retorna error aunque los datos son correctos
**Causa probable:** El método del modelo fue modificado para siempre retornar un string de error.

**Verificar que el método termine con `return true` en el bloque try:**
```php
public function registrar($datos)
{
    try {
        $stmt = $this->conn->prepare(...);
        $stmt->execute();
        return true; // DEBE existir este return true
    } catch (Exception $e) {
        return "Error: " . $e->getMessage();
    }
    // MAL: si falta el return true, PHP retorna null y el controlador lo trata como error
}
```

---

### Síntoma: `bindParam` no funciona — los valores no se insertan correctamente
**Causa probable:** Los nombres de los parámetros en el SQL no coinciden con los del `bindParam`.

**Verificar que coincidan exactamente:**
```php
$sql = "INSERT INTO Trabajador (nombre, documento) VALUES (:nombre, :documento)";
$stmt->bindParam(':nombre',    $datos['nombre']);    // DEBE coincidir con :nombre
$stmt->bindParam(':documento', $datos['documento']); // DEBE coincidir con :documento

// MAL: si el SQL dice :nom pero el bindParam dice ':nombre' → falla silenciosamente
```

---

## CONTROLADORES — SABOTAJES EN EL RUTEO

### Síntoma: Un botón de acción (crear, editar, eliminar) no hace nada
**Causa probable:** El `case` correspondiente fue eliminado del `switch` al final del controlador.

**Verificar el switch al final de cada controlador. Ejemplo en `TrabajadorController.php`:**
```php
switch ($accion) {
    case 'index':       $controller->index();       break; // DEBE existir
    case 'crear':       $controller->crear();       break; // DEBE existir
    case 'editar':      $controller->editar();      break; // DEBE existir
    case 'toggleEstado':$controller->toggleEstado();break; // DEBE existir
    default:            $controller->index();       break;
}
```

---

### Síntoma: Al hacer una acción, redirige a una página incorrecta
**Causa probable:** Los `header("Location: ...")` dentro de los métodos fueron cambiados.

**Verificar que los redirects apunten al propio controlador:**
```php
// TrabajadorController — DEBE redirigir a sí mismo
header("Location: TrabajadorController.php");

// LoteController — DEBE redirigir a sí mismo
header("Location: LoteController.php");

// ActividadController — DEBE redirigir a sí mismo
header("Location: ActividadController.php?accion=index");

// MAL: si redirige a una vista directamente
header("Location: ../views/dashboard/trabajadores.php"); // ← rompe el MVC
```

---

## VISTAS — SABOTAJES EN FORMULARIOS

### Síntoma: El modal de crear/editar no envía datos al controlador
**Causa probable:** El `action` del formulario fue cambiado o el `method="POST"` fue eliminado.

**Verificar en cada vista del dashboard que los formularios tengan:**
```html
<!-- Trabajadores -->
<form action="/CuantiTrabajoPrototipo/controllers/TrabajadorController.php?accion=crear" method="POST">

<!-- Lotes -->
<form action="/CuantiTrabajoPrototipo/controllers/LoteController.php?accion=crear" method="POST">

<!-- Actividades -->
<form action="/CuantiTrabajoPrototipo/controllers/ActividadController.php?accion=crearActividad" method="POST">

<!-- Usuarios -->
<form action="/CuantiTrabajoPrototipo/controllers/AdminUsuarioController.php?accion=crear" method="POST">
```

---

### Síntoma: Los campos del modal de edición aparecen vacíos
**Causa probable:** La función `openEditModal()` en el JavaScript fue modificada.

**Verificar en la vista correspondiente que la función asigne todos los campos:**
```javascript
// Ejemplo en trabajadores.php — DEBE asignar todos los campos
function openEditModal(t) {
    document.getElementById('edit_idTrabajador').value = t.idTrabajador; // DEBE estar
    document.getElementById('edit_nombre').value       = t.nombre;       // DEBE estar
    document.getElementById('edit_documento').value    = t.documento;    // DEBE estar
    document.getElementById('edit_telefono').value     = t.telefono  ?? '';
    document.getElementById('edit_correo').value       = t.correo    ?? '';
    document.getElementById('edit_idCargo').value      = t.idCargo   ?? '';
    openModal('modalEditar'); // DEBE llamar a openModal al final
}
```

---

### Síntoma: Los modales no abren o no cierran
**Causa probable:** Las funciones `openModal`/`closeModal` fueron eliminadas o renombradas.

**Verificar en cualquier vista del dashboard:**
```javascript
// DEBEN existir estas dos funciones exactamente con estos nombres
function openModal(id)  { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
```

---

## CHECKLIST RÁPIDO

Si algo deja de funcionar, revisar en este orden:

1. ¿El `action` del formulario apunta al controlador correcto?
2. ¿El `switch($accion)` en el controlador tiene el `case` correspondiente?
3. ¿El método del modelo retorna `return true` en el bloque try?
4. ¿Las rutas de CSS/imágenes son absolutas (`/CuantiTrabajoPrototipo/...`)?
5. ¿La BD tiene los datos base (Rol, Cargo, al menos un usuario admin)?
6. ¿`session_start()` está al inicio de cada controlador?
7. ¿La clave de sesión es exactamente `$_SESSION['usuario']['rol']`?
8. ¿Los controladores de secretaria usan `in_array()` en vez de `!== 'administrador'`?
9. ¿El sidebar tiene el bloque `<?php if ($rol === 'secretaria'):` con los 5 módulos?
10. ¿`openModal` y `closeModal` existen en las vistas con esos nombres exactos?
