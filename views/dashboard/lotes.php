<?php
// ============================================================
//  CuantiTrabajo — Vista: Gestión de Lotes
//  Archivo: views/dashboard/lotes.php
//  Acceso: solo administrador
// ============================================================

session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../usuarios/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Lote.php';

$database  = new Database();
$db        = $database->conectar();
$loteModel = new Lote($db);
$lotes     = $loteModel->obtenerTodos();

// Totales para las tarjetas de resumen
$totalLotes    = count($lotes);
$totalHectareas = array_sum(array_column($lotes, 'tamanoHectareas'));

$titulo = "Gestión de Lotes";

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<div class="space-y-8">

    <!-- ── Tarjetas de resumen ──────────────────────────────── -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="premium-card stat-card">
            <div>
                <div class="title">Total de Lotes</div>
                <div class="value"><?= $totalLotes ?></div>
                <div class="subtitle text-slate-500">Lotes registrados en el sistema</div>
            </div>
            <div class="icon-box"><i class="fas fa-map"></i></div>
        </div>
        <div class="premium-card stat-card">
            <div>
                <div class="title">Hectáreas Totales</div>
                <div class="value"><?= number_format($totalHectareas, 2) ?></div>
                <div class="subtitle text-slate-500">Superficie total registrada</div>
            </div>
            <div class="icon-box" style="background:#f0fdf4; color:#15803d;">
                <i class="fas fa-ruler-combined"></i>
            </div>
        </div>
    </div>

    <!-- ── Tabla de Lotes ───────────────────────────────────── -->
    <div class="premium-card p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-[var(--text-dark)] font-['Outfit']">
                Gestión de <span class="text-[var(--primary)]">Lotes</span>
            </h2>
            <button onclick="openModal('modalCrear')"
                class="btn-premium px-5 py-2 text-sm flex items-center gap-2">
                <i class="fas fa-plus"></i> Registrar Lote
            </button>
        </div>

        <!-- SweetAlert de sesión -->
        <?php if (isset($_SESSION['alert'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon:  '<?= htmlspecialchars($_SESSION['alert']['icon']) ?>',
                    title: '<?= htmlspecialchars($_SESSION['alert']['title']) ?>',
                    text:  '<?= htmlspecialchars($_SESSION['alert']['text']) ?>',
                    confirmButtonText: 'Aceptar',
                    confirmButtonColor: 'var(--primary)'
                });
            });
        </script>
        <?php unset($_SESSION['alert']); endif; ?>

        <!-- Buscador rápido -->
        <div class="mb-4">
            <input type="text" id="buscador" placeholder="Buscar por nombre, referencia o ubicación..."
                oninput="filtrarTabla()"
                class="w-full md:w-96 px-4 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-[var(--primary)] outline-none">
        </div>

        <div class="overflow-x-auto">
            <table id="tablaLotes" class="w-full text-left premium-table text-sm rounded-xl overflow-hidden border border-[var(--border)]">
                <thead>
                    <tr>
                        <th class="p-4">Nombre</th>
                        <th class="p-4">Referencia</th>
                        <th class="p-4">Ubicación</th>
                        <th class="p-4 text-right">Hectáreas</th>
                        <th class="p-4 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lotes as $l): ?>
                    <tr class="hover:bg-slate-50 transition">
                        <td class="p-4 font-medium"><?= htmlspecialchars($l['nombre']) ?></td>
                        <td class="p-4">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[var(--primary-ultra)] text-[var(--primary)]">
                                <i class="fas fa-tag"></i>
                                <?= htmlspecialchars($l['referencia']) ?>
                            </span>
                        </td>
                        <td class="p-4 text-slate-500">
                            <?php if (!empty($l['ubicacion'])): ?>
                                <i class="fas fa-location-dot text-slate-400 mr-1"></i>
                                <?= htmlspecialchars($l['ubicacion']) ?>
                            <?php else: ?>
                                <span class="text-slate-300">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 text-right font-semibold text-[var(--primary)]">
                            <?= number_format($l['tamanoHectareas'], 2) ?> ha
                        </td>
                        <td class="p-4 text-center space-x-2">
                            <button type="button"
                                onclick='openEditModal(<?= htmlspecialchars(json_encode($l)) ?>)'
                                class="px-3 py-1 rounded border text-[var(--primary)] border-[var(--primary)] hover:bg-[var(--primary-ultra)] transition"
                                title="Editar">
                                <i class="fas fa-pen"></i>
                            </button>
                            <a href="../../controllers/LoteController.php?accion=eliminar&id=<?= $l['idLote'] ?>"
                               class="px-3 py-1 rounded border text-red-600 border-red-300 hover:bg-red-50 transition"
                               title="Eliminar"
                               onclick="return confirmarEliminar(event, this, '<?= htmlspecialchars(addslashes($l['nombre'])) ?>')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($lotes)): ?>
                    <tr>
                        <td colspan="5" class="p-8 text-center text-slate-400">
                            <i class="fas fa-map text-3xl mb-2 block opacity-30"></i>
                            No hay lotes registrados aún.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>


