# 04 — Gestion de Trabajadores

## Archivos involucrados

| Archivo | Rol |
|---|---|
| `views/dashboard/trabajadores.php` | Vista con tabla, modales y resumen por cargo |
| `controllers/TrabajadorController.php` | Acciones: crear, editar, toggleEstado |
| `models/Trabajador.php` | Consultas SQL a `Trabajador` y `Cargo` |

## Registrar un trabajador

1. Admin hace clic en **"+ Agregar Trabajador"**
2. Modal con campos: Nombre, Documento, Telefono, Correo, Cargo
3. POST a `TrabajadorController.php?accion=crear`
4. El controlador verifica que el documento no exista ya:
   ```sql
   SELECT idTrabajador FROM Trabajador WHERE documento = :documento
   ```
5. Si no existe → `Trabajador::registrar($datos)`:
   ```sql
   INSERT INTO Trabajador (nombre, apellido, documento, correo, telefono, estado, idCargo)
   VALUES (:nombre, :apellido, :documento, :correo, :telefono, 'activo', :idCargo)
   ```

## Editar un trabajador

- Boton de lapiz abre el modal pre-cargado con `openEditModal(t)` en JavaScript
- POST a `TrabajadorController.php?accion=editar`
- Actualiza todos los campos del trabajador

## Activar / Desactivar

- Boton de ban (rojo) para desactivar activos
- Boton de check (verde) para activar inactivos
- Ambos muestran modal SweetAlert de confirmacion
- GET a `TrabajadorController.php?accion=toggleEstado&id=X&estado=activo/inactivo`
- El modelo cambia el campo `estado`:
  ```sql
  UPDATE Trabajador SET estado = :estado WHERE idTrabajador = :id
  ```

## Cargos disponibles

Los 4 cargos son fijos y se insertan automaticamente si la tabla esta vacia:

| idCargo | nombre |
|---|---|
| 1 | Tractorista |
| 2 | Abonador |
| 3 | Fumigador |
| 4 | Regador |

## Resumen por cargo

La vista calcula en PHP cuantos trabajadores activos e inactivos hay por cargo y muestra tarjetas con iconos especificos por cargo.

## Metodos del modelo

| Metodo | Descripcion |
|---|---|
| `registrar($datos)` | INSERT nuevo trabajador |
| `actualizar($id, $datos)` | UPDATE datos del trabajador |
| `cambiarEstado($id, $estado)` | UPDATE estado activo/inactivo |
| `obtenerTodosConCargo()` | SELECT con JOIN a Cargo, ordenado por nombre |
| `obtenerTodos()` | SELECT sin JOIN (para selects en otros modulos) |
| `obtenerCargos()` | SELECT todos los cargos disponibles |
| `existeDocumento($doc)` | Verifica duplicados antes de insertar |
