# 06 — Actividades Laborales

El modulo mas importante del sistema. Registra cada labor que realiza un trabajador en un lote.

## Archivos involucrados

| Archivo | Rol |
|---|---|
| `views/dashboard/actividades.php` | Vista principal con tabla y modales |
| `controllers/ActividadController.php` | Valida y enruta todas las acciones |
| `models/ActividadLaboral.php` | Consultas SQL a `Actividad_Laboral` |

## Registrar una actividad

1. El admin hace clic en **"+ Registrar Actividad"**
2. Se abre el modal `modalCrear`
3. Selecciona:
   - **Tipo/Tarifa**: viene de `obtenerValoresActivos()` — solo tarifas vigentes hoy
   - **Trabajador**: viene de `Trabajador::obtenerTodos()`
   - **Lote**: viene de `Lote::obtenerTodos()`
   - **Fecha**, **Cantidad**, **N Pasada** (opcional), **Observacion**
4. Si la unidad de medida es **"Dia"**:
   - La cantidad se fija en 1 automaticamente
   - El campo N Pasada se oculta (no aplica)
5. El formulario hace POST a `ActividadController.php?accion=crearActividad`
6. El controlador valida campos obligatorios
7. Llama a `ActividadLaboral::registrarActividad($datos)`:
   ```sql
   INSERT INTO Actividad_Laboral
     (idValorActividad, idLote, idTrabajador, idUsuario, fecha,
      cantidad, numeroPasada, observacion, estadoConfirmacion)
   VALUES (..., 'pendiente')
   ```
8. `idUsuario` se toma de `$_SESSION['usuario']['idUsuario']`
9. El estado inicial siempre es **'pendiente'**

## Formula del subtotal

```
subtotal = cantidad * valorUnitario * COALESCE(numeroPasada, 1)
```

Ejemplo:
- Rastra, 50 hectareas, 2 pasadas, $10.000/ha
- subtotal = 50 * 10.000 * 2 = **$1.000.000**

## Confirmar o rechazar

Solo las actividades **pendientes** muestran los botones de confirmar/rechazar.

- Confirmar → `ActividadController.php?accion=cambiarEstado&id=X&estado=confirmado`
- Rechazar → `ActividadController.php?accion=cambiarEstado&id=X&estado=rechazado`

El modelo ejecuta:
```sql
UPDATE Actividad_Laboral
SET estadoConfirmacion = :estado
WHERE idActividadLaboral = :id
```

**Solo las actividades confirmadas entran en el calculo de pagos.**

## Eliminar una actividad

Disponible para todas las actividades (cualquier estado).

- Boton de papelera en cada fila
- Muestra modal SweetAlert de confirmacion
- Llama a `ActividadController.php?accion=eliminarActividad&id=X`
- El modelo ejecuta `DELETE FROM Actividad_Laboral WHERE idActividadLaboral = :id`

## Editar una actividad

- Boton de lapiz en cada fila
- Abre el modal `modalEditar` pre-cargado con los datos actuales
- Hace POST a `ActividadController.php?accion=editarActividad`
- Actualiza todos los campos excepto `estadoConfirmacion`

## Tarjetas de resumen

La vista calcula en PHP:
```php
$total         = count($actividades);
$confirmadas   = count(array_filter($actividades, fn($a) => $a['estadoConfirmacion'] === 'confirmado'));
$pendientes    = count(array_filter($actividades, fn($a) => $a['estadoConfirmacion'] === 'pendiente'));
$subtotalTotal = array_sum(array_column($actividades, 'subtotal'));
```

## Consulta principal

`ActividadLaboral::obtenerActividadesCompletas()` hace un JOIN de 5 tablas:
```sql
SELECT a.*, t.nombre AS nombreTrabajador, c.nombre AS nombreCargo,
       l.nombre AS nombreLote, l.referencia AS referenciaLote,
       ta.nombre AS nombreTipo, ta.unidadMedida,
       v.valorUnitario,
       (a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada, 1)) AS subtotal
FROM Actividad_Laboral a
LEFT JOIN Trabajador t     ON a.idTrabajador    = t.idTrabajador
LEFT JOIN Cargo c          ON t.idCargo         = c.idCargo
LEFT JOIN Lote l           ON a.idLote          = l.idLote
LEFT JOIN ValorActividad v ON a.idValorActividad = v.idValorActividad
LEFT JOIN Tipo_Actividad ta ON v.idTipoActividad = ta.idTipoActividad
ORDER BY a.fecha DESC, a.idActividadLaboral DESC
```
