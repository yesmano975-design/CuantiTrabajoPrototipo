# 02 — Base de Datos

Base de datos: `pagos` | Motor: MySQL 8.0 | Puerto: 3320

## Diagrama de relaciones

```
Rol (1) ──────────── (N) Usuario
Cargo (1) ─────────── (N) Trabajador
Tipo_Actividad (1) ── (N) ValorActividad
ValorActividad (1) ── (N) Actividad_Laboral
Lote (1) ────────────(N) Actividad_Laboral
Trabajador (1) ──────(N) Actividad_Laboral
Usuario (1) ─────────(N) Actividad_Laboral
Pago (1) ────────────(N) Detalle_Pago
Pago (1) ────────────(1) Factura
```

## Tablas

### Rol
Roles del sistema. Solo hay 2 registros fijos.

| Campo | Tipo | Descripcion |
|---|---|---|
| idRol | INT PK AI | Identificador |
| nombre | VARCHAR(100) | 'administrador' o 'secretaria' |
| descripcion | VARCHAR(255) | Descripcion del rol |

### Usuario
Usuarios que acceden al sistema (admins y secretarias).

| Campo | Tipo | Descripcion |
|---|---|---|
| idUsuario | INT PK AI | Identificador |
| nombre | VARCHAR(100) | Nombre |
| apellido | VARCHAR(100) | Apellido |
| email | VARCHAR(150) UNIQUE | Correo de acceso |
| password | VARCHAR(255) | Hash bcrypt |
| telefono | VARCHAR(20) | Telefono |
| estado | VARCHAR(50) | 'activo' o 'inactivo' |
| idRol | INT FK | Referencia a Rol |

### Cargo
Cargos de los trabajadores de campo. 4 registros fijos.

| Campo | Tipo | Descripcion |
|---|---|---|
| idCargo | INT PK AI | Identificador |
| nombre | VARCHAR(100) | Tractorista, Abonador, Fumigador, Regador |
| descripcion | VARCHAR(255) | Descripcion del cargo |

### Trabajador
Personas de campo que realizan las actividades.

| Campo | Tipo | Descripcion |
|---|---|---|
| idTrabajador | INT PK AI | Identificador |
| nombre | VARCHAR(100) | Nombre |
| apellido | VARCHAR(100) | Apellido |
| documento | VARCHAR(50) UNIQUE | Cedula |
| correo | VARCHAR(150) | Correo |
| telefono | VARCHAR(20) | Telefono |
| estado | VARCHAR(50) | 'activo' o 'inactivo' |
| huella | VARCHAR(255) | Reservado para biometria |
| idCargo | INT FK | Referencia a Cargo |

### Tipo_Actividad
Tipos de labor que se pueden registrar (Rastra, Riego, Lampley...).

| Campo | Tipo | Descripcion |
|---|---|---|
| idTipoActividad | INT PK AI | Identificador |
| nombre | VARCHAR(100) | Nombre del tipo |
| descripcion | VARCHAR(255) | Descripcion |
| unidadMedida | VARCHAR(50) | 'Hectarea', 'Hora' o 'Dia' |

### ValorActividad
Tarifa vigente de cada tipo de actividad.

| Campo | Tipo | Descripcion |
|---|---|---|
| idValorActividad | INT PK AI | Identificador |
| idTipoActividad | INT FK | Tipo al que pertenece |
| valorUnitario | DECIMAL(10,2) | Precio por unidad |
| fechaInicio | DATE | Desde cuando aplica |
| fechaFin | DATE NULL | Hasta cuando aplica (null = sin vencimiento) |
| estado | VARCHAR(50) | 'activo' o 'inactivo' |

### Lote
Parcelas o lotes de tierra donde se realizan las actividades.

| Campo | Tipo | Descripcion |
|---|---|---|
| idLote | INT PK AI | Identificador |
| nombre | VARCHAR(100) | Nombre del lote |
| ubicacion | VARCHAR(255) | Direccion o descripcion |
| referencia | VARCHAR(100) UNIQUE | Codigo unico (ej: 001) |
| tamanoHectareas | DECIMAL(10,2) | Superficie en hectareas |

### Actividad_Laboral
Registro de cada labor realizada por un trabajador.

| Campo | Tipo | Descripcion |
|---|---|---|
| idActividadLaboral | INT PK AI | Identificador |
| idValorActividad | INT FK | Tarifa aplicada |
| idLote | INT FK | Lote donde se realizo |
| idTrabajador | INT FK | Quien la realizo |
| idUsuario | INT FK | Quien la registro en el sistema |
| fecha | DATE | Fecha de la actividad |
| cantidad | INT | Unidades trabajadas |
| numeroPasada | INT | Veces que se paso (multiplica el subtotal) |
| observacion | TEXT | Notas adicionales |
| estadoConfirmacion | VARCHAR(50) | 'pendiente', 'confirmado' o 'rechazado' |

**Formula del subtotal:**
```
subtotal = cantidad * valorUnitario * numeroPasada
```

### Pago
Cabecera del pago semanal generado.

| Campo | Tipo | Descripcion |
|---|---|---|
| idPago | INT PK AI | Identificador |
| fechaGeneracion | DATE | Cuando se genero |
| periodoInicio | DATE | Lunes de la semana |
| periodoFin | DATE | Sabado de la semana |
| totalPago | DECIMAL(12,2) | Suma total |
| estado | VARCHAR(50) | 'pendiente' o 'pagado' |

### Detalle_Pago
Actividades incluidas en cada pago.

| Campo | Tipo | Descripcion |
|---|---|---|
| idDetallePago | INT PK AI | Identificador |
| idPago | INT FK | Pago al que pertenece |
| idActividadLaboral | INT FK | Actividad incluida |
| cantidad | INT | Cantidad registrada |
| valorUnitario | DECIMAL(10,2) | Valor al momento del pago |
| subtotal | DECIMAL(12,2) | Subtotal de esa actividad |

### Factura
Factura asociada a un pago (uso futuro).

| Campo | Tipo | Descripcion |
|---|---|---|
| idFactura | INT PK AI | Identificador |
| idPago | INT FK | Pago facturado |
| fechaEmision | DATE | Fecha de emision |
| numeroFactura | VARCHAR(100) UNIQUE | Numero de factura |

## Datos iniciales (seed)

El archivo `sql/pagos1.sql` incluye:
- 2 roles: administrador (id=1), secretaria (id=2)
- 4 cargos: Tractorista, Abonador, Fumigador, Regador
- 1 usuario admin: admin@cuantitrabajo.com / Admin2026*
