<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../usuarios/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/ActividadLaboral.php';
require_once __DIR__ . '/../../models/Trabajador.php';
require_once __DIR__ . '/../../models/Lote.php';

$database        = new Database();
$db              = $database->conectar();
$model           = new ActividadLaboral($db);
$trabajadorModel = new Trabajador($db);
$loteModel       = new Lote($db);

$actividades  = $model->obtenerActividadesCompletas();
$tarifasVivas = $model->obtenerValoresActivos();
$trabajadores = $trabajadorModel->obtenerTodos();
$lotes        = $loteModel->obtenerTodos();

$titulo = "Actividades Laborales";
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

    <!-- Tarjetas resumen -->
    <?php
        $total      = count($actividades);
        $confirmadas = count(array_filter($actividades, fn($a) => $a['estadoConfirmacion'] === 'confirmado'));
        $pendientes  = count(array_filter($actividades, fn($a) => $a['estadoConfirmacion'] === 'pendiente'));
        $subtotalTotal = array_sum(array_column($actividades, 'subtotal'));
    ?>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="premium-card stat-card">
            <div>
                <div class="title">Total Actividades</div>
                <div class="value"><?= $total ?></div>
                <div class="subtitle">Registradas</div>
            </div>
            <div class="icon-box"><i class="fas fa-clipboard-list"></i></div>
        </div>
        <div class="premium-card stat-card">
            <div>
                <div class="title">Confirmadas</div>
                <div class="value"><?= $confirmadas ?></div>
                <div class="subtitle">Aprobadas</div>
            </div>
            <div class="icon-box" style="background:#dcfce7;color:#166534"><i class="fas fa-check-circle"></i></div>
        </div>
        <div class="premium-card stat-card">
            <div>
                <div class="title">Pendientes</div>
                <div class="value"><?= $pendientes ?></div>
                <div class="subtitle">Por revisar</div>
            </div>
            <div class="icon-box" style="background:#fef3c7;color:#92400e"><i class="fas fa-clock"></i></div>
        </div>
        <div class="premium-card stat-card">
            <div>
                <div class="title">Total a Pagar</div>
                <div class="value" style="font-size:1.4rem">$<?= number_format($subtotalTotal, 0, ',', '.') ?></div>
                <div class="subtitle">Acumulado</div>
            </div>
            <div class="icon-box" style="background:#eff6ff;color:#1d4ed8"><i class="fas fa-dollar-sign"></i></div>
        </div>
    </div>

    <!-- Tabla principal -->
    <div class="premium-card p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-[var(--text-dark)] font-['Outfit']">
                Actividades <span class="text-[var(--primary)]">Laborales</span>
            </h2>
            <button onclick="openModal('modalCrear')" class="btn-premium px-5 py-2 text-sm flex items-center gap-2">
                <i class="fas fa-plus"></i> Registrar Actividad
            </button>
        </div>

        <div class="mb-4">
            <input type="text" id="buscador" placeholder="Buscar por trabajador, lote o tipo..."
                oninput="filtrarTabla()"
                class="w-full md:w-96 px-4 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-[var(--primary)] outline-none">
        </div>

        <div class="overflow-x-auto">
            <table id="tablaActividades" class="w-full text-left premium-table text-sm rounded-xl overflow-hidden border border-[var(--border)]">
                <thead>
                    <tr>
                        <th class="p-4">Fecha</th>
                        <th class="p-4">Trabajador</th>
                        <th class="p-4">Tipo / Actividad</th>
                        <th class="p-4">Lote</th>
                        <th class="p-4 text-right">Cant.</th>
                        <th class="p-4 text-center">Pasadas</th>
                        <th class="p-4 text-right">Valor Unit.</th>
                        <th class="p-4 text-right">Subtotal</th>
                        <th class="p-4 text-center">Estado</th>
                        <th class="p-4 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($actividades as $a):
                    $cls = match($a['estadoConfirmacion']) {
                        'confirmado' => 'bg-green-100 text-green-700',
                        'rechazado'  => 'bg-red-100 text-red-700',
                        default      => 'bg-[#e8f5ee] text-[#1B4332]'
                    };
                ?>
                <tr class="hover:bg-slate-50 transition">
                    <td class="p-4 whitespace-nowrap"><?= htmlspecialchars($a['fecha']) ?></td>
                    <td class="p-4">
                        <div class="font-medium"><?= htmlspecialchars($a['nombreTrabajador'] ?? '—') ?></div>
                        <div class="text-xs text-slate-400"><?= htmlspecialchars($a['nombreCargo'] ?? '') ?></div>
                    </td>
                    <td class="p-4">
                        <div class="font-medium"><?= htmlspecialchars($a['nombreTipo'] ?? '—') ?></div>
                        <div class="text-xs text-slate-400"><?= htmlspecialchars($a['unidadMedida'] ?? '') ?></div>
                    </td>
                    <td class="p-4">
                        <div><?= htmlspecialchars($a['nombreLote'] ?? '—') ?></div>
                        <div class="text-xs text-slate-400"><?= htmlspecialchars($a['referenciaLote'] ?? '') ?></div>
                    </td>
                    <td class="p-4 text-right font-semibold"><?= intval($a['cantidad']) ?></td>
                    <td class="p-4 text-center">
                        <?php if (!empty($a['numeroPasada']) && $a['numeroPasada'] > 1): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold bg-[#d8f3dc] text-[#1B4332]">
                                <i class="fas fa-rotate"></i> x<?= intval($a['numeroPasada']) ?>
                            </span>
                        <?php else: ?>
                            <span class="text-slate-300 text-xs">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="p-4 text-right text-slate-500">$<?= number_format($a['valorUnitario'] ?? 0, 0, ',', '.') ?></td>
                    <td class="p-4 text-right font-bold text-[var(--primary)]">$<?= number_format($a['subtotal'] ?? 0, 0, ',', '.') ?></td>
                    <td class="p-4 text-center">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $cls ?>">
                            <?= ucfirst($a['estadoConfirmacion']) ?>
                        </span>
                    </td>
                    <td class="p-4 text-center">
                        <div class="flex items-center justify-center gap-1">
                            <button type="button" onclick='openEditModal(<?= htmlspecialchars(json_encode($a)) ?>)'
                                class="px-2 py-1 rounded border text-[var(--primary)] border-[var(--primary)] hover:bg-[var(--primary-ultra)] transition text-xs" title="Editar">
                                <i class="fas fa-pen"></i>
                            </button>
                            <a href="../../controllers/ActividadController.php?accion=eliminarActividad&id=<?= $a['idActividadLaboral'] ?>"
                               class="px-2 py-1 rounded border text-red-600 border-red-300 hover:bg-red-50 transition text-xs" title="Eliminar"
                               onclick="return confirmarEliminarActividad(event, this)">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php if ($a['estadoConfirmacion'] === 'pendiente'): ?>
                            <a href="../../controllers/ActividadController.php?accion=cambiarEstado&id=<?= $a['idActividadLaboral'] ?>&estado=confirmado"
                               class="px-2 py-1 rounded border text-green-600 border-green-300 hover:bg-green-50 transition text-xs" title="Confirmar"
                               onclick="return confirmarAccion(event, this, 'confirmar')">
                                <i class="fas fa-check"></i>
                            </a>
                            <a href="../../controllers/ActividadController.php?accion=cambiarEstado&id=<?= $a['idActividadLaboral'] ?>&estado=rechazado"
                               class="px-2 py-1 rounded border text-red-600 border-red-300 hover:bg-red-50 transition text-xs" title="Rechazar"
                               onclick="return confirmarAccion(event, this, 'rechazar')">
                                <i class="fas fa-times"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($actividades)): ?>
                <tr>
                    <td colspan="10" class="p-8 text-center text-slate-400">
                        <i class="fas fa-clipboard-list text-3xl mb-2 block opacity-30"></i>
                        No hay actividades registradas aun.
                    </td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>


