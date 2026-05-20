# CuantiTrabajo — Documentación Técnica

## Índice

| # | Documento | Descripción |
|---|-----------|-------------|
| 01 | [Arquitectura](01-arquitectura.md) | Estructura del proyecto y patrón MVC |
| 02 | [Base de datos](02-base-de-datos.md) | Esquema completo de tablas y relaciones |
| 03 | [Autenticación](03-autenticacion.md) | Login, sesiones y control de acceso por rol |
| 04 | [Trabajadores](04-trabajadores.md) | Gestión de trabajadores y cargos |
| 05 | [Lotes](05-lotes.md) | Gestión de lotes agrícolas |
| 06 | [Actividades](06-actividades.md) | Registro y confirmación de actividades laborales |
| 07 | [Tarifas](07-tarifas.md) | Tipos de actividad y valores unitarios |
| 08 | [Pagos](08-pagos.md) | Generación y gestión de pagos semanales |
| 09 | [Usuarios](09-usuarios.md) | Gestión de usuarios del sistema |
| 10 | [Flujo completo](10-flujo-completo.md) | Flujo end-to-end de una semana de trabajo |
| 11 | [Guía de errores](11-guia-errores.md) | Diagnóstico rápido de errores comunes |
| 12 | [Sabotajes de lógica](12-sabotajes-logica.md) | Modificaciones sutiles y cómo revertirlas |

## Roles del sistema

| Rol | Módulos accesibles |
|-----|--------------------|
| `administrador` | Dashboard, Trabajadores, Lotes, Actividades, Pagos, Tarifas, Usuarios |
| `secretaria` | Dashboard, Trabajadores, Lotes, Actividades, Pagos |

## Credenciales por defecto (Laragon local)

| Campo | Valor |
|-------|-------|
| Email | `admin@cuantitrabajo.com` |
| Contraseña | `Admin2026*` |
| Rol | `administrador` |
