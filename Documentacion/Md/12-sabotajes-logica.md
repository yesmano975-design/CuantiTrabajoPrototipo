# 12 — Sabotajes de Lógica y Cómo Revertirlos

Este documento cubre modificaciones sutiles a la lógica del sistema que no generan errores PHP visibles pero rompen el comportamiento esperado. Son los más difíciles de detectar.

---

## LÓGICA DE AUTENTICACIÓN

### Sabotaje: Cualquier contraseña funciona para entrar
**Qué se modificó:** Se invirtió la condición de `password_verify`.
```php
// MAL — entra si la contraseña ES incorrecta
if (password_verify($password, $usuario['password'])) {
    // redirigir al login (bloquea usuarios legítimos)
}

// BIEN — entra si la contraseña ES correcta
if (!password_verify($password, $usuario['password'])) {
    // redirigir al login
}
```
**Archivo:** `controllers/AuthController.php` — busca el `!` antes de `password_verify`.

---

### Sabotaje: Usuarios inactivos pueden entrar
**Qué se modificó:** Se quitó el filtro `AND estado = 'activo'` de la query de login.
```php
// BIEN — solo usuarios activos
WHERE u.email = :email AND u.estado = 'activo'

// MAL — cualquier usuario incluyendo inactivos
WHERE u.email = :email
```
**Archivo:** `models/Usuario.php` método `obtenerPorEmail()`.

---

### Sabotaje: El rol guardado en sesión es siempre el mismo
**Qué se modificó:** Se hardcodeó el rol en la sesión en vez de tomarlo de la BD.
```php
// BIEN — toma el rol real de la BD
'rol' => $usuario['nombreRol']

// MAL — siempre guarda 'administrador' sin importar quién entra
'rol' => 'administrador'
```
**Archivo:** `controllers/AuthController.php` — bloque `$_SESSION['usuario'] = [...]`.

---

## LÓGICA DE CÁLCULOS

### Sabotaje: El subtotal de actividades es incorrecto
**Qué se modificó:** La fórmula de cálculo fue alterada.

| Modificación | Efecto |
|---|---|
| `cantidad + valorUnitario` | Suma en vez de multiplicar |
| `cantidad * valorUnitario` | Ignora las pasadas (siempre ×1) |
| `cantidad * valorUnitario * numeroPasada` | Falla si numeroPasada es NULL |
| `cantidad * valorUnitario * 0` | Siempre da 0 |

```php
// BIEN — fórmula correcta con COALESCE para manejar NULL
(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS subtotal
```
**Archivos:** `models/ActividadLaboral.php` método `obtenerActividadesCompletas()` y `models/Pago.php` métodos `generarPagoSemana()`, `obtenerResumenSemana()`, `obtenerSemanasConActividades()`.

---

### Sabotaje: El total del pago no coincide con la suma de actividades
**Qué se modificó:** La query de cálculo del total en `generarPagoSemana()` usa una fórmula diferente a la de visualización.
```sql
-- BIEN — misma fórmula en todos lados
SUM(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1))

-- MAL — fórmula diferente genera inconsistencia
SUM(a.cantidad * v.valorUnitario)  -- ignora pasadas solo en el total
```
**Archivo:** `models/Pago.php` — verificar que TODAS las queries usen la misma fórmula.

---

### Sabotaje: Las tarjetas de resumen del dashboard muestran números incorrectos
**Qué se modificó:** Las queries de métricas en `DashboardController` fueron alteradas.
```php
// Trabajadores activos — DEBE filtrar por estado = 'activo'
"SELECT COUNT(*) FROM Trabajador WHERE estado = 'activo'"
// MAL: sin WHERE cuenta todos incluyendo inactivos

// Actividades pendientes — DEBE filtrar por estadoConfirmacion = 'pendiente'
"SELECT COUNT(*) FROM Actividad_Laboral WHERE estadoConfirmacion = 'pendiente'"
// MAL: 'pendiente' cambiado por 'confirmado' invierte los números

// Total pagado — DEBE filtrar estado = 'pagado'
"SELECT COALESCE(SUM(totalPago),0) FROM Pago WHERE estado = 'pagado'"
// MAL: sin WHERE suma todos los pagos incluyendo pendientes
```
**Archivo:** `controllers/DashboardController.php` método `index()`.

