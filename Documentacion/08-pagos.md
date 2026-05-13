# 08 — Gestion de Pagos

El modulo de pagos agrupa las actividades confirmadas por semana y genera el pago dominical.

## Archivos involucrados

| Archivo | Rol |
|---|---|
| `views/dashboard/pagos.php` | Vista con selector de semana, resumen y historial |
| `controllers/PagoController.php` | Acciones: generarPago, marcarPagado |
| `models/Pago.php` | Consultas SQL a `Pago` y `Detalle_Pago` |

## Logica de semanas

- **Semana laboral**: Lunes a Sabado
- **Dia de pago**: Domingo (dia siguiente al sabado)
- Solo se incluyen actividades con `estadoConfirmacion = 'confirmado'`

El calculo del lunes de cada semana usa MySQL:
```sql
DATE_SUB(fecha, INTERVAL (DAYOFWEEK(fecha) + 5) % 7 DAY) AS lunes
```

## Ver resumen de una semana

1. La vista carga `Pago::obtenerSemanasConActividades()` — lista todas las semanas con actividades confirmadas
2. El admin selecciona una semana del dropdown
3. Se carga `Pago::obtenerResumenSemana($lunes, $sabado)`:
   ```sql
   SELECT t.idTrabajador, t.nombre, c.nombre AS nombreCargo,
          COUNT(a.idActividadLaboral) AS numActividades,
          SUM(a.cantidad * v.valorUnitario * COALESCE(a.numeroPasada,1)) AS totalTrabajador
   FROM Actividad_Laboral a
   LEFT JOIN Trabajador t ON a.idTrabajador = t.idTrabajador
   ...
   WHERE a.estadoConfirmacion = 'confirmado'
     AND a.fecha BETWEEN :lunes AND :sabado
   GROUP BY t.idTrabajador
   ```
4. Cada trabajador aparece como fila colapsable con su total individual
5. Al hacer clic se expande el detalle de sus actividades de esa semana

## Generar un pago

1. Admin hace clic en **"Generar Pago"**
2. Aparece modal SweetAlert de confirmacion
3. POST a `PagoController.php?accion=generarPago`
4. El controlador verifica que no exista ya un pago para esa semana
5. Llama a `Pago::generarPagoSemana($lunes, $sabado)` que:
   - Calcula el total de la semana
   - Inserta en `Pago` (cabecera)
   - Inserta en `Detalle_Pago` una fila por cada actividad incluida
   - Todo dentro de una transaccion (`beginTransaction` / `commit`)
6. Si algo falla → `rollBack()` y mensaje de error

```sql
-- Cabecera
INSERT INTO Pago (fechaGeneracion, periodoInicio, periodoFin, totalPago, estado)
VALUES (CURDATE(), :lunes, :sabado, :total, 'pendiente')

-- Detalle (una fila por actividad)
INSERT INTO Detalle_Pago (idPago, idActividadLaboral, cantidad, valorUnitario, subtotal)
VALUES (...)
```

## Validar (marcar como pagado)

1. En el historial, el boton **"Validar Pago"** aparece en pagos pendientes
2. Muestra modal de confirmacion con advertencia de que no se puede revertir
3. GET a `PagoController.php?accion=marcarPagado&id=X`
4. Ejecuta:
   ```sql
   UPDATE Pago SET estado = 'pagado' WHERE idPago = :id
   ```

## Historial con filtros

El historial permite filtrar por:
- **Fecha desde** — fecha minima de generacion
- **Fecha hasta** — fecha maxima de generacion
- **Estado** — Todos / Pendiente / Pagado

El filtrado es en tiempo real con JavaScript (sin recargar la pagina).

## Dashboard — cuadro "Pagos Pendientes"

El dashboard muestra el monto pendiente calculado de dos formas:
1. Si hay pagos generados con estado 'pendiente' → suma de `Pago.totalPago`
2. Si no hay pagos generados aun → suma directa de actividades confirmadas sin pago
