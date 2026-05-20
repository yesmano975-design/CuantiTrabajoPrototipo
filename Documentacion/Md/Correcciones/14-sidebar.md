# Correcciones — sidebar.php
**Ruta:** `views/Layouts/sidebar.php`

## Código crítico completo

```php
<?php
// Sidebar usa la sesión — ya iniciada por header.php
$rol            = $_SESSION['usuario']['rol'];
$nombreCompleto = $_SESSION['usuario']['nombre'];

// Detectar el controlador activo para resaltar el link correcto
$scriptActual = basename($_SERVER['PHP_SELF']);
$accionActual = $_GET['accion'] ?? 'index';

function sidebarActive(string $controlador, string $scriptActual): string {
    return $scriptActual === $controlador ? 'active' : '';
}
?>

<aside class="w-64 sidebar-premium flex-shrink-0 flex flex-col h-screen sticky top-0">
    <!-- Logo y nombre del sistema -->
    <div style="height:80px;display:flex;align-items:center;border-bottom:1px solid rgba(255,255,255,0.12);padding:0 20px;background:#1B4332;">
        <div class="flex items-center gap-3">
            <img src="/CuantiTrabajoPrototipo/img/Logo_B.png" alt="CuantiTrabajo" style="height:40px;">
            <div>
                <div style="font-size:1.05rem;font-weight:800;color:#ffffff;">CuantiTrabajo</div>
                <div style="font-size:0.7rem;color:rgba(216,243,220,0.65);"><?= ucfirst(htmlspecialchars($rol)) ?></div>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto py-6 px-4">
        <nav class="space-y-2">
            <!-- Dashboard (todos los roles) -->
            <a href="/CuantiTrabajoPrototipo/controllers/DashboardController.php"
               class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('DashboardController.php', $scriptActual) ?>">
                <i class="fas fa-border-all"></i>
                <span>Dashboard</span>
            </a>

            <!-- Menú exclusivo para administrador -->
            <?php if ($rol === 'administrador'): ?>
                <a href="/CuantiTrabajoPrototipo/controllers/TrabajadorController.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('TrabajadorController.php', $scriptActual) ?>">
                    <i class="fas fa-users"></i>
                    <span>Trabajadores</span>
                </a>
                <a href="/CuantiTrabajoPrototipo/controllers/LoteController.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('LoteController.php', $scriptActual) ?>">
                    <i class="fas fa-map"></i>
                    <span>Lotes</span>
                </a>
                <a href="/CuantiTrabajoPrototipo/controllers/ActividadController.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('ActividadController.php', $scriptActual) ?>">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Actividades Laborales</span>
                </a>
                <a href="/CuantiTrabajoPrototipo/controllers/PagoController.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('PagoController.php', $scriptActual) ?>">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Gestión de Pagos</span>
                </a>
                <a href="/CuantiTrabajoPrototipo/controllers/ActividadController.php?accion=tarifas"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= ($scriptActual === 'ActividadController.php' && $accionActual === 'tarifas') ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i>
                    <span>Tarifas y Valores</span>
                </a>
                <a href="/CuantiTrabajoPrototipo/controllers/AdminUsuarioController.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('AdminUsuarioController.php', $scriptActual) ?>">
                    <i class="fas fa-user-shield"></i>
                    <span>Usuarios del Sistema</span>
                </a>
            <?php endif; ?>

            <!-- Menú para secretaria -->
            <?php if ($rol === 'secretaria'): ?>
                <a href="/CuantiTrabajoPrototipo/controllers/TrabajadorController.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('TrabajadorController.php', $scriptActual) ?>">
                    <i class="fas fa-users"></i>
                    <span>Trabajadores</span>
                </a>
                <a href="/CuantiTrabajoPrototipo/controllers/LoteController.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('LoteController.php', $scriptActual) ?>">
                    <i class="fas fa-map"></i>
                    <span>Lotes</span>
                </a>
                <a href="/CuantiTrabajoPrototipo/controllers/ActividadController.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('ActividadController.php', $scriptActual) ?>">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Actividades Laborales</span>
                </a>
                <a href="/CuantiTrabajoPrototipo/controllers/PagoController.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?= sidebarActive('PagoController.php', $scriptActual) ?>">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Gestión de Pagos</span>
                </a>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Pie del sidebar: nombre de usuario, dark mode y logout -->
    <div style="padding:12px;border-top:1px solid rgba(255,255,255,0.12);background:#1B4332;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;margin-bottom:4px;">
            <span style="font-size:0.82rem;font-weight:600;color:rgba(216,243,220,0.9);">
                <?= htmlspecialchars($nombreCompleto) ?>
            </span>
            <button class="dark-toggle" id="darkToggle" title="Cambiar tema" onclick="toggleDarkMode()">
                <i class="fas fa-moon" id="darkIcon"></i>
            </button>
        </div>
        <a href="/CuantiTrabajoPrototipo/controllers/AuthController.php?accion=logout"
           class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link hover:text-red-400">
            <i class="fas fa-right-from-bracket"></i>
            <span>Cerrar sesión</span>
        </a>
    </div>
</aside>

<main style="flex:1;display:flex;flex-direction:column;min-height:100vh;background:#1B4332;min-width:0;overflow-y:auto;">
    <section style="padding:32px;padding-top:0;flex:1;background:#f2f6f4;">
```

---

## Posibles sabotajes y correcciones

### Sabotaje 1: Cambiar `$_SESSION['usuario']['rol']` por una clave incorrecta
**Síntoma:** Error fatal — "Undefined index: role" o el sidebar no muestra ningún menú porque `$rol` es NULL o vacío.

**Código dañado:**
```php
$rol = $_SESSION['usuario']['role'];   // 'role' en lugar de 'rol'
```

**Código correcto:**
```php
$rol = $_SESSION['usuario']['rol'];
```

---

### Sabotaje 2: Cambiar `'administrador'` en la condición del bloque de menú
**Síntoma:** El administrador no ve los menús de Tarifas, Usuarios del Sistema, etc. O la secretaria ve menús que no le corresponden.

**Código dañado:**
```php
<?php if ($rol === 'admin'): ?>   <!-- 'admin' en lugar de 'administrador' -->
    <a href="...TrabajadorController.php">Trabajadores</a>
    ...
<?php endif; ?>
```

**Código correcto:**
```php
<?php if ($rol === 'administrador'): ?>
    <a href="...TrabajadorController.php">Trabajadores</a>
    ...
<?php endif; ?>
```

---

### Sabotaje 3: Cambiar la URL del logout
**Síntoma:** Al hacer clic en "Cerrar sesión", el usuario es redirigido a una página inexistente (404) y la sesión no se destruye.

**Código dañado:**
```php
<a href="/CuantiTrabajoPrototipo/controllers/AuthController.php?accion=salir"
```

**Código correcto:**
```php
<a href="/CuantiTrabajoPrototipo/controllers/AuthController.php?accion=logout"
```

---

### Sabotaje 4: Cambiar la detección de tarifas activas en el sidebar
**Síntoma:** El enlace "Tarifas y Valores" nunca se resalta como activo aunque el usuario esté en esa página.

**Código dañado:**
```php
class="... <?= ($scriptActual === 'ActividadController.php' && $accionActual === 'tarifa') ? 'active' : '' ?>"
//                                                                                  ↑ 'tarifa' sin 's'
```

**Código correcto:**
```php
class="... <?= ($scriptActual === 'ActividadController.php' && $accionActual === 'tarifas') ? 'active' : '' ?>"
```

---

### Sabotaje 5: Eliminar el tag `<main>` y `<section>` al final del sidebar
**Síntoma:** El contenido principal de todas las páginas no se renderiza correctamente — el layout se rompe visualmente (el contenido aparece dentro del sidebar o sin el fondo correcto).

**Código dañado:**
```php
    </div>
</aside>
<!-- Falta el <main> y <section> -->
```

**Código correcto:**
```php
    </div>
</aside>

<main style="flex:1;display:flex;flex-direction:column;min-height:100vh;background:#1B4332;min-width:0;overflow-y:auto;">
    <section style="padding:32px;padding-top:0;flex:1;background:#f2f6f4;">
```
