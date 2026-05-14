# 07 — Tarifas y Valores

## Concepto

Las tarifas son el precio unitario de cada tipo de actividad. El sistema soporta historial de tarifas con vigencia por fechas — si el precio cambia, se crea una nueva tarifa sin borrar la anterior.

```
Tipo_Actividad (qué se hace)
  └─ ValorActividad (cuánto vale, desde cuándo hasta cuándo)
```

## Controlador

`controllers/ActividadController.php` — mismas acciones de tipos y tarifas:

| Acción | Método | Descripción |
|--------|--------|-------------|
| `tarifas` | GET | Lista tipos y tarifas, renderiza vista |
| `crearTipoConTarifa` | POST | Crea Tipo_Actividad + ValorActividad en un paso |
| `crearTipo` | POST | Crea solo el tipo |
| `editarTipo` | POST | Actualiza nombre/descripción/unidad del tipo |
| `eliminarTipo` | GET | Elimina tipo (bloquea si tiene tarifas) |
| `crearValor` | POST | Crea tarifa con fechas de vigencia |
| `editarValor` | POST | Actualiza tarifa |
| `eliminarValor` | GET | Elimina tarifa (bloquea si tiene actividades) |

## Modelo

`models/ActividadLaboral.php` — métodos de tipos y tarifas:

| Método | Descripción |
|--------|-------------|
| `registrarTipo($datos)` | INSERT en Tipo_Actividad |
| `actualizarTipo($id, $datos)` | UPDATE |
| `eliminarTipo($id)` | DELETE — bloquea si tiene ValorActividad asociados |
| `obtenerTipos()` | SELECT todos los tipos |
| `ultimoIdTipo()` | `lastInsertId()` — usado al crear tipo+tarifa en un paso |
| `registrarValor($datos)` | INSERT en ValorActividad con estado `activo` |
| `actualizarValor($id, $datos)` | UPDATE |
| `eliminarValor($id)` | DELETE — bloquea si tiene Actividad_Laboral asociadas |
| `obtenerValoresConTipo()` | SELECT con JOIN a Tipo_Actividad |
| `obtenerValoresActivos()` | Solo tarifas activas vigentes hoy (para formularios) |

## Unidades de medida

| Valor | Descripción |
|-------|-------------|
| `Hectarea` | Precio por hectárea trabajada |
| `Hora` | Precio por hora trabajada |
| `Dia` | Precio por día completo (cantidad fija = 1) |

## Vigencia de tarifas

Una tarifa es "activa" si cumple:
```sql
estado = 'activo'
AND fechaInicio <= CURDATE()
AND (fechaFin IS NULL OR fechaFin >= CURDATE())
```

`fechaFin = NULL` significa sin fecha de vencimiento.

## Flujo de creación rápida (formulario principal)

El formulario en la vista de tarifas usa `crearTipoConTarifa` que:
1. Crea el `Tipo_Actividad` con nombre, descripción y unidad
2. Obtiene el `lastInsertId()`
3. Crea el `ValorActividad` con `fechaInicio = hoy` y `fechaFin = NULL`

## Vista

`views/dashboard/tarifas.php` — variables inyectadas:

```php
$tipos    // array de Tipo_Actividad
$tarifas  // array de ValorActividad con JOIN a Tipo_Actividad
$titulo   // "Tarifas y Valores"
```

La vista muestra:
- Tarjetas de resumen (total tipos, tarifas activas)
- Formulario de creación rápida (tipo + tarifa en un paso)
- Lista de tipos con su tarifa activa actual y botón de eliminar