<!-- ── MODAL: Registrar Lote ────────────────────────────────── -->
<div id="modalCrear" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="premium-card w-full max-w-lg overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-[var(--border)] bg-[var(--primary)] text-white">
            <h3 class="text-xl font-bold font-['Outfit']">
                <i class="fas fa-map mr-2"></i>Registrar Lote
            </h3>
            <button onclick="closeModal('modalCrear')" class="text-white hover:text-[var(--accent)]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form action="../../controllers/LoteController.php?accion=crear" method="POST" class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Nombre del lote *
                    </label>
                    <input type="text" name="nombre" required placeholder="Ej: Lote Norte A"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Referencia *
                        <span class="font-normal text-slate-400 text-xs">(código único)</span>
                    </label>
                    <input type="text" name="referencia" required placeholder="Ej: LT-001"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Tamaño (hectáreas) *
                    </label>
                    <input type="number" name="tamanioHectareas" required
                        min="0.01" step="0.01" placeholder="Ej: 12.50"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Ubicación
                    </label>
                    <input type="text" name="ubicacion" placeholder="Ej: Vereda El Rosal, km 3"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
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


<!-- ── MODAL: Editar Lote ────────────────────────────────────── -->
<div id="modalEditar" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="premium-card w-full max-w-lg overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-[var(--border)] bg-[var(--primary)] text-white">
            <h3 class="text-xl font-bold font-['Outfit']">
                <i class="fas fa-pen mr-2"></i>Editar Lote
            </h3>
            <button onclick="closeModal('modalEditar')" class="text-white hover:text-[var(--accent)]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form action="../../controllers/LoteController.php?accion=editar" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="idLote" id="edit_idLote">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre del lote *</label>
                    <input type="text" name="nombre" id="edit_nombre" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Referencia *
                        <span class="font-normal text-slate-400 text-xs">(código único)</span>
                    </label>
                    <input type="text" name="referencia" id="edit_referencia" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tamaño (hectáreas) *</label>
                    <input type="number" name="tamanioHectareas" id="edit_tamanioHectareas" required
                        min="0.01" step="0.01"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Ubicación</label>
                    <input type="text" name="ubicacion" id="edit_ubicacion"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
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

    function openEditModal(l) {
        document.getElementById('edit_idLote').value            = l.idLote;
        document.getElementById('edit_nombre').value            = l.nombre;
        document.getElementById('edit_referencia').value        = l.referencia;
        document.getElementById('edit_tamanioHectareas').value  = l.tamanoHectareas;
        document.getElementById('edit_ubicacion').value         = l.ubicacion ?? '';
        openModal('modalEditar');
    }

    function confirmarEliminar(e, link, nombre) {
        e.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: '¿Eliminar lote?',
            html: `¿Seguro que deseas eliminar <strong>${nombre}</strong>?<br>
                   <span class="text-sm text-slate-500">Esta acción no se puede deshacer si el lote no tiene actividades.</span>`,
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: 'var(--primary)'
        }).then(result => {
            if (result.isConfirmed) window.location.href = link.href;
        });
        return false;
    }

    // Buscador en tiempo real
    function filtrarTabla() {
        const filtro = document.getElementById('buscador').value.toLowerCase();
        document.querySelectorAll('#tablaLotes tbody tr').forEach(fila => {
            fila.style.display = fila.textContent.toLowerCase().includes(filtro) ? '' : 'none';
        });
    }

    // Cerrar modales al hacer clic fuera
    document.querySelectorAll('.fixed.inset-0').forEach(modal => {
        modal.addEventListener('click', function (e) {
            if (e.target === this) closeModal(this.id);
        });
    });
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
