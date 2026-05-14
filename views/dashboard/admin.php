<?php
// ============================================================
//  CuantiTrabajo — Vista: Dashboard Administrador
//  Archivo: views/dashboard/admin.php
//  NOTA: Renderizada por DashboardController.php
//  Variables inyectadas por el controlador:
//    $totalTrabajadores, $actividadesSemana, $actPendientes,
//    $totalPagado, $montoPagosPend, $numPagosPend,
//    $lotesActivos, $actRecientes, $distCargos,
//    $totalParaPct, $pagosRecientes, $titulo
// ============================================================

if (!isset($totalTrabajadores)) {
    header("Location: /CuantiTrabajoPrototipo/controllers/DashboardController.php");
    exit;
}

// Helper formato moneda
function fmt($n) { return '$' . number_format($n, 0, ',', '.'); }

// Iconos por cargo
$iconosCargo = [
    'Tractorista' => ['icon' => 'fa-tractor',    'color' => 'text-orange-500'],
    'Abonador'    => ['icon' => 'fa-seedling',    'color' => 'text-green-600'],
    'Fumigador'   => ['icon' => 'fa-spray-can',   'color' => 'text-blue-500'],
    'Regador'     => ['icon' => 'fa-faucet-drip', 'color' => 'text-cyan-600'],
];
$coloresBarra = ['bg-[#1B4332]','bg-[#2D6A4F]','bg-[#40916C]','bg-[#52B788]','bg-[#74C69D]'];
?>

<!-- Banner superior -->
<div class="topbar-banner flex justify-between items-center">
    <div>
        PANEL DE CONTROL ADMINISTRATIVO
        <div class="text-sm font-normal mt-1" style="text-transform:none;font-family:'Inter',sans-serif;color:rgba(255,255,255,0.75);">
            Gestion general de actividades laborales y pagos agricolas
        </div>
    </div>
    <div class="flex gap-3">
        <a href="/CuantiTrabajoPrototipo/controllers/ActividadController.php"
           class="btn-premium px-4 py-2 text-sm shadow-md flex items-center gap-2"
           style="font-family:'Inter',sans-serif;text-transform:none;letter-spacing:normal;">
            <i class="fas fa-plus"></i> Registrar Actividad
        </a>
        <a href="/CuantiTrabajoPrototipo/controllers/PagoController.php"
           class="px-4 py-2 text-sm shadow-md flex items-center gap-2 rounded-lg font-semibold"
           style="background:var(--accent);color:var(--bg-white);font-family:'Inter',sans-serif;text-transform:none;letter-spacing:normal;">
            <i class="fas fa-file-invoice-dollar"></i> Generar Pago
        </a>
    </div>
</div>

<div style="padding:32px;">
<!-- Tarjetas de métricas -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">

    <div class="premium-card stat-card">
        <div>
            <div class="title">Trabajadores Activos</div>
            <div class="value"><?= $totalTrabajadores ?></div>
            <div class="subtitle text-[var(--primary-light)]">Registrados en el sistema</div>
        </div>
        <div class="icon-box"><i class="fas fa-users"></i></div>
    </div>

    <div class="premium-card stat-card">
        <div>
            <div class="title">Total Pagado</div>
            <div class="value" style="font-size:1.6rem"><?= fmt($totalPagado) ?></div>
            <div class="subtitle text-green-600"><i class="fas fa-check-circle"></i> Pagos completados</div>
        </div>
        <div class="icon-box" style="background:#dcfce7;color:#166534;"><i class="fas fa-hand-holding-dollar"></i></div>
    </div>

    <div class="premium-card stat-card border-l-4" style="border-left-color:var(--accent);">
        <div>
            <div class="title">Pagos Pendientes</div>
            <div class="value" style="font-size:1.6rem"><?= fmt($montoPagosPend) ?></div>
            <div class="subtitle" style="color:#92400e;"><?= $numPagosPend ?> pago(s) por aprobar</div>
        </div>
        <div class="icon-box" style="background:#fef3c7;color:#92400e;"><i class="fas fa-file-invoice-dollar"></i></div>
    </div>

    <div class="premium-card stat-card">
        <div>
            <div class="title">Actividades (7 días)</div>
            <div class="value"><?= $actividadesSemana ?></div>
            <div class="subtitle" style="color:var(--primary-light);">
                <?= $actPendientes ?> pendiente(s) · <?= $lotesActivos ?> lote(s) activos
            </div>
        </div>
        <div class="icon-box"><i class="fas fa-tractor"></i></div>
    </div>

