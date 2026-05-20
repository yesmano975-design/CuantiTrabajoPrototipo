# Correcciones — header.php
**Ruta:** `views/Layouts/header.php`

## Código crítico completo

```php
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}

$titulo = $titulo ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CuantiTrabajo | <?= htmlspecialchars($titulo) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            corePlugins: {
                preflight: false
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/main.css?v=1.0">
    <link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/sidebar.css?v=1.0">
    <link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/dashboard.css?v=1.0">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; background: #1B4332; overflow: hidden; }
        body { display: flex; margin: 0; padding: 0; }
        .sidebar-premium { background: #1B4332 !important; }
    </style>
    <script>
        (function() {
            const t = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', t);
            if (t === 'dark') document.documentElement.style.background = '#111e17';
        })();
    </script>
</head>
<body style="margin:0;padding:0;background:#1B4332;">
<div style="display:flex;min-height:100vh;width:100%;background:#f2f6f4;margin:0;padding:0;">
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Eliminar la verificación de sesión en header.php
**Síntoma:** Cualquier persona puede acceder a todas las páginas del sistema sin iniciar sesión — no hay protección de acceso.

**Código dañado:**
```php
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// if (!isset($_SESSION['usuario'])) { ... }  ← BLOQUE ELIMINADO

$titulo = $titulo ?? 'Dashboard';
?>
```

**Código correcto:**
```php
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}

$titulo = $titulo ?? 'Dashboard';
?>
```

---

### Sabotaje 2: Cambiar `session_status() === PHP_SESSION_NONE` por `session_status() !== PHP_SESSION_NONE`
**Síntoma:** Error fatal — "Cannot start session when headers already sent" o "Session already started" en todas las páginas, porque intenta iniciar una sesión que ya está activa.

**Código dañado:**
```php
if (session_status() !== PHP_SESSION_NONE) {
    session_start();
}
```

**Código correcto:**
```php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
```

---

### Sabotaje 3: Eliminar el `exit` después del redirect de sesión
**Síntoma:** El código continúa ejecutándose después del redirect. El usuario ve una página en blanco o con errores fatales porque `$_SESSION['usuario']` no existe pero el código intenta usarlo.

**Código dañado:**
```php
if (!isset($_SESSION['usuario'])) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    // exit;  ← ELIMINADO
}
```

**Código correcto:**
```php
if (!isset($_SESSION['usuario'])) {
    header("Location: /CuantiTrabajoPrototipo/views/usuarios/login.php");
    exit;
}
```

---

### Sabotaje 4: Eliminar la carga de SweetAlert2
**Síntoma:** Las alertas de éxito/error/advertencia no aparecen en ninguna página del sistema. Las operaciones (crear, editar, eliminar) se ejecutan pero el usuario no recibe ningún feedback visual.

**Código dañado:**
```php
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<!-- <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>  ← ELIMINADO -->
<link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/main.css?v=1.0">
```

**Código correcto:**
```php
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="/CuantiTrabajoPrototipo/Styles/main.css?v=1.0">
```

---

### Sabotaje 5: Eliminar la carga de Font Awesome
**Síntoma:** Todos los íconos del sistema (menú lateral, botones, indicadores) desaparecen y se muestran como cuadros vacíos o texto ilegible.

**Código dañado:**
```php
<script src="https://cdn.tailwindcss.com"></script>
<!-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">  ← ELIMINADO -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
```

**Código correcto:**
```php
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
```

---

### Sabotaje 6: Eliminar el `<div>` contenedor principal al final del body
**Síntoma:** El layout de todas las páginas se rompe — el sidebar y el contenido principal no se muestran en columnas sino apilados o sin estilos de posicionamiento.

**Código dañado:**
```php
</head>
<body style="margin:0;padding:0;background:#1B4332;">
<!-- Falta el div contenedor -->
```

**Código correcto:**
```php
</head>
<body style="margin:0;padding:0;background:#1B4332;">
<div style="display:flex;min-height:100vh;width:100%;background:#f2f6f4;margin:0;padding:0;">
```
