# 10 — Flujo de Trabajo Completo

Este documento describe el ciclo de vida completo desde que se configura el sistema hasta que se genera un pago.

## Paso 1 — Configuracion inicial (una sola vez)

### 1.1 Crear tipos de actividad y tarifas
- Ir a **Tarifas y Valores** en el sidebar
- Agregar cada tipo de labor con su valor:
  - Rastra → $10.000 / Hectarea
  - Lampley → $13.000 / Hectarea
  - Riego → $50.000 / Dia
- El sistema crea el tipo y la tarifa activa en un solo paso

### 1.2 Registrar lotes
- Ir a **Lotes**
- Agregar cada parcela con nombre, referencia unica y hectareas
- Ejemplo: Sartenejo (001) — 50 ha

### 1.3 Registrar trabajadores
- Ir a **Trabajadores**
- Agregar cada persona con documento, cargo y datos de contacto
- Los cargos disponibles son: Tractorista, Abonador, Fumigador, Regador

## Paso 2 — Operacion diaria

### 2.1 Registrar actividades del dia
- Ir a **Actividades Laborales**
- Hacer clic en **"+ Registrar Actividad"**
- Seleccionar: tipo/tarifa, trabajador, lote, fecha, cantidad
- Si es una actividad por Dia → cantidad se fija en 1 automaticamente
- Si hubo doble pasada → ingresar el numero de pasadas (multiplica el subtotal)
- La actividad queda en estado **Pendiente**

### 2.2 Confirmar actividades
- Revisar las actividades pendientes en la tabla
- Hacer clic en el boton de check (verde) para confirmar
- O en la X (roja) para rechazar si hay un error
- **Solo las actividades confirmadas entran en el pago**

## Paso 3 — Pago dominical

### 3.1 Generar el pago
- Ir a **Gestion de Pagos**
- Seleccionar la semana (Lunes a Sabado) en el dropdown
- Revisar el resumen por trabajador — cada uno muestra su total individual
- Hacer clic en **"Generar Pago"** y confirmar
- El sistema registra el pago en la BD con todas las actividades confirmadas de esa semana

### 3.2 Validar el pago
- Una vez realizado el pago fisico al trabajador
- En el historial, hacer clic en **"Validar Pago"**
- El pago pasa de estado 'pendiente' a 'pagado'
- El dashboard actualiza el cuadro "Total Pagado"

## Resumen visual del flujo

```
CONFIGURACION
    Tarifas → Lotes → Trabajadores
         |
         v
OPERACION DIARIA
    Registrar actividad (estado: pendiente)
         |
         v
    Confirmar actividad (estado: confirmado)
         |
         v
PAGO DOMINICAL
    Seleccionar semana → Ver resumen por trabajador
         |
         v
    Generar Pago → BD: INSERT en Pago + Detalle_Pago
         |
         v
    Pagar fisicamente al trabajador
         |
         v
    Validar Pago → BD: UPDATE Pago SET estado = 'pagado'
```

## Reglas de negocio importantes

1. **Una actividad de tipo "Dia" siempre tiene cantidad = 1** — no se pueden registrar varios dias en una misma fecha para el mismo trabajador/lote
2. **Las pasadas multiplican el subtotal** — 2 pasadas = doble pago
3. **Solo actividades confirmadas entran en pagos** — las pendientes y rechazadas no cuentan
4. **No se puede generar dos pagos para la misma semana** — el sistema lo verifica antes de insertar
5. **Un lote con actividades no se puede eliminar** — protege la integridad del historial
6. **Un tipo de actividad con tarifas no se puede eliminar** — misma razon

## Estados de una actividad

```
pendiente ──(confirmar)──> confirmado
pendiente ──(rechazar)───> rechazado
confirmado ──(eliminar)──> eliminada de la BD
```

## Estados de un pago

```
pendiente ──(validar)──> pagado
```