---

## LÓGICA DE ESTADOS

### Sabotaje: Confirmar una actividad la marca como rechazada y viceversa
**Qué se modificó:** Los valores de estado en los links de la vista fueron intercambiados.
```php
// BIEN — el botón confirmar envía estado=confirmado
href="...?accion=cambiarEstado&id=X&estado=confirmado"  // botón ✓
href="...?accion=cambiarEstado&id=X&estado=rechazado"   // botón ✗

// MAL — invertidos
href="...?accion=cambiarEstado&id=X&estado=rechazado"   // botón ✓ (mal)
href="...?accion=cambiarEstado&id=X&estado=confirmado"  // botón ✗ (mal)
```
**Archivo:** `views/dashboard/actividades.php` — busca los dos links de cambiarEstado.

---

### Sabotaje: Activar un trabajador lo desactiva y viceversa
**Qué se modificó:** La lógica de `toggleEstado` fue invertida.
```php
// BIEN — invierte el estado actual
$nuevoEstado = ($estadoActual === 'activo') ? 'inactivo' : 'activo';

// MAL — no invierte, siempre pone el mismo
$nuevoEstado = ($estadoActual === 'activo') ? 'activo' : 'inactivo';
// O peor:
$nuevoEstado = 'inactivo'; // siempre desactiva
```
**Archivos:** `controllers/TrabajadorController.php` y `controllers/AdminUsuarioController.php` método `toggleEstado()`.

---

### Sabotaje: Las actividades rechazadas entran en el cálculo de pagos
**Qué se modificó:** El filtro de estado en las queries de pagos fue cambiado.
```sql
-- BIEN — solo confirmadas entran en pagos
WHERE a.estadoConfirmacion = 'confirmado'

-- MAL — todas las actividades entran (incluyendo rechazadas y pendientes)
WHERE a.estadoConfirmacion != 'eliminado'
-- O peor: sin WHERE
```
**Archivo:** `models/Pago.php` — verificar TODOS los métodos que tienen este WHERE.

---

## LÓGICA DE VALIDACIONES

### Sabotaje: Se pueden crear trabajadores con documento duplicado
**Qué se modificó:** La verificación de duplicado fue eliminada o invertida.
```php
// BIEN — bloquea si ya existe
if ($this->trabajadorModel->existeDocumento($documento)) {
    $this->setAlert('error', 'Documento existente', '...');
    // redirigir
}

// MAL — invertido, bloquea si NO existe
if (!$this->trabajadorModel->existeDocumento($documento)) {
    $this->setAlert('error', '...'); // bloquea registros nuevos
}

// MAL — eliminado, no verifica nada
// (la línea del if fue borrada completamente)
```
**Archivo:** `controllers/TrabajadorController.php` método `crear()`.

---

### Sabotaje: Se pueden crear lotes con referencia duplicada
**Qué se modificó:** Igual que el caso anterior pero en lotes.
```php
// BIEN
if ($this->loteModel->existeReferencia($referencia)) {
    $this->setAlert('error', 'Referencia duplicada', '...');
}
```
**Archivo:** `controllers/LoteController.php` método `crear()`.

---

### Sabotaje: Se puede generar el mismo pago dos veces
**Qué se modificó:** La verificación de pago existente fue eliminada o invertida.
```php
// BIEN — bloquea si ya existe pago para esa semana
if ($this->model->existePagoSemana($lunes, $sabado)) {
    $this->setAlert('warning', 'Ya existe', '...');
    $this->redirigir();
}

// MAL — invertido, solo genera si YA existe (nunca genera la primera vez)
if (!$this->model->existePagoSemana($lunes, $sabado)) {
    $this->setAlert('warning', '...');
}
```
**Archivo:** `controllers/PagoController.php` método `generarPago()`.

---

