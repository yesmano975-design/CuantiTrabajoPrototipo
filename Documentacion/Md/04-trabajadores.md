# 04 — Trabajadores

## Controlador

`controllers/TrabajadorController.php` — acceso: solo `administrador`

| Acción (`?accion=`) | Método | Descripción |
|---------------------|--------|-------------|
| `index` (default) | GET | Lista trabajadores con cargo, renderiza vista |
| `crear` | POST | Registra nuevo trabajador |
| `editar` | POST | Actualiza datos del trabajador |
| `toggleEstado` | GET | Alterna activo ↔ inactivo |

## Modelo

`models/Trabajador.php`

| Método | Descripción |
|--------|-------------|
| `existeDocumento($doc)` | Verifica duplicado antes de crear |
| `registrar($datos)` | INSERT con estado `activo` |
| `obtenerTodosConCargo()` | JOIN con Cargo, todos los trabajadores |
| `obtenerCargos()` | Lista la tabla Cargo |
| `obtenerTodos()` | Sin JOIN (para selects en actividades) |
| `actualizar($id, $datos)` | UPDATE nombre, documento, correo, teléfono, cargo |
| `cambiarEstado($id, $estado)` | UPDATE estado |

## Cargos disponibles

Los cargos se insertan automáticamente si la tabla está vacía (lógica en `TrabajadorController::index()`):

| idCargo | Nombre | Ícono |
|---------|--------|-------|
| 1 | Tractorista | `fa-tractor` |
| 2 | Abonador | `fa-seedling` |
| 3 | Fumigador | `fa-spray-can` |
| 4 | Regador | `fa-droplet` |

## Validaciones al crear

- Nombre, documento e idCargo son obligatorios
- El documento debe ser único en la tabla
- El idCargo debe estar entre 1 y 4

## Estados

- `activo` — puede asignarse a actividades laborales
- `inactivo` — aparece en rojo en la tabla, no disponible para nuevas actividades

## Vista

`views/dashboard/trabajadores.php` — variables inyectadas por el controlador:

```php
$trabajadores  // array con JOIN de cargo
$cargos        // array de cargos disponibles
$titulo        // "Gestión de Trabajadores"
```

La vista incluye:
- Tabla con buscador en tiempo real (JS)
- Resumen por cargo (tarjetas con conteo de activos/total)
- Modal de creación
- Modal de edición (pre-poblado via `openEditModal(json)`)
- Confirmación SweetAlert para activar/desactivar
