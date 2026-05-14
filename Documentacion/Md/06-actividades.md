# 06 — Actividades Laborales

## Controlador

`controllers/ActividadController.php` — acceso: solo `administrador`

| Acción (`?accion=`) | Método | Descripción |
|---------------------|--------|-------------|
| `index` (default) | GET | Lista actividades completas, renderiza vista |
| `crearActividad` | POST | Registra nueva actividad en estado `pendiente` |
| `editarActividad` | POST | Actualiza actividad existente |
| `eliminarActividad` | GET | Elimina actividad |
| `cambiarEstado` | GET | Cambia `estadoConfirmacion` |
| `tarifas` | GET | Renderiza vista de tarifas (ver doc 07) |
| `crearTipoConTarifa` | POST | Crea tipo + tarifa en un paso (ver doc 07) |

## Modelo

`models/ActividadLaboral.php` — métodos de actividad:

| Método | Descripción |
|--------|-------------|
| `registrarActividad($datos)` | INSERT con `estadoConfirmacion = 'pendiente'` |
| `actualizarActividad($id, $datos)` | UPDATE campos de la actividad |
| `cambiarEstadoActividad($id, $estado)` | UPDATE `estadoConfirmacion` |
| `eliminarActividad($id)` | DELETE |
| `obtenerActividadesCompletas()` | SELECT con JOINs a Trabajador, Cargo, Lote, ValorActividad, Tipo_Actividad |
| `obtenerValoresActivos()` | Tarifas vigentes hoy (para el select al registrar) |

## Campos de una actividad

| Campo | Tipo | Requerido | Descripción |
|-------|------|-----------|-------------|
| idValorActividad | INT FK | Sí | Tarifa vigente seleccionada |
| idTrabajador | INT FK | Sí | Trabajador que realizó la actividad |
| idLote | INT FK | Sí | Lote donde se realizó |
| fecha | DATE | Sí | Fecha de la actividad |
| cantidad | INT | Sí | Unidades (hectáreas, horas, o 1 si es por día) |
| numeroPasada | INT | No | Multiplicador (ej: 2 pasadas = subtotal × 2) |
| observacion | TEXT | No | Notas adicionales |

## Estados de confirmación

| Estado | Descripción |
|--------|-------------|
| `pendiente` | Recién registrada, pendiente de revisión |
| `confirmado` | Aprobada — entra en el cálculo de pagos |
| `rechazado` | Rechazada — no entra en pagos |

Solo las actividades `confirmado` se incluyen en la generación de pagos semanales.

## Fórmula de subtotal

```
subtotal = cantidad × valorUnitario × COALESCE(numeroPasada, 1)
```

## Comportamiento por unidad de medida

La vista ajusta los campos del formulario según la unidad de la tarifa seleccionada:

| Unidad | Cantidad | Pasadas |
|--------|----------|---------|
| `Hectarea` | Libre (mín 1) | Visible |
| `Hora` | Libre (mín 1) | Visible |
| `Dia` | Fijo = 1 (readonly) | Oculto |

## Vista

`views/dashboard/actividades.php` — variables inyectadas:

```php
$actividades   // array completo con JOINs
$tarifasVivas  // tarifas activas vigentes hoy
$trabajadores  // array para el select
$lotes         // array para el select
$titulo        // "Actividades Laborales"
```

La vista incluye:
- 4 tarjetas de resumen (total, confirmadas, pendientes, total a pagar)
- Tabla con buscador en tiempo real
- Botones de acción: editar, eliminar, confirmar, rechazar
- Modal de creación con ajuste dinámico de campos por unidad
- Modal de edición