### Sabotaje: Se pueden registrar actividades con cantidad 0 o negativa
**Qué se modificó:** La validación de cantidad fue eliminada o cambiada.
```php
// BIEN — bloquea cantidad <= 0
if (!$idValorActividad || !$idLote || !$idTrabajador || empty($fecha) || $cantidad <= 0) {

// MAL — permite cualquier cantidad
if (!$idValorActividad || !$idLote || !$idTrabajador || empty($fecha)) {
// (se quitó el || $cantidad <= 0)
```
**Archivo:** `controllers/ActividadController.php` método `crearActividad()`.

---

## LÓGICA DE INTEGRIDAD DE DATOS

### Sabotaje: Se pueden eliminar lotes que tienen actividades
**Qué se modificó:** La verificación de actividades asociadas fue eliminada del modelo.
```php
// BIEN — verifica antes de eliminar
$check = $this->conn->prepare(
    "SELECT COUNT(*) FROM Actividad_Laboral WHERE idLote = :id"
);
$check->execute([':id' => $id]);
if ($check->fetchColumn() > 0) {
    return "No se puede eliminar: tiene actividades asociadas";
}

// MAL — elimina directamente sin verificar
$stmt = $this->conn->prepare("DELETE FROM Lote WHERE idLote = :id");
$stmt->execute([':id' => $id]);
return true;
```
**Archivo:** `models/Lote.php` método `eliminar()`.

---

### Sabotaje: Se pueden eliminar tipos de actividad con tarifas asociadas
**Qué se modificó:** La verificación en `eliminarTipo()` fue eliminada.
```php
// BIEN — verifica tarifas antes de eliminar el tipo
$check = $this->conn->prepare(
    "SELECT COUNT(*) FROM ValorActividad WHERE idTipoActividad = :id"
);
$check->execute([':id' => $id]);
if ($check->fetchColumn() > 0) {
    return "No se puede eliminar: tiene tarifas asociadas";
}
```
**Archivo:** `models/ActividadLaboral.php` método `eliminarTipo()`.

---

### Sabotaje: Al editar un trabajador se puede asignar un cargo inválido
**Qué se modificó:** La validación del rango de idCargo fue eliminada.
```php
// BIEN — valida que el cargo esté entre 1 y 4
if ($idCargo < 1 || $idCargo > 4) {
    $this->setAlert('error', 'Cargo inválido', '...');
}

// MAL — sin validación, acepta cualquier número
// (las líneas del if fueron eliminadas)
```
**Archivo:** `controllers/TrabajadorController.php` métodos `crear()` y `editar()`.

---

## LÓGICA DE PAGOS — CASOS ESPECÍFICOS

### Sabotaje: El selector de semanas muestra semanas sin actividades confirmadas
**Qué se modificó:** El filtro de `estadoConfirmacion` fue eliminado de `obtenerSemanasConActividades()`.
```sql
-- BIEN — solo semanas con actividades confirmadas
WHERE a.estadoConfirmacion = 'confirmado'
GROUP BY lunes, sabado

-- MAL — muestra todas las semanas con cualquier actividad
GROUP BY lunes, sabado
-- (se quitó el WHERE)
```
**Archivo:** `models/Pago.php` método `obtenerSemanasConActividades()`.

---

### Sabotaje: El detalle colapsable de un trabajador muestra actividades de otro
**Qué se modificó:** El filtro por `idTrabajador` fue eliminado de `obtenerActividadesTrabajadorSemana()`.
```sql
-- BIEN — filtra por trabajador específico
WHERE a.idTrabajador = :idTrabajador
  AND a.estadoConfirmacion = 'confirmado'
  AND a.fecha BETWEEN :lunes AND :sabado

-- MAL — sin filtro de trabajador, muestra todas las actividades de la semana
WHERE a.estadoConfirmacion = 'confirmado'
  AND a.fecha BETWEEN :lunes AND :sabado
```
**Archivo:** `models/Pago.php` método `obtenerActividadesTrabajadorSemana()`.

---