<!-- MODAL: Registrar Actividad -->
<div id="modalCrear" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="premium-card w-full max-w-2xl overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-[var(--border)] bg-[var(--primary)] text-white">
            <h3 class="text-xl font-bold font-['Outfit']">
                <i class="fas fa-plus mr-2"></i>Registrar Actividad
            </h3>
            <button onclick="closeModal('modalCrear')" class="text-white hover:text-[var(--accent)]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form action="../../controllers/ActividadController.php?accion=crearActividad" method="POST" class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tipo / Tarifa vigente *</label>
                    <select name="idValorActividad" id="crear_tarifa" required onchange="ajustarCamposPorUnidad(this, 'crear')"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                        <option value="">Selecciona tipo y tarifa...</option>
                        <?php foreach ($tarifasVivas as $tv): ?>
                        <option value="<?= $tv['idValorActividad'] ?>" data-unidad="<?= htmlspecialchars($tv['unidadMedida']) ?>">
                            <?= htmlspecialchars($tv['nombreTipo']) ?> — $<?= number_format($tv['valorUnitario'], 0, ',', '.') ?> / <?= htmlspecialchars($tv['unidadMedida']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Trabajador *</label>
                    <select name="idTrabajador" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                        <option value="">Selecciona trabajador...</option>
                        <?php foreach ($trabajadores as $tr): ?>
                        <option value="<?= $tr['idTrabajador'] ?>"><?= htmlspecialchars($tr['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Lote *</label>
                    <select name="idLote" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                        <option value="">Selecciona lote...</option>
                        <?php foreach ($lotes as $lt): ?>
                        <option value="<?= $lt['idLote'] ?>"><?= htmlspecialchars($lt['nombre']) ?> (<?= htmlspecialchars($lt['referencia']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Fecha *</label>
                    <input type="date" name="fecha" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div id="crear_cantidad_wrap">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Cantidad *</label>
                    <input type="number" name="cantidad" id="crear_cantidad" required min="1" placeholder="Ej: 10"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div id="crear_pasada_wrap">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">N Pasada <span class="font-normal text-slate-400 text-xs">(opcional)</span></label>
                    <input type="number" name="numeroPasada" id="crear_pasada" min="1" placeholder="Ej: 1"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Observacion</label>
                    <textarea name="observacion" rows="2" placeholder="Notas adicionales..."
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none resize-none"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t mt-2">
                <button type="button" onclick="closeModal('modalCrear')"
                    class="px-5 py-2 text-[var(--text-muted)] bg-[var(--border)] hover:bg-gray-200 rounded-lg transition font-semibold">
                    Cancelar
                </button>
                <button type="submit" class="btn-premium px-5 py-2 rounded-lg shadow">
                    Guardar
                </button>
            </div>
        </form>
    </div>
</div>


<!-- MODAL: Editar Actividad -->
<div id="modalEditar" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="premium-card w-full max-w-2xl overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-[var(--border)] bg-[var(--primary)] text-white">
            <h3 class="text-xl font-bold font-['Outfit']">
                <i class="fas fa-pen mr-2"></i>Editar Actividad
            </h3>
            <button onclick="closeModal('modalEditar')" class="text-white hover:text-[var(--accent)]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form action="../../controllers/ActividadController.php?accion=editarActividad" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="idActividadLaboral" id="edit_id">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tipo / Tarifa vigente *</label>
                    <select name="idValorActividad" id="edit_idValorActividad" required onchange="ajustarCamposPorUnidad(this, 'edit')"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                        <option value="">Selecciona tipo y tarifa...</option>
                        <?php foreach ($tarifasVivas as $tv): ?>
                        <option value="<?= $tv['idValorActividad'] ?>" data-unidad="<?= htmlspecialchars($tv['unidadMedida']) ?>">
                            <?= htmlspecialchars($tv['nombreTipo']) ?> — $<?= number_format($tv['valorUnitario'], 0, ',', '.') ?> / <?= htmlspecialchars($tv['unidadMedida']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Trabajador *</label>
                    <select name="idTrabajador" id="edit_idTrabajador" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                        <option value="">Selecciona trabajador...</option>
                        <?php foreach ($trabajadores as $tr): ?>
                        <option value="<?= $tr['idTrabajador'] ?>"><?= htmlspecialchars($tr['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Lote *</label>
                    <select name="idLote" id="edit_idLote" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                        <option value="">Selecciona lote...</option>
                        <?php foreach ($lotes as $lt): ?>
                        <option value="<?= $lt['idLote'] ?>"><?= htmlspecialchars($lt['nombre']) ?> (<?= htmlspecialchars($lt['referencia']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Fecha *</label>
                    <input type="date" name="fecha" id="edit_fecha" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div id="edit_cantidad_wrap">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Cantidad *</label>
                    <input type="number" name="cantidad" id="edit_cantidad" required min="1"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div id="edit_pasada_wrap">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">N Pasada</label>
                    <input type="number" name="numeroPasada" id="edit_numeroPasada" min="1"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Observacion</label>
                    <textarea name="observacion" id="edit_observacion" rows="2"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none resize-none"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t mt-2">
                <button type="button" onclick="closeModal('modalEditar')"
                    class="px-5 py-2 text-[var(--text-muted)] bg-[var(--border)] hover:bg-gray-200 rounded-lg transition font-semibold">
                    Cancelar
                </button>
                <button type="submit" class="btn-premium px-5 py-2 rounded-lg shadow">
                    Actualizar
                </button>
            </div>
        </form>
    </div>
</div>


<script>
    function openModal(id)  { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

    // Ajusta campos según unidad de medida
    function ajustarCamposPorUnidad(select, prefijo) {
        const opt     = select.options[select.selectedIndex];
        const unidad  = (opt.dataset.unidad || '').toLowerCase();
        const esDia   = unidad === 'dia';

        const cantWrap   = document.getElementById(prefijo + '_cantidad_wrap');
        const pasadaWrap = document.getElementById(prefijo + '_pasada_wrap');
        const cantInput  = document.getElementById(prefijo + '_cantidad');
        const pasadaInput = document.getElementById(prefijo + '_pasada');

        if (esDia) {
            // Dia: cantidad fija = 1, sin pasadas
            cantInput.value    = 1;
            cantInput.readOnly = true;
            cantInput.classList.add('bg-slate-50', 'text-slate-400', 'cursor-not-allowed');
            pasadaWrap.style.display = 'none';
            if (pasadaInput) { pasadaInput.value = ''; pasadaInput.removeAttribute('required'); }
        } else {
            // Hectarea / Hora: campos normales
            cantInput.readOnly = false;
            cantInput.classList.remove('bg-slate-50', 'text-slate-400', 'cursor-not-allowed');
            if (cantInput.value == 1 && esDia === false) cantInput.value = '';
            pasadaWrap.style.display = '';
        }
    }

    function openEditModal(a) {
        document.getElementById('edit_id').value               = a.idActividadLaboral;
        document.getElementById('edit_idValorActividad').value = a.idValorActividad ?? '';
        document.getElementById('edit_idTrabajador').value     = a.idTrabajador     ?? '';
        document.getElementById('edit_idLote').value           = a.idLote           ?? '';
        document.getElementById('edit_fecha').value            = a.fecha            ?? '';
        document.getElementById('edit_cantidad').value         = a.cantidad         ?? '';
        document.getElementById('edit_numeroPasada').value     = a.numeroPasada     ?? '';
        document.getElementById('edit_observacion').value      = a.observacion      ?? '';
        openModal('modalEditar');
    }

    function filtrarTabla() {
        const filtro = document.getElementById('buscador').value.toLowerCase();
        document.querySelectorAll('#tablaActividades tbody tr').forEach(fila => {
            fila.style.display = fila.textContent.toLowerCase().includes(filtro) ? '' : 'none';
        });
    }

    function confirmarEliminarActividad(e, link) {
        e.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: 'Eliminar actividad',
            text: 'Esta accion no se puede deshacer.',
            showCancelButton: true,
            confirmButtonText: 'Si, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b'
        }).then(result => {
            if (result.isConfirmed) window.location.href = link.href;
        });
        return false;
    }

    function confirmarAccion(e, link, tipo) {
        e.preventDefault();
        const esConfirmar = tipo === 'confirmar';
        Swal.fire({
            icon:  esConfirmar ? 'question' : 'warning',
            title: esConfirmar ? 'Confirmar actividad' : 'Rechazar actividad',
            text:  esConfirmar
                ? 'Esta actividad quedara marcada como confirmada.'
                : 'Esta actividad quedara marcada como rechazada.',
            showCancelButton:   true,
            confirmButtonText:  esConfirmar ? 'Si, confirmar' : 'Si, rechazar',
            cancelButtonText:   'Cancelar',
            confirmButtonColor: esConfirmar ? 'var(--primary)' : '#dc2626',
            cancelButtonColor:  '#64748b'
        }).then(result => {
            if (result.isConfirmed) window.location.href = link.href;
        });
        return false;
    }

    // Cerrar modal al hacer clic fuera
    document.querySelectorAll('.fixed.inset-0').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) closeModal(this.id);
        });
    });

    // Activar tab desde URL
    const tabParam = new URLSearchParams(window.location.search).get('tab');
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>