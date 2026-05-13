# 07 — Tipos de Actividad y Tarifas

Las tarifas definen cuanto se paga por cada tipo de labor y en que unidad se mide.

## Archivos involucrados

| Archivo | Rol |
|---|---|
| `views/dashboard/tarifas.php` | Vista con formulario y lista de tipos |
| `controllers/ActividadController.php` | Accion `crearTipoConTarifa` |
| `models/ActividadLaboral.php` | Metodos de Tipo_Actividad y ValorActividad |

## Crear un tipo con tarifa

El formulario en `tarifas.php` crea el tipo y su tarifa en un solo paso:

1. Admin ingresa: Nombre, Valor unitario, Unidad de medida, Descripcion (opcional)
2. POST a `ActividadController.php?accion=crearTipoConTarifa`
3. El controlador:
   - Llama a `registrarTipo()` → INSERT en `Tipo_Actividad`
   - Obtiene el ID con `ultimoIdTipo()` → `lastInsertId()`
   - Llama a `registrarValor()` → INSERT en `ValorActividad` con `fechaInicio = hoy` y `fechaFin = null`

## Unidades de medida disponibles

| Unidad | Uso tipico | Comportamiento en el modal |
|---|---|---|
| Hectarea | Rastra, Lampley, Abono | Cantidad libre, pasadas disponibles |
| Hora | Trabajos por tiempo | Cantidad libre, pasadas disponibles |
| Dia | Riego, jornales diarios | Cantidad fija = 1, sin pasadas |

La restriccion de "Dia" se aplica en JavaScript al seleccionar la tarifa en el modal de actividades.

## Tarifas activas

`obtenerValoresActivos()` retorna solo las tarifas que:
- Tienen `estado = 'activo'`
- `fechaInicio <= hoy`
- `fechaFin IS NULL` o `fechaFin >= hoy`

Estas son las que aparecen en el selector al registrar una actividad.

## Eliminar un tipo

Solo se puede eliminar si no tiene tarifas asociadas:
```sql
SELECT COUNT(*) FROM ValorActividad WHERE idTipoActividad = :id
```
Si tiene tarifas → error, no se elimina.

## Tarjetas de resumen

- **Tipos de Actividad**: `COUNT(*) FROM Tipo_Actividad`
- **Tarifas Activas**: cuenta las tarifas con `estado = 'activo'`