### Sabotaje: Marcar un pago como pagado lo marca como pendiente
**Qué se modificó:** El valor del UPDATE fue cambiado.
```php
// BIEN
"UPDATE Pago SET estado = 'pagado' WHERE idPago = :id"

// MAL — invierte el efecto
"UPDATE Pago SET estado = 'pendiente' WHERE idPago = :id"
```
**Archivo:** `models/Pago.php` método `marcarComoPagado()`.

---

## LÓGICA DE TARIFAS

### Sabotaje: Las tarifas vencidas aparecen disponibles al registrar actividades
**Qué se modificó:** Los filtros de vigencia fueron eliminados de `obtenerValoresActivos()`.
```sql
-- BIEN — solo tarifas activas y vigentes hoy
WHERE v.estado = 'activo'
  AND v.fechaInicio <= CURDATE()
  AND (v.fechaFin IS NULL OR v.fechaFin >= CURDATE())

-- MAL — muestra todas las tarifas sin importar vigencia
WHERE v.estado = 'activo'
-- (se quitaron las condiciones de fecha)
```
**Archivo:** `models/ActividadLaboral.php` método `obtenerValoresActivos()`.

---

### Sabotaje: Al crear tipo+tarifa, la tarifa se asigna al tipo equivocado
**Qué se modificó:** Se usa un ID hardcodeado en vez de `ultimoIdTipo()`.
```php
// BIEN — usa el ID del tipo recién creado
$idTipoActividad = $this->model->ultimoIdTipo();

// MAL — hardcodeado, siempre asigna al tipo con ID 1
$idTipoActividad = 1;
```
**Archivo:** `controllers/ActividadController.php` método `crearTipoConTarifa()`.

---

## LÓGICA DE USUARIOS

### Sabotaje: Al editar un usuario, la contraseña siempre se sobreescribe con vacío
**Qué se modificó:** La condición que verifica si viene contraseña nueva fue eliminada.
```php
// BIEN — solo actualiza contraseña si viene en el POST
if (!empty($_POST['password'])) {
    $datos['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
}

// MAL — siempre hashea vacío y sobreescribe la contraseña
$datos['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
// (se quitó el if, ahora hashea '' siempre)
```
**Archivo:** `controllers/AdminUsuarioController.php` método `editar()`.

---

### Sabotaje: Cualquier usuario registrado públicamente obtiene rol de administrador
**Qué se modificó:** El `idRol` en el registro público fue cambiado de 2 a 1.
```php
// BIEN — secretaria por defecto
$datos = ['idRol' => 2, ...];

// MAL — administrador por defecto (brecha de seguridad grave)
$datos = ['idRol' => 1, ...];
```
**Archivo:** `controllers/UsuarioController.php` método `registrar()`.

---

## RESUMEN DE ARCHIVOS MÁS VULNERABLES

| Archivo | Métodos críticos a revisar |
|---------|---------------------------|
| `controllers/AuthController.php` | `login()` — `password_verify`, rol en sesión |
| `controllers/ActividadController.php` | `crearActividad()`, `cambiarEstado()`, `crearTipoConTarifa()` |
| `controllers/PagoController.php` | `generarPago()` — verificación de duplicado |
| `controllers/TrabajadorController.php` | `crear()`, `toggleEstado()` — validaciones |
| `controllers/AdminUsuarioController.php` | `editar()` — contraseña opcional, `toggleEstado()` |
| `controllers/UsuarioController.php` | `registrar()` — idRol fijo = 2 |
| `models/Pago.php` | Todos los métodos — fórmula de subtotal y filtros de estado |
| `models/ActividadLaboral.php` | `obtenerActividadesCompletas()`, `obtenerValoresActivos()` |
| `models/Trabajador.php` | `obtenerTodosConCargo()` — LEFT JOIN, `existeDocumento()` |
| `models/Lote.php` | `eliminar()` — verificación de actividades asociadas |
| `views/dashboard/actividades.php` | Links de cambiarEstado — valores confirmado/rechazado |
| `views/Layouts/sidebar.php` | Bloques `if ($rol === ...)` — módulos por rol |
