# 05 — Gestion de Lotes

Los lotes son las parcelas de tierra donde se realizan las actividades laborales.

## Archivos involucrados

| Archivo | Rol |
|---|---|
| `views/dashboard/lotes.php` | Vista con tabla y modales |
| `controllers/LoteController.php` | Acciones: crear, editar, eliminar |
| `models/Lote.php` | Consultas SQL a la tabla `Lote` |

## Registrar un lote

1. Admin hace clic en **"+ Registrar Lote"**
2. Modal con campos: Nombre, Referencia (codigo unico), Tamano en hectareas, Ubicacion
3. POST a `LoteController.php?accion=crear`
4. El controlador valida que la referencia no exista:
   ```sql
   SELECT idLote FROM Lote WHERE referencia = :referencia
   ```
5. Si no existe → `Lote::registrar($datos)`:
   ```sql
   INSERT INTO Lote (nombre, ubicacion, referencia, tamanoHectareas)
   VALUES (:nombre, :ubicacion, :referencia, :tamanoHectareas)
   ```

**Nota:** El campo en la BD se llama `tamanoHectareas` (sin la 'i'). El formulario HTML usa `tamanioHectareas` como nombre del input, pero el modelo lo mapea correctamente al campo de la BD.

## Editar un lote

- Boton de lapiz abre el modal pre-cargado
- POST a `LoteController.php?accion=editar`
- Actualiza nombre, ubicacion, referencia y tamano

## Eliminar un lote

- Boton de papelera rojo con confirmacion SweetAlert
- GET a `LoteController.php?accion=eliminar&id=X`
- El modelo verifica que no tenga actividades asociadas:
  ```sql
  SELECT COUNT(*) FROM Actividad_Laboral WHERE idLote = :idLote
  ```
- Si tiene actividades → error, no se puede eliminar

## Tarjetas de resumen

- **Total de Lotes**: `count($lotes)`
- **Hectareas Totales**: `array_sum(array_column($lotes, 'tamanoHectareas'))`

## Metodos del modelo

| Metodo | Descripcion |
|---|---|
| `registrar($datos)` | INSERT nuevo lote |
| `actualizar($id, $datos)` | UPDATE datos del lote |
| `eliminar($id)` | DELETE con verificacion de actividades |
| `obtenerTodos()` | SELECT todos los lotes ordenados por nombre |
| `obtenerPorId($id)` | SELECT un lote especifico |
| `existeReferencia($ref, $excluirId)` | Verifica duplicados de referencia |
