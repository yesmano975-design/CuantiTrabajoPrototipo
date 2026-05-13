<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../usuarios/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Pago.php';
require_once __DIR__ . '/../../models/ActividadLaboral.php';

$database = new Database();
$db       = $database->conectar();
$model    = new Pago($db);
$actModel = new ActividadLaboral($db);

$semanas  = $model->obtenerSemanasConActividades();
$historial = $model->obtenerHistorialPagos();

// Semana seleccionada (por GET o la mas reciente)
$lunesActual  = $_GET['lunes']  ?? ($semanas[0]['lunes']  ?? null);
$sabadoActual = $_GET['sabado'] ?? ($semanas[0]['sabado'] ?? null);

$resumenSemana = [];
if ($lunesActual && $sabadoActual) {
    $resumenSemana = $model->obtenerResumenSemana($lunesActual, $sabadoActual);
}

$titulo = "Gestion de Pagos";
require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<?php if (isset($_SESSION['alert'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({
        icon:  '<?= $_SESSION["alert"]["icon"] ?>',
        title: '<?= htmlspecialchars($_SESSION["alert"]["title"]) ?>',
        text:  '<?= htmlspecialchars($_SESSION["alert"]["text"]) ?>',
        confirmButtonText: 'Aceptar',
        confirmButtonColor: 'var(--primary)'
    });
});
</script>
<?php unset($_SESSION['alert']); endif; ?>

<div class="space-y-8">

    <!-- Selector de semana + boton generar -->
    <div class="premium-card p-6">
        <div class="flex flex-col md:flex-row md:items-end gap-4 justify-between">
            <div>
                <h2 class="text-2xl font-bold text-[var(--text-dark)] font-['Outfit'] mb-1">
                    Gestion de <span class="text-[var(--primary)]">Pagos</span>
                </h2>
                <p class="text-sm text-slate-500">Selecciona una semana (Lunes a Sabado) para ver el resumen y generar el pago dominical.</p>
            </div>
            <?php if (!empty($semanas)): ?>
            <form method="GET" action="" class="flex items-end gap-3">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Semana</label>
                    <select name="lunes" onchange="this.form.submit()"
                        class="px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white text-sm min-w-[260px]">
                        <?php foreach ($semanas as $s): ?>
                        <option value="<?= $s['lunes'] ?>"
                            data-sabado="<?= $s['sabado'] ?>"
                            <?= $s['lunes'] === $lunesActual ? 'selected' : '' ?>>
                            <?= date('d/m/Y', strtotime($s['lunes'])) ?> al <?= date('d/m/Y', strtotime($s['sabado'])) ?>
                            — $<?= number_format($s['totalSemana'], 0, ',', '.') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="sabado" id="sabadoHidden" value="<?= htmlspecialchars($sabadoActual ?? '') ?>">
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($semanas)): ?>
    <!-- Sin actividades confirmadas -->
    <div class="premium-card p-12 text-center text-slate-400">
        <i class="fas fa-calendar-xmark text-5xl mb-4 block opacity-30"></i>
        <p class="text-lg font-semibold">No hay actividades confirmadas aun.</p>
        <p class="text-sm mt-1">Confirma actividades en el apartado de Actividades Laborales para generar pagos.</p>
    </div>

    <?php else: ?>

    <!-- Resumen de la semana seleccionada -->
    <?php
        $totalSemana = array_sum(array_column($resumenSemana, 'totalTrabajador'));
        $yaGenerado  = $model->existePagoSemana($lunesActual, $sabadoActual);
    ?>
    <div class="premium-card p-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="text-xl font-bold text-[var(--text-dark)] font-['Outfit']">
                    Semana del <span class="text-[var(--primary)]"><?= date('d/m/Y', strtotime($lunesActual)) ?></span>
                    al <span class="text-[var(--primary)]"><?= date('d/m/Y', strtotime($sabadoActual)) ?></span>
                </h3>
                <p class="text-sm text-slate-500 mt-1">
                    <?= count($resumenSemana) ?> trabajador(es) · Pago domingo <?= date('d/m/Y', strtotime($sabadoActual . ' +1 day')) ?>
                </p>
            </div>
            <div class="flex items-center gap-3">
                <?php if ($yaGenerado): ?>
                <span class="badge-active px-4 py-2 rounded-lg text-sm font-semibold flex items-center gap-2">
                    <i class="fas fa-check-circle"></i> Pago generado
                </span>
                <?php else: ?>
                <form action="../../controllers/PagoController.php?accion=generarPago" method="POST"
                      onsubmit="return confirmarGenerar(event)">
                    <input type="hidden" name="lunes"  value="<?= htmlspecialchars($lunesActual) ?>">
                    <input type="hidden" name="sabado" value="<?= htmlspecialchars($sabadoActual) ?>">
                    <button type="submit" class="btn-premium px-5 py-2 text-sm flex items-center gap-2">
                        <i class="fas fa-money-bill-wave"></i> Generar Pago
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabla por trabajador -->
        <div class="space-y-3">
            <?php foreach ($resumenSemana as $tr): ?>
            <div class="border border-[var(--border)] rounded-xl overflow-hidden">
                <!-- Cabecera trabajador -->
                <div class="flex items-center justify-between px-5 py-3 bg-slate-50 cursor-pointer hover:bg-[var(--primary-ultra)] transition"
                     onclick="toggleDetalle('det_<?= $tr['idTrabajador'] ?>')">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-[var(--primary)] text-white flex items-center justify-center font-bold text-sm">
                            <?= strtoupper(substr($tr['nombreTrabajador'], 0, 1)) ?>
                        </div>
                        <div>
                            <div class="font-semibold text-slate-800"><?= htmlspecialchars($tr['nombreTrabajador']) ?></div>
                            <div class="text-xs text-slate-400"><?= htmlspecialchars($tr['nombreCargo'] ?? 'Sin cargo') ?> · <?= $tr['numActividades'] ?> actividad(es)</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-lg font-bold text-[var(--primary)]">
                            $<?= number_format($tr['totalTrabajador'], 0, ',', '.') ?>
                        </span>
                        <i class="fas fa-chevron-down text-slate-400 text-xs transition-transform" id="icon_<?= $tr['idTrabajador'] ?>"></i>
                    </div>
                </div>
                <!-- Detalle actividades (colapsable) -->
                <div id="det_<?= $tr['idTrabajador'] ?>" class="hidden">
                    <?php
                        $detalles = $model->obtenerActividadesTrabajadorSemana(
                            $tr['idTrabajador'], $lunesActual, $sabadoActual
                        );
                    ?>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-white border-t border-[var(--border)]">
                                <th class="px-5 py-2 text-left text-xs text-slate-400 font-semibold">Fecha</th>
                                <th class="px-5 py-2 text-left text-xs text-slate-400 font-semibold">Tipo</th>
                                <th class="px-5 py-2 text-left text-xs text-slate-400 font-semibold">Lote</th>
                                <th class="px-5 py-2 text-right text-xs text-slate-400 font-semibold">Cant.</th>
                                <th class="px-5 py-2 text-center text-xs text-slate-400 font-semibold">Pasadas</th>
                                <th class="px-5 py-2 text-right text-xs text-slate-400 font-semibold">Valor Unit.</th>
                                <th class="px-5 py-2 text-right text-xs text-slate-400 font-semibold">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                        <?php foreach ($detalles as $d): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-2 text-slate-600"><?= htmlspecialchars($d['fecha']) ?></td>
                            <td class="px-5 py-2">
                                <div class="font-medium"><?= htmlspecialchars($d['nombreTipo']) ?></div>
                                <div class="text-xs text-slate-400"><?= htmlspecialchars($d['unidadMedida']) ?></div>
                            </td>
                            <td class="px-5 py-2 text-slate-600"><?= htmlspecialchars($d['nombreLote']) ?> <span class="text-xs text-slate-400"><?= htmlspecialchars($d['referenciaLote']) ?></span></td>
                            <td class="px-5 py-2 text-right font-semibold"><?= intval($d['cantidad']) ?></td>
                            <td class="px-5 py-2 text-center">
                                <?php if (!empty($d['numeroPasada']) && $d['numeroPasada'] > 1): ?>
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700">
                                    <i class="fas fa-rotate"></i> x<?= intval($d['numeroPasada']) ?>
                                </span>
                                <?php else: ?>
                                <span class="text-slate-300">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-2 text-right text-slate-500">$<?= number_format($d['valorUnitario'], 0, ',', '.') ?></td>
                            <td class="px-5 py-2 text-right font-bold text-[var(--primary)]">$<?= number_format($d['subtotal'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Total semana -->
        <div class="mt-4 flex justify-end">
            <div class="bg-[var(--primary)] text-white rounded-xl px-6 py-3 flex items-center gap-4">
                <span class="text-sm font-medium opacity-80">Total a pagar esta semana</span>
                <span class="text-2xl font-bold">$<?= number_format($totalSemana, 0, ',', '.') ?></span>
            </div>
        </div>
    </div>

    <!-- Historial de pagos generados -->
    <?php if (!empty($historial)): ?>
    <div class="premium-card p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
            <h3 class="text-xl font-bold text-[var(--text-dark)] font-['Outfit']">
                Historial de <span class="text-[var(--primary)]">Pagos</span>
            </h3>
            <!-- Filtros -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label class="text-xs font-semibold text-slate-500 whitespace-nowrap">Desde</label>
                    <input type="date" id="filtroDesde"
                        class="px-3 py-1.5 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-[var(--primary)] outline-none"
                        onchange="filtrarHistorial()">
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-xs font-semibold text-slate-500 whitespace-nowrap">Hasta</label>
                    <input type="date" id="filtroHasta"
                        class="px-3 py-1.5 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-[var(--primary)] outline-none"
                        onchange="filtrarHistorial()">
                </div>
                <select id="filtroEstado" onchange="filtrarHistorial()"
                    class="px-3 py-1.5 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                    <option value="">Todos los estados</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="pagado">Pagado</option>
                </select>
                <button onclick="limpiarFiltros()"
                    class="px-3 py-1.5 text-xs font-semibold text-slate-500 border border-slate-300 rounded-lg hover:bg-slate-50 transition flex items-center gap-1">
                    <i class="fas fa-xmark"></i> Limpiar
                </button>
            </div>
        </div>

        <!-- Contador de resultados -->
        <p id="contadorResultados" class="text-xs text-slate-400 mb-3"></p>

        <div class="overflow-x-auto">
            <table class="w-full text-left premium-table text-sm rounded-xl overflow-hidden border border-[var(--border)]">
                <thead>
                    <tr>
                        <th class="p-4">#</th>
                        <th class="p-4">Periodo</th>
                        <th class="p-4">Fecha Generacion</th>
                        <th class="p-4 text-right">Total</th>
                        <th class="p-4 text-center">Estado</th>
                        <th class="p-4 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaHistorial" class="divide-y divide-slate-100">
                <?php foreach ($historial as $p): ?>
                <tr class="hover:bg-slate-50 transition fila-historial"
                    data-fecha="<?= $p['fechaGeneracion'] ?>"
                    data-estado="<?= $p['estado'] ?>">
                    <td class="p-4 text-slate-400 font-mono">#<?= $p['idPago'] ?></td>
                    <td class="p-4">
                        <div class="font-medium"><?= date('d/m/Y', strtotime($p['periodoInicio'])) ?> — <?= date('d/m/Y', strtotime($p['periodoFin'])) ?></div>
                        <div class="text-xs text-slate-400"><?= $p['numDetalles'] ?> actividades incluidas</div>
                    </td>
                    <td class="p-4 text-slate-500"><?= date('d/m/Y', strtotime($p['fechaGeneracion'])) ?></td>
                    <td class="p-4 text-right font-bold text-[var(--primary)]">$<?= number_format($p['totalPago'], 0, ',', '.') ?></td>
                    <td class="p-4 text-center">
                        <?php if ($p['estado'] === 'pagado'): ?>
                        <span class="badge-active px-2.5 py-0.5 rounded-full text-xs font-semibold">Pagado</span>
                        <?php else: ?>
                        <span class="badge-pending px-2.5 py-0.5 rounded-full text-xs font-semibold">Pendiente</span>
                        <?php endif; ?>
                    </td>
                    <td class="p-4 text-center">
                        <?php if ($p['estado'] !== 'pagado'): ?>
                        <a href="../../controllers/PagoController.php?accion=marcarPagado&id=<?= $p['idPago'] ?>"
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-green-600 text-white text-xs font-semibold hover:bg-green-700 transition shadow-sm"
                           onclick="return confirmarPagado(event, this, <?= $p['idPago'] ?>)">
                            <i class="fas fa-circle-check"></i> Validar Pago
                        </a>
                        <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 text-green-600 text-xs font-semibold">
                            <i class="fas fa-circle-check"></i> Pagado
                        </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div id="sinResultados" class="hidden text-center py-8 text-slate-400">
                <i class="fas fa-filter text-3xl mb-2 block opacity-30"></i>
                No hay pagos que coincidan con los filtros aplicados.
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; ?>

</div>

<script>
    function toggleDetalle(id) {
        const el   = document.getElementById(id);
        const idTr = id.replace('det_', '');
        const icon = document.getElementById('icon_' + idTr);
        el.classList.toggle('hidden');
        icon.style.transform = el.classList.contains('hidden') ? '' : 'rotate(180deg)';
    }

    // Sincronizar sabado al cambiar semana
    document.querySelector('select[name="lunes"]')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        document.getElementById('sabadoHidden').value = opt.dataset.sabado;
    });

    function confirmarGenerar(e) {
        e.preventDefault();
        const form = e.target;
        Swal.fire({
            icon: 'question',
            title: 'Generar pago semanal?',
            text: 'Se registrara el pago con todas las actividades confirmadas de esta semana.',
            showCancelButton: true,
            confirmButtonText: 'Si, generar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: 'var(--primary)',
            cancelButtonColor: '#64748b'
        }).then(result => {
            if (result.isConfirmed) form.submit();
        });
        return false;
    }

    function filtrarHistorial() {
        const desde  = document.getElementById('filtroDesde').value;
        const hasta  = document.getElementById('filtroHasta').value;
        const estado = document.getElementById('filtroEstado').value;
        const filas  = document.querySelectorAll('.fila-historial');
        let visibles = 0;

        filas.forEach(fila => {
            const fecha      = fila.dataset.fecha;   // YYYY-MM-DD
            const estadoFila = fila.dataset.estado;

            const pasaDesde  = !desde || fecha >= desde;
            const pasaHasta  = !hasta || fecha <= hasta;
            const pasaEstado = !estado || estadoFila === estado;

            if (pasaDesde && pasaHasta && pasaEstado) {
                fila.style.display = '';
                visibles++;
            } else {
                fila.style.display = 'none';
            }
        });

        document.getElementById('sinResultados').classList.toggle('hidden', visibles > 0);
        document.getElementById('tablaHistorial').closest('table').classList.toggle('hidden', visibles === 0);
        document.getElementById('contadorResultados').textContent =
            visibles === filas.length ? '' : `Mostrando ${visibles} de ${filas.length} pagos`;
    }

    function limpiarFiltros() {
        document.getElementById('filtroDesde').value  = '';
        document.getElementById('filtroHasta').value  = '';
        document.getElementById('filtroEstado').value = '';
        filtrarHistorial();
    }
        e.preventDefault();
        Swal.fire({
            icon: 'success',
            title: 'Validar pago #' + id,
            html: `<p class="text-slate-600">Al confirmar, este pago quedara registrado como <strong class="text-green-600">Pagado</strong> y no podra revertirse.</p>`,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-circle-check mr-1"></i> Si, validar pago',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b'
        }).then(result => {
            if (result.isConfirmed) window.location.href = link.href;
        });
        return false;
    }
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>