<?php
// Sidebar usa la sesión — ya iniciada por header.php
$rol            = $_SESSION['usuario']['rol'];
$nombreCompleto = $_SESSION['usuario']['nombre']; // ← corregido: 'nombre' singular
?>

<aside class="w-64 sidebar-premium flex-shrink-0 flex flex-col h-screen sticky top-0">
    <div style="height:80px;display:flex;align-items:center;border-bottom:1px solid rgba(255,255,255,0.12);padding:0 20px;background:#1B4332;">
        <div class="flex items-center gap-3">
            <img src="../../img/Logo_B.png" alt="CuantiTrabajo" style="height:40px;">
            <div>
                <div style="font-size:1.05rem;font-weight:800;color:#ffffff;font-family:'Outfit',sans-serif;line-height:1.2;">CuantiTrabajo</div>
                <div style="font-size:0.7rem;color:rgba(216,243,220,0.65);">Administrador</div>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto py-6 px-4">
        <nav class="space-y-2">
            <!-- El controlador marcará 'active' dinámicamente si es necesario, aquí lo dejamos fijo para admin.php -->
            <a href="admin.php" class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin.php' ? 'active' : ''; ?>">
                <i class="fas fa-border-all"></i>
                <span>Dashboard</span>
            </a>

            <?php if ($rol === 'administrador'): ?>
                <a href="trabajadores.php" class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'trabajadores.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Trabajadores</span>
                </a>


                <a href="lotes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'lotes.php' ? 'active' : ''; ?>">
                    <i class="fas fa-map"></i>
                    <span>Lotes</span>
                </a>
                <a href="actividades.php" class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'actividades.php' ? 'active' : ''; ?>">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Actividades Laborales</span>
                </a>
                <a href="pagos.php" class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'pagos.php' ? 'active' : ''; ?>">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Gestión de Pagos</span>
                </a>
                <a href="tarifas.php" class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'tarifas.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tags"></i>
                    <span>Tarifas y Valores</span>
                </a>
                <a href="usuarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-shield"></i>
                    <span>Usuarios del Sistema</span>
                </a>
            <?php endif; ?>

            <?php if ($rol === 'secretaria'): ?>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link">
                    <i class="fas fa-users"></i>
                    <span>Trabajadores</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link">
                    <i class="fas fa-chart-line"></i>
                    <span>Actividades</span>
                </a>
            <?php endif; ?>
        </nav>
    </div>

    <div style="padding:12px;border-top:1px solid rgba(255,255,255,0.12);background:#1B4332;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;margin-bottom:4px;">
            <span style="font-size:0.82rem;font-weight:600;color:rgba(216,243,220,0.9);">
                <?= htmlspecialchars($nombreCompleto) ?>
            </span>
            <button class="dark-toggle" id="darkToggle" title="Cambiar tema" onclick="toggleDarkMode()">
                <i class="fas fa-moon" id="darkIcon"></i>
            </button>
        </div>
        <a href="../../controllers/AuthController.php?accion=logout"
           class="flex items-center gap-3 px-4 py-3 rounded-lg sidebar-link hover:text-red-400">
            <i class="fas fa-right-from-bracket"></i>
            <span>Cerrar sesión</span>
        </a>
    </div>
</aside>

<main style="flex:1;display:flex;flex-direction:column;min-height:100vh;background:#f2f6f4;min-width:0;overflow-y:auto;">
    <section style="padding:32px;flex:1;background:#f2f6f4;">
