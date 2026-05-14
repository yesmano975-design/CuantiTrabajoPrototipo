# 05 — Lotes

## Controlador

`controllers/LoteController.php` — acceso: solo `administrador`

| Acción (`?accion=`) | Método | Descripción |
|---------------------|--------|-------------|
| `index` (default) | GET | Lista lotes, calcula totales, renderiza vista |
| `crear` | POST | Registra nuevo lote |
| `editar` | POST | Actualiza datos del lote |
| `eliminar` | GET | Elimina lote (si no tiene actividades) |

## Modelo

`models/Lote.php`

| Método | Descripción |
|--------|-------------|
| `existeReferencia($ref, $excluirId)` | Verifica unicidad de referencia (excluye el propio al editar) |
| `registrar($datos)` | INSERT |
| `obtenerTodos()` | SELECT todos los lotes |
| `obtenerPorId($id)` | SELECT por ID |
| `actualizar($id, $datos)` | UPDATE |
| `eliminar($id)` | DELETE — bloquea si tiene actividades laborales asociadas |

## Campos

| Campo | Tipo | Requerido | Descripción |
|-------|------|-----------|-------------|
| nombre | VARCHAR(100) | Sí | Nombre descriptivo del lote |
| referencia | VARCHAR(100) | Sí | Código único (ej: `LT-001`) |
| tamanoHectareas | DECIMAL(10,2) | Sí | Superficie en hectáreas (> 0) |
| ubicacion | VARCHAR(255) | No | Descripción de ubicación geográfica |

## Validaciones

- Nombre y referencia son obligatorios
- La referencia debe ser única en la tabla
- `tamanoHectareas` debe ser numérico y mayor a 0
- No se puede eliminar un lote que tenga actividades laborales registradas

## Vista

`views/dashboard/lotes.php` — variables inyectadas:

```php
$lotes           // array de todos los lotes
$totalLotes      // count($lotes)
$totalHectareas  // sum de tamanoHectareas
$titulo          // "Gestión de Lotes"
```

La vista incluye:
- Tarjetas de resumen (total lotes, total hectáreas)
- Tabla con buscador en tiempo real
- Modal de creación
- Modal de edición
- Confirmación SweetAlert para eliminar