</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

    <!-- Actividades recientes -->
    <div class="premium-card p-6 lg:col-span-2">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-bold text-[var(--text-dark)] flex items-center gap-2">
                <i class="fas fa-clipboard-list text-[var(--primary)]"></i> Actividades Laborales Recientes
            </h3>
            <a href="/CuantiTrabajoPrototipo/controllers/ActividadController.php" class="text-sm text-[var(--primary)] font-semibold hover:underline">Ver todas</a>
        </div>

        <?php if (empty($actRecientes)): ?>
        <div class="text-center py-10 text-slate-400">
            <i class="fas fa-clipboard-list text-4xl mb-3 block opacity-30"></i>
            <p>No hay actividades registradas aun.</p>
            <a href="/CuantiTrabajoPrototipo/controllers/ActividadController.php" class="mt-3 inline-block btn-premium px-4 py-2 text-sm rounded-lg">Registrar primera actividad</a>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full premium-table text-left text-sm">
                <thead>
                    <tr>
                        <th class="p-3">Trabajador</th>
                        <th class="p-3">Cargo / Tipo</th>
                        <th class="p-3">Lote</th>
                        <th class="p-3 text-right">Subtotal</th>
                        <th class="p-3">Fecha</th>
                        <th class="p-3 text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($actRecientes as $a):
                    $cargo = $a['nombreCargo'] ?? 'Sin cargo';
                    $ic    = $iconosCargo[$cargo] ?? ['icon' => 'fa-hard-hat', 'color' => 'text-slate-500'];
                    $cls   = match($a['estadoConfirmacion']) {
                        'confirmado' => 'badge-active',
                        'rechazado'  => 'badge-inactive',
                        default      => 'badge-pending'
                    };
                ?>
                <tr class="hover:bg-slate-50 transition">
                    <td class="p-3">
                        <div class="font-semibold text-[var(--text-dark)]"><?= htmlspecialchars($a['nombreTrabajador'] ?? '—') ?></div>
                        <div class="text-xs text-[var(--text-muted)]">CC: <?= htmlspecialchars($a['documento'] ?? '—') ?></div>
                    </td>
                    <td class="p-3">
                        <div class="flex items-center gap-2">
                            <i class="fas <?= $ic['icon'] ?> <?= $ic['color'] ?>"></i>
                            <div>
                                <div><?= htmlspecialchars($cargo) ?></div>
                                <div class="text-xs text-slate-400"><?= htmlspecialchars($a['nombreTipo'] ?? '') ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="p-3">
                        <div class="font-medium"><?= htmlspecialchars($a['nombreLote'] ?? '—') ?></div>
                        <div class="text-xs text-slate-400"><?= number_format($a['tamanoHectareas'] ?? 0, 1) ?> ha</div>
                    </td>
                    <td class="p-3 text-right font-bold text-[var(--primary)]"><?= fmt($a['subtotal'] ?? 0) ?></td>
                    <td class="p-3 text-sm text-slate-500"><?= htmlspecialchars($a['fecha']) ?></td>
                    <td class="p-3 text-center">
                        <span class="<?= $cls ?> px-2.5 py-0.5 rounded-full text-xs font-semibold">
                            <?= ucfirst($a['estadoConfirmacion']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Panel lateral -->
    <div class="flex flex-col gap-6">

        <!-- Pagos pendientes -->
        <div class="premium-card p-6">
            <h3 class="text-lg font-bold text-[var(--text-dark)] mb-4 flex items-center gap-2">
                <i class="fas fa-file-invoice-dollar text-[var(--accent)]"></i> Pagos Pendientes
            </h3>
            <?php if (empty($pagosRecientes)): ?>
            <p class="text-slate-400 text-sm text-center py-4">No hay pagos pendientes.</p>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($pagosRecientes as $p): ?>
                <div class="bg-[var(--bg-main)] p-4 rounded-xl border border-[var(--border)] relative overflow-hidden">
                    <div class="absolute left-0 top-0 bottom-0 w-1 bg-[#2D6A4F]"></div>
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <div class="font-bold text-[var(--text-dark)] text-sm">Pago #<?= $p['idPago'] ?></div>
                            <div class="text-xs text-[var(--text-muted)]">
                                <?= date('d/m/Y', strtotime($p['periodoInicio'])) ?> — <?= date('d/m/Y', strtotime($p['periodoFin'])) ?>
                            </div>
                        </div>
                        <span class="badge-pending rounded text-xs font-bold px-2 py-0.5">Pendiente</span>
                    </div>
                    <div class="flex justify-between items-center mt-2">
                        <div class="text-xs text-slate-500">Generado <?= date('d/m/Y', strtotime($p['fechaGeneracion'])) ?></div>
                        <div class="font-bold text-[var(--text-dark)]"><?= fmt($p['totalPago']) ?></div>
                    </div>
                    <a href="/CuantiTrabajoPrototipo/controllers/PagoController.php" class="block w-full mt-3 py-1.5 bg-white border border-[var(--border)] rounded text-sm font-semibold text-center hover:bg-gray-50 transition">
                        Ver Detalle
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Distribución por cargo -->
        <div class="premium-card p-6">
            <h3 class="text-lg font-bold text-[var(--text-dark)] mb-5 flex items-center gap-2">
                <i class="fas fa-chart-pie text-[var(--primary)]"></i> Fuerza Laboral
            </h3>
            <?php if (empty($distCargos)): ?>
            <p class="text-slate-400 text-sm text-center py-4">Sin trabajadores registrados.</p>
            <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($distCargos as $i => $c):
                    $activos = (int)$c['activos'];
                    $total   = (int)$c['total'];
                    $pct     = $total > 0 ? round(($activos / $total) * 100) : 0;
                    $color   = $coloresBarra[$i % count($coloresBarra)];
                ?>
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="font-semibold text-slate-700"><?= htmlspecialchars($c['nombre'] ?? 'Sin cargo') ?></span>
                        <span class="font-bold text-[var(--primary)]">
                            <?= $activos ?> activo<?= $activos !== 1 ? 's' : '' ?>
                            <span class="text-slate-400 font-normal text-xs">/ <?= $total ?> total</span>
                        </span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2.5 relative overflow-hidden">
                        <div class="<?= $color ?> h-2.5 rounded-full transition-all duration-500"
                             style="width:<?= $pct ?>%"></div>
                    </div>
                    <div class="text-xs text-slate-400 mt-0.5 text-right"><?= $pct ?>% activos</div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

</div><!-- /padding wrapper -->