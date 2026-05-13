<?php
// ============================================================
//  CuantiTrabajo — Vista: Gestión de Trabajadores
//  Archivo: views/dashboard/trabajadores.php
//  Acceso: solo administrador
// ============================================================

session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../usuarios/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Trabajador.php';

$database        = new Database();
$db              = $database->conectar();
$trabajadorModel = new Trabajador($db);

$trabajadores = $trabajadorModel->obtenerTodosConCargo();
$cargos       = $trabajadorModel->obtenerCargos();

// Si la tabla Cargo está vacía, insertar los 4 cargos base automáticamente
if (empty($cargos)) {
    $cargosBase = [
        [1, 'Tractorista', 'Operador de maquinaria agrícola y tractores'],
        [2, 'Abonador',    'Aplicación de abonos y fertilizantes en campo'],
        [3, 'Fumigador',   'Aplicación de pesticidas y control fitosanitario'],
        [4, 'Regador',     'Gestión y operación de sistemas de riego'],
    ];
    $stmtInsert = $db->prepare(
        "INSERT IGNORE INTO Cargo (idCargo, nombre, descripcion) VALUES (?, ?, ?)"
    );
    foreach ($cargosBase as $c) {
        $stmtInsert->execute($c);
    }
    // Volver a cargar tras el insert
    $cargos = $trabajadorModel->obtenerCargos();
}

$titulo = "Gestión de Trabajadores";

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<div class="space-y-8">

    <!-- ── Tabla de Trabajadores ────────────────────────────── -->
    <div class="premium-card p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-[var(--text-dark)] font-['Outfit']">
                Gestión de <span class="text-[var(--primary)]">Trabajadores</span>
            </h2>
            <button onclick="openModal('modalCrear')"
                class="btn-premium px-5 py-2 text-sm flex items-center gap-2">
                <i class="fas fa-plus"></i> Agregar Trabajador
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
            <input type="text" id="buscador" placeholder="Buscar por nombre, documento o cargo..."
                oninput="filtrarTabla()"
                class="w-full md:w-80 px-4 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-[var(--primary)] outline-none">
        </div>

        <div class="overflow-x-auto">
            <table id="tablaTrabajadores" class="w-full text-left premium-table text-sm rounded-xl overflow-hidden border border-[var(--border)]">
                <thead>
                    <tr>
                        <th class="p-4">Nombre</th>
                        <th class="p-4">Documento</th>
                        <th class="p-4">Teléfono</th>
                        <th class="p-4">Correo</th>
                        <th class="p-4">Cargo</th>
                        <th class="p-4">Estado</th>
                        <th class="p-4 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($trabajadores as $t): ?>
                    <tr class="<?= $t['estado'] === 'inactivo' ? 'bg-red-50 opacity-70' : 'hover:bg-slate-50' ?> transition">
                        <td class="p-4 font-medium"><?= htmlspecialchars($t['nombre']) ?></td>
                        <td class="p-4 text-slate-500"><?= htmlspecialchars($t['documento']) ?></td>
                        <td class="p-4 text-slate-500"><?= htmlspecialchars($t['telefono'] ?? '—') ?></td>
                        <td class="p-4 text-slate-500"><?= htmlspecialchars($t['correo'] ?? '—') ?></td>
                        <td class="p-4">
                            <?php
                                $iconoCargo = [
                                    'Tractorista' => 'fa-tractor',
                                    'Abonador'    => 'fa-seedling',
                                    'Fumigador'   => 'fa-spray-can',
                                    'Regador'     => 'fa-droplet',
                                ][$t['nombreCargo'] ?? ''] ?? 'fa-hard-hat';
                            ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[var(--primary-ultra)] text-[var(--primary)]">
                                <i class="fas <?= $iconoCargo ?>"></i>
                                <?= htmlspecialchars($t['nombreCargo'] ?? 'Sin cargo') ?>
                            </span>
                        </td>
                        <td class="p-4">
                            <?php if ($t['estado'] === 'activo'): ?>
                                <span class="badge-active px-2.5 py-0.5 rounded-full text-xs font-semibold">Activo</span>
                            <?php else: ?>
                                <span class="badge-inactive px-2.5 py-0.5 rounded-full text-xs font-semibold">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 text-center space-x-2">
                            <button type="button"
                                onclick='openEditModal(<?= htmlspecialchars(json_encode($t)) ?>)'
                                class="px-3 py-1 rounded border text-[var(--primary)] border-[var(--primary)] hover:bg-[var(--primary-ultra)] transition"
                                title="Editar">
                                <i class="fas fa-pen"></i>
                            </button>
                            <?php if ($t['estado'] === 'activo'): ?>
                                <a href="../../controllers/TrabajadorController.php?accion=toggleEstado&id=<?= $t['idTrabajador'] ?>&estado=activo"
                                   class="px-3 py-1 rounded border text-red-600 border-red-300 hover:bg-red-50 transition"
                                   title="Desactivar"
                                   onclick="return confirmarToggle(event, this, '<?= htmlspecialchars(addslashes($t['nombre'])) ?>', false)">
                                    <i class="fas fa-ban"></i>
                                </a>
                            <?php else: ?>
                                <a href="../../controllers/TrabajadorController.php?accion=toggleEstado&id=<?= $t['idTrabajador'] ?>&estado=inactivo"
                                   class="px-3 py-1 rounded border text-green-600 border-green-300 hover:bg-green-50 transition"
                                   title="Activar"
                                   onclick="return confirmarToggle(event, this, '<?= htmlspecialchars(addslashes($t['nombre'])) ?>', true)">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($trabajadores)): ?>
                    <tr>
                        <td colspan="7" class="p-8 text-center text-slate-400">
                            <i class="fas fa-users text-3xl mb-2 block opacity-30"></i>
                            No hay trabajadores registrados aún.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Resumen por cargo ─────────────────────────────────── -->
    <?php
        $resumen = [];
        foreach ($trabajadores as $t) {
            $cargo = $t['nombreCargo'] ?? 'Sin cargo';
            if (!isset($resumen[$cargo])) $resumen[$cargo] = ['total' => 0, 'activos' => 0];
            $resumen[$cargo]['total']++;
            if ($t['estado'] === 'activo') $resumen[$cargo]['activos']++;
        }
    ?>
    <?php if (!empty($resumen)): ?>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <?php
            $colores = [
                'Tractorista' => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'icon' => 'fa-tractor'],
                'Abonador'    => ['bg' => '#f0fdf4', 'color' => '#15803d', 'icon' => 'fa-seedling'],
                'Fumigador'   => ['bg' => '#fefce8', 'color' => '#a16207', 'icon' => 'fa-spray-can'],
                'Regador'     => ['bg' => '#f0f9ff', 'color' => '#0369a1', 'icon' => 'fa-droplet'],
            ];
        ?>
        <?php foreach ($resumen as $cargo => $datos): ?>
        <?php $c = $colores[$cargo] ?? ['bg' => '#f8fafc', 'color' => '#475569', 'icon' => 'fa-hard-hat']; ?>
        <div class="premium-card p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-xl flex-shrink-0"
                 style="background:<?= $c['bg'] ?>; color:<?= $c['color'] ?>">
                <i class="fas <?= $c['icon'] ?>"></i>
            </div>
            <div>
                <div class="text-xs text-[var(--text-muted)] font-medium uppercase tracking-wide"><?= htmlspecialchars($cargo) ?></div>
                <div class="text-2xl font-bold text-[var(--text-dark)]"><?= $datos['activos'] ?></div>
                <div class="text-xs text-slate-400"><?= $datos['total'] ?> registrados</div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>


