# 02 — Base de Datos

## Conexión

```
Host:     127.0.0.1
Puerto:   3320
Base:     pagos
Charset:  utf8mb4
Usuario:  root
Password: (vacío en desarrollo)
```

Archivo de configuración: `config/database.php` — clase `Database`, método `conectar()` retorna una instancia PDO.

## Diagrama de tablas

```
Rol ──────────────────────────────────────────────────────────────────┐
  idRol PK                                                             │
  nombre                                                               │
  descripcion                                                          │
                                                                       │
Usuario ──────────────────────────────────────────────────────────────┘
  idUsuario PK                                                         FK→Rol
  nombre, apellido, email UNIQUE, password (bcrypt)
  telefono, estado (activo/inactivo), idRol FK

Cargo ─────────────────────────────────────────────────────────────────┐
  idCargo PK                                                            │
  nombre, descripcion                                                   │
  Seeds: Tractorista(1), Abonador(2), Fumigador(3), Regador(4)         │
                                                                        │
Trabajador ────────────────────────────────────────────────────────────┘
  idTrabajador PK                                                       FK→Cargo
  nombre, apellido, documento UNIQUE, correo
  telefono, estado (activo/inactivo), huella, idCargo FK

Tipo_Actividad ────────────────────────────────────────────────────────┐
  idTipoActividad PK                                                    │
  nombre, descripcion                                                   │
  unidadMedida (Hectarea / Hora / Dia)                                  │
                                                                        │
ValorActividad ────────────────────────────────────────────────────────┘
  idValorActividad PK                                                   FK→Tipo_Actividad
  idTipoActividad FK, valorUnitario DECIMAL(10,2)
  fechaInicio, fechaFin (NULL = sin vencimiento), estado (activo/inactivo)

Lote
  idLote PK
  nombre, ubicacion, referencia UNIQUE, tamanoHectareas DECIMAL(10,2)

Actividad_Laboral ─────────────────────────────────────────────────────
  idActividadLaboral PK
  idValorActividad FK → ValorActividad
  idLote FK → Lote
  idTrabajador FK → Trabajador
  idUsuario FK → Usuario
  fecha DATE, cantidad INT, numeroPasada INT
  observacion TEXT
  estadoConfirmacion (pendiente / confirmado / rechazado)

Pago ──────────────────────────────────────────────────────────────────┐
  idPago PK                                                             │
  fechaGeneracion, periodoInicio, periodoFin                            │
  totalPago DECIMAL(12,2), estado (pendiente / pagado)                  │
                                                                        │
Detalle_Pago ──────────────────────────────────────────────────────────┘
  idDetallePago PK                                                      FK→Pago + Actividad_Laboral
  idPago FK, idActividadLaboral FK
  cantidad, valorUnitario DECIMAL(10,2), subtotal DECIMAL(12,2)

Factura  (DDL creado, sin implementación aún)
  idFactura PK
  idPago FK → Pago
  fechaEmision, numeroFactura UNIQUE
```

## Fórmula de subtotal

```
subtotal = cantidad × valorUnitario × COALESCE(numeroPasada, 1)
```

- `cantidad`: unidades trabajadas (hectáreas, horas, o 1 si es por día)
- `valorUnitario`: precio de la tarifa vigente en la fecha de la actividad
- `numeroPasada`: multiplicador para actividades que se repiten (ej. 2 pasadas de rastra = ×2)

## Seeds iniciales

```sql
-- Roles
INSERT INTO Rol (nombre) VALUES ('administrador'), ('secretaria');

-- Cargos
INSERT INTO Cargo (nombre) VALUES
  ('Tractorista'), ('Abonador'), ('Fumigador'), ('Regador');

-- Admin inicial (contraseña: Admin2026*)
INSERT INTO Usuario (nombre, email, password, estado, idRol)
VALUES ('Administrador', 'admin@cuantitrabajo.com',
        '$2y$10$X0qNb03p6tmwEwaBVqowgeAO0d4...', 'activo', 1);
```

## Script completo

El DDL completo con todas las tablas, constraints y seeds está en `sql/pagos1.sql`.
