# 10 — Flujo Completo de una Semana de Trabajo

Este documento describe el ciclo completo desde que se configura el sistema hasta que se genera y valida el pago semanal.

---

## Paso 1 — Configuración inicial (una sola vez)

### 1.1 Crear tipos de actividad y tarifas
```
/controllers/ActividadController.php?accion=tarifas
  → Formulario "Agregar Tipo con Tarifa"
  → POST ?accion=crearTipoConTarifa
  → Crea Tipo_Actividad + ValorActividad (vigente desde hoy)
```

Ejemplos típicos:
| Tipo | Valor | Unidad |
|------|-------|--------|
| Rastra | $10.000 | Hectarea |
| Lampley | $13.000 | Hectarea |
| Riego | $50.000 | Dia |
| Fumigación | $8.000 | Hora |

### 1.2 Registrar lotes
```
/controllers/LoteController.php
  → Modal "Registrar Lote"
  → POST ?accion=crear
```

### 1.3 Registrar trabajadores
```
/controllers/TrabajadorController.php
  → Modal "Agregar Trabajador"
  → POST ?accion=crear
```

---

## Paso 2 — Registro diario de actividades

Cada día el administrador registra lo que hizo cada trabajador:

```
/controllers/ActividadController.php
  → Modal "Registrar Actividad"
  → Selecciona: tarifa, trabajador, lote, fecha, cantidad, pasadas
  → POST ?accion=crearActividad
  → Se crea con estadoConfirmacion = 'pendiente'
```

---

## Paso 3 — Confirmación de actividades

Antes de generar el pago, el administrador revisa y confirma las actividades:

```
/controllers/ActividadController.php
  → Botón ✓ en la tabla
  → GET ?accion=cambiarEstado&id=X&estado=confirmado
```

Solo las actividades `confirmado` entran en el pago. Las `rechazado` quedan excluidas.

---

## Paso 4 — Generación del pago semanal

El domingo (o cuando corresponda):

```
/controllers/PagoController.php
  → Selector de semana (lunes a sábado)
  → Vista muestra resumen por trabajador con totales
  → Botón "Generar Pago"
  → POST ?accion=generarPago {lunes, sabado}
  → Transacción:
      INSERT Pago (periodoInicio, periodoFin, totalPago, estado='pendiente')
      INSERT Detalle_Pago × N actividades confirmadas
```

---

## Paso 5 — Validación del pago

Después de entregar el dinero físicamente:

```
/controllers/PagoController.php
  → Historial de pagos
  → Botón "Validar Pago"
  → GET ?accion=marcarPagado&id=X
  → UPDATE Pago SET estado = 'pagado'
```

---

## Diagrama de estados de una actividad

```
[Registrada]
     │
     ▼
 pendiente ──────────────► rechazado
     │
     ▼
 confirmado ──► (entra en pago semanal)
```

## Diagrama de estados de un pago

```
[Generado]
     │
     ▼
 pendiente ──► pagado
```

---

## Resumen de URLs del flujo

| Paso | URL |
|------|-----|
| Login | `/views/usuarios/login.php` |
| Dashboard | `/controllers/DashboardController.php` |
| Tarifas | `/controllers/ActividadController.php?accion=tarifas` |
| Lotes | `/controllers/LoteController.php` |
| Trabajadores | `/controllers/TrabajadorController.php` |
| Actividades | `/controllers/ActividadController.php` |
| Pagos | `/controllers/PagoController.php` |
| Usuarios | `/controllers/AdminUsuarioController.php` |
| Logout | `/controllers/AuthController.php?accion=logout` |

> Todas las URLs llevan el prefijo `/CuantiTrabajoPrototipo/` en el servidor local de Laragon.