<!-- ── MODAL: Crear Trabajador ──────────────────────────────── -->
<div id="modalCrear" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="premium-card w-full max-w-lg overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-[var(--border)] bg-[var(--primary)] text-white">
            <h3 class="text-xl font-bold font-['Outfit']">
                <i class="fas fa-user-plus mr-2"></i>Agregar Trabajador
            </h3>
            <button onclick="closeModal('modalCrear')" class="text-white hover:text-[var(--accent)]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form action="../../controllers/TrabajadorController.php?accion=crear" method="POST" class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre completo *</label>
                    <input type="text" name="nombre" required placeholder="Ej: Carlos Pérez"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Documento de identidad *</label>
                    <input type="text" name="documento" required placeholder="Ej: 1234567890"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Teléfono</label>
                    <input type="text" name="telefono" placeholder="Ej: 3001234567"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Correo electrónico</label>
                    <input type="email" name="correo" placeholder="correo@ejemplo.com"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Cargo *</label>
                    <select name="idCargo" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                        <option value="">Selecciona un cargo...</option>
                        <?php foreach ($cargos as $cargo): ?>
                            <option value="<?= $cargo['idCargo'] ?>">
                                <?= htmlspecialchars($cargo['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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


<!-- ── MODAL: Editar Trabajador ─────────────────────────────── -->
<div id="modalEditar" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="premium-card w-full max-w-lg overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-[var(--border)] bg-[var(--primary)] text-white">
            <h3 class="text-xl font-bold font-['Outfit']">
                <i class="fas fa-pen mr-2"></i>Editar Trabajador
            </h3>
            <button onclick="closeModal('modalEditar')" class="text-white hover:text-[var(--accent)]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form action="../../controllers/TrabajadorController.php?accion=editar" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="idTrabajador" id="edit_idTrabajador">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre completo *</label>
                    <input type="text" name="nombre" id="edit_nombre" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Documento de identidad *</label>
                    <input type="text" name="documento" id="edit_documento" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Teléfono</label>
                    <input type="text" name="telefono" id="edit_telefono"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Correo electrónico</label>
                    <input type="email" name="correo" id="edit_correo"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Cargo *</label>
                    <select name="idCargo" id="edit_idCargo" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                        <option value="">Selecciona un cargo...</option>
                        <?php foreach ($cargos as $cargo): ?>
                            <option value="<?= $cargo['idCargo'] ?>">
                                <?= htmlspecialchars($cargo['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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

    function confirmarToggle(e, link, nombre, activar) {
        e.preventDefault();
        Swal.fire({
            icon: activar ? 'question' : 'warning',
            title: activar ? 'Activar trabajador' : 'Desactivar trabajador',
            html: activar
                ? `<strong>${nombre}</strong> volvera a estar disponible para registrar actividades.`
                : `<strong>${nombre}</strong> quedara inactivo y no podra asignarse a nuevas actividades.`,
            showCancelButton: true,
            confirmButtonText: activar ? 'Si, activar' : 'Si, desactivar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: activar ? 'var(--primary)' : '#dc2626',
            cancelButtonColor: '#64748b'
        }).then(result => {
            if (result.isConfirmed) window.location.href = link.href;
        });
        return false;
    }

    function openEditModal(t) {
        document.getElementById('edit_idTrabajador').value = t.idTrabajador;
        document.getElementById('edit_nombre').value       = t.nombre;
        document.getElementById('edit_documento').value    = t.documento;
        document.getElementById('edit_telefono').value     = t.telefono  ?? '';
        document.getElementById('edit_correo').value       = t.correo    ?? '';
        document.getElementById('edit_idCargo').value      = t.idCargo   ?? '';
        openModal('modalEditar');
    }

    // Buscador en tiempo real
    function filtrarTabla() {
        const filtro = document.getElementById('buscador').value.toLowerCase();
        const filas  = document.querySelectorAll('#tablaTrabajadores tbody tr');

        filas.forEach(fila => {
            const texto = fila.textContent.toLowerCase();
            fila.style.display = texto.includes(filtro) ? '' : 'none';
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
