# 01 — Arquitectura del Proyecto

## Patrón MVC

CuantiTrabajo implementa MVC puro. Los controladores son el único punto de entrada HTTP — las vistas nunca se acceden directamente.

```
Browser
  └─► /controllers/XController.php?accion=Y
          │
          ├─ session_start()
          ├─ Verificar sesión y rol
          ├─ new XController() → new Database() → conectar()
          ├─ switch($accion)
          │     ├─ Acción de escritura (POST/GET con datos)
          │     │     ├─ Validar entrada
          │     │     ├─ Llamar modelo
          │     │     ├─ $_SESSION['alert'] = {icon, title, text}
          │     │     └─ header(Location: XController.php)
          │     └─ Acción de lectura (index)
          │           ├─ Llamar modelo(s)
          │           ├─ Asignar variables PHP
          │           └─ require header → sidebar → vista → footer
          └─ Vista recibe variables por scope (sin template engine)
```

## Estructura de carpetas

```
CuantiTrabajoPrototipo/
├── config/
│   └── database.php              ← Clase Database (PDO)
├── controllers/
│   ├── AuthController.php        ← Login / Logout
│   ├── DashboardController.php   ← Panel principal con métricas
│   ├── TrabajadorController.php  ← CRUD trabajadores
│   ├── LoteController.php        ← CRUD lotes
│   ├── ActividadController.php   ← CRUD actividades + tarifas
│   ├── PagoController.php        ← Pagos semanales
│   ├── AdminUsuarioController.php← CRUD usuarios (desde admin)
│   └── UsuarioController.php     ← Registro público (secretaria)
├── models/
│   ├── Usuario.php
│   ├── Trabajador.php
│   ├── Lote.php
│   ├── ActividadLaboral.php
│   └── Pago.php
├── views/
│   ├── Layouts/
│   │   ├── header.php            ← DOCTYPE, CSS, apertura de body
│   │   ├── sidebar.php           ← Navegación lateral + apertura de <main>
│   │   └── footer.php            ← Cierre de main/body + JS dark mode
│   ├── dashboard/
│   │   ├── admin.php             ← Vista del dashboard (métricas)
│   │   ├── trabajadores.php
│   │   ├── lotes.php
│   │   ├── actividades.php
│   │   ├── tarifas.php
│   │   ├── pagos.php
│   │   └── usuarios.php
│   └── usuarios/
│       ├── login.php             ← Formulario de login
│       └── registre.php          ← Formulario de registro
├── public/
│   └── index.php                 ← Landing page pública (sin auth)
├── sql/
│   └── pagos1.sql                ← DDL completo + seeds
├── img/                          ← Logos e imágenes
├── Styles/                       ← CSS adicionales (sidebar, dashboard)
└── Documentacion/                ← Esta documentación
```

## Rutas absolutas

Todas las rutas de assets, redirects y links usan rutas absolutas desde la raíz del servidor:

```
/CuantiTrabajoPrototipo/controllers/XController.php
/CuantiTrabajoPrototipo/views/usuarios/login.php
/CuantiTrabajoPrototipo/public/dashboard.css
/CuantiTrabajoPrototipo/img/Logo_B.png
```

Esto evita problemas de rutas relativas al tener los controladores como punto de entrada (en vez de las vistas).

## Alertas con SweetAlert2

Las alertas se pasan entre controlador y vista mediante sesión:

```php
// En el controlador
$_SESSION['alert'] = [
    'icon'  => 'success',   // success | error | warning | info
    'title' => 'Éxito',
    'text'  => 'Operación completada'
];

// En la vista (se consume y destruye)
<?php if (isset($_SESSION['alert'])): ?>
<script>
    Swal.fire({ icon: '...', title: '...', text: '...' });
</script>
<?php unset($_SESSION['alert']); endif; ?>
```

## Protección de rutas

Cada controlador (excepto `UsuarioController`) verifica sesión y rol al inicio del archivo, antes de instanciar la clase:

```php
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}
```

## Roles disponibles

| idRol | Nombre | Acceso |
|-------|--------|--------|
| 1 | `administrador` | Acceso total a todos los módulos |
| 2 | `secretaria` | Acceso limitado (Trabajadores y Actividades en sidebar) |

> Nota: actualmente todos los controladores del dashboard requieren rol `administrador`. El rol `secretaria` tiene visibilidad en el sidebar pero los controladores bloquean el acceso. Es una mejora pendiente.
