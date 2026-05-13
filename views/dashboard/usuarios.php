<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../usuarios/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Usuario.php';

$database     = new Database();
$db           = $database->conectar();
$usuarioModel = new Usuario($db);
$usuarios     = $usuarioModel->obtenerTodos();
$roles        = $usuarioModel->obtenerRoles();

// Separar por rol para las tarjetas
$admins     = array_filter($usuarios, fn($u) => $u['nombreRol'] === 'administrador');
$secretarias = array_filter($usuarios, fn($u) => $u['nombreRol'] === 'secretaria');
$activos    = array_filter($usuarios, fn($u) => $u['estado'] === 'activo');

$titulo = "Usuarios del Sistema";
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
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="premium-card stat-card">
            <div>
                <div class="title">Administradores</div>
                <div class="value"><?= count($admins) ?></div>
                <div class="subtitle text-[var(--primary-light)]">Acceso total al sistema</div>
            </div>
            <div class="icon-box"><i class="fas fa-user-shield"></i></div>
        </div>
        <div class="premium-card stat-card">
            <div>
                <div class="title">Secretarias</div>
                <div class="value"><?= count($secretarias) ?></div>
                <div class="subtitle text-[var(--primary-light)]">Acceso limitado</div>
            </div>
            <div class="icon-box" style="background:#eff6ff;color:#1d4ed8"><i class="fas fa-user-tie"></i></div>
        </div>
        <div class="premium-card stat-card">
            <div>
                <div class="title">Usuarios Activos</div>
                <div class="value"><?= count($activos) ?></div>
                <div class="subtitle text-green-600">De <?= count($usuarios) ?> registrados</div>
            </div>
            <div class="icon-box" style="background:#dcfce7;color:#166534"><i class="fas fa-users"></i></div>
        </div>
    </div>

    <!-- Tabla de usuarios -->
    <div class="premium-card p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-[var(--text-dark)] font-['Outfit']">
                Usuarios del <span class="text-[var(--primary)]">Sistema</span>
            </h2>
            <button onclick="openModal('modalCrear')" class="btn-premium px-5 py-2 text-sm flex items-center gap-2">
                <i class="fas fa-plus"></i> Agregar Usuario
            </button>
        </div>

        <!-- Buscador -->
        <div class="mb-4 flex gap-3">
            <input type="text" id="buscador" placeholder="Buscar por nombre o correo..."
                oninput="filtrarTabla()"
                class="w-full md:w-80 px-4 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-[var(--primary)] outline-none">
            <select id="filtroRol" onchange="filtrarTabla()"
                class="px-4 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                <option value="">Todos los roles</option>
                <option value="administrador">Administrador</option>
                <option value="secretaria">Secretaria</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table id="tablaUsuarios" class="w-full text-left premium-table text-sm rounded-xl overflow-hidden border border-[var(--border)]">
                <thead>
                    <tr>
                        <th class="p-4">Nombre</th>
                        <th class="p-4">Correo</th>
                        <th class="p-4">Teléfono</th>
                        <th class="p-4 text-center">Rol</th>
                        <th class="p-4 text-center">Estado</th>
                        <th class="p-4 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($usuarios as $u): ?>
                <tr class="<?= $u['estado'] === 'inactivo' ? 'bg-red-50 opacity-70' : 'hover:bg-slate-50' ?> transition fila-usuario"
                    data-rol="<?= htmlspecialchars($u['nombreRol'] ?? '') ?>">
                    <td class="p-4">
                        <div class="font-semibold text-slate-800"><?= htmlspecialchars($u['nombre']) ?><?= $u['apellido'] ? ' ' . htmlspecialchars($u['apellido']) : '' ?></div>
                    </td>
                    <td class="p-4 text-slate-500"><?= htmlspecialchars($u['email']) ?></td>
                    <td class="p-4 text-slate-500"><?= htmlspecialchars($u['telefono'] ?? '—') ?></td>
                    <td class="p-4 text-center">
                        <?php
                            $rolNombre = $u['nombreRol'] ?? '—';
                            $rolClass  = $rolNombre === 'administrador'
                                ? 'bg-[var(--primary-ultra)] text-[var(--primary)]'
                                : 'bg-blue-50 text-blue-700';
                            $rolIcon   = $rolNombre === 'administrador' ? 'fa-user-shield' : 'fa-user-tie';
                        ?>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $rolClass ?>">
                            <i class="fas <?= $rolIcon ?>"></i>
                            <?= ucfirst($rolNombre) ?>
                        </span>
                    </td>
                    <td class="p-4 text-center">
                        <?php if ($u['estado'] === 'activo'): ?>
                            <span class="badge-active px-2.5 py-0.5 rounded-full text-xs font-semibold">Activo</span>
                        <?php else: ?>
                            <span class="badge-inactive px-2.5 py-0.5 rounded-full text-xs font-semibold">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="p-4 text-center space-x-2">
                        <button type="button"
                            onclick='openEditModal(<?= htmlspecialchars(json_encode($u)) ?>)'
                            class="px-3 py-1 rounded border text-[var(--primary)] border-[var(--primary)] hover:bg-[var(--primary-ultra)] transition"
                            title="Editar">
                            <i class="fas fa-pen"></i>
                        </button>
                        <?php if ($u['estado'] === 'activo'): ?>
                            <a href="../../controllers/AdminUsuarioController.php?accion=toggleEstado&id=<?= $u['idUsuario'] ?>&estado=activo"
                               class="px-3 py-1 rounded border text-red-600 border-red-300 hover:bg-red-50 transition"
                               title="Desactivar"
                               onclick="return confirm('Desactivar a <?= htmlspecialchars(addslashes($u['nombre'])) ?>?')">
                                <i class="fas fa-ban"></i>
                            </a>
                        <?php else: ?>
                            <a href="../../controllers/AdminUsuarioController.php?accion=toggleEstado&id=<?= $u['idUsuario'] ?>&estado=inactivo"
                               class="px-3 py-1 rounded border text-green-600 border-green-300 hover:bg-green-50 transition"
                               title="Activar"
                               onclick="return confirm('Activar a <?= htmlspecialchars(addslashes($u['nombre'])) ?>?')">
                                <i class="fas fa-check"></i>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($usuarios)): ?>
                <tr>
                    <td colspan="6" class="p-8 text-center text-slate-400">
                        <i class="fas fa-users text-3xl mb-2 block opacity-30"></i>
                        No hay usuarios registrados.
                    </td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>


<!-- MODAL: Crear Usuario -->
<div id="modalCrear" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="premium-card w-full max-w-lg overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-[var(--border)] bg-[var(--primary)] text-white">
            <h3 class="text-xl font-bold font-['Outfit']"><i class="fas fa-user-plus mr-2"></i>Agregar Usuario</h3>
            <button onclick="closeModal('modalCrear')" class="text-white hover:text-[var(--accent)]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form action="../../controllers/AdminUsuarioController.php?accion=crear" method="POST" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre *</label>
                    <input type="text" name="nombre" required placeholder="Juan"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Apellido</label>
                    <input type="text" name="apellido" placeholder="Pérez"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Correo electrónico *</label>
                <input type="email" name="email" required placeholder="correo@ejemplo.com"
                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Teléfono</label>
                <input type="text" name="telefono" placeholder="3001234567"
                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Contraseña *</label>
                <input type="password" name="password" required placeholder="••••••••"
                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Rol *</label>
                <select name="idRol" required
                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                    <option value="">Selecciona un rol...</option>
                    <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['idRol'] ?>"><?= ucfirst(htmlspecialchars($r['nombre'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t mt-2">
                <button type="button" onclick="closeModal('modalCrear')"
                    class="px-5 py-2 text-[var(--text-muted)] bg-[var(--border)] hover:bg-gray-200 rounded-lg transition font-semibold">Cancelar</button>
                <button type="submit" class="btn-premium px-5 py-2 rounded-lg shadow">Guardar</button>
            </div>
        </form>
    </div>
</div>


<!-- MODAL: Editar Usuario -->
<div id="modalEditar" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="premium-card w-full max-w-lg overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-[var(--border)] bg-[var(--primary)] text-white">
            <h3 class="text-xl font-bold font-['Outfit']"><i class="fas fa-pen mr-2"></i>Editar Usuario</h3>
            <button onclick="closeModal('modalEditar')" class="text-white hover:text-[var(--accent)]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form action="../../controllers/AdminUsuarioController.php?accion=editar" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="idUsuario" id="edit_idUsuario">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre *</label>
                    <input type="text" name="nombre" id="edit_nombre" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Apellido</label>
                    <input type="text" name="apellido" id="edit_apellido"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Correo <span class="font-normal text-slate-400 text-xs">(solo lectura)</span></label>
                <input type="email" id="edit_email" readonly
                    class="w-full px-4 py-2 border border-slate-200 bg-slate-50 text-slate-400 rounded-lg cursor-not-allowed">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Teléfono</label>
                <input type="text" name="telefono" id="edit_telefono"
                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nueva contraseña <span class="font-normal text-slate-400 text-xs">(opcional)</span></label>
                <input type="password" name="password" placeholder="••••••••"
                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Rol *</label>
                <select name="idRol" id="edit_idRol" required
                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                    <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['idRol'] ?>"><?= ucfirst(htmlspecialchars($r['nombre'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t mt-2">
                <button type="button" onclick="closeModal('modalEditar')"
                    class="px-5 py-2 text-[var(--text-muted)] bg-[var(--border)] hover:bg-gray-200 rounded-lg transition font-semibold">Cancelar</button>
                <button type="submit" class="btn-premium px-5 py-2 rounded-lg shadow">Actualizar</button>
            </div>
        </form>
    </div>
</div>


<script>
    function openModal(id)  { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

    function openEditModal(u) {
        document.getElementById('edit_idUsuario').value = u.idUsuario;
        document.getElementById('edit_nombre').value    = u.nombre    ?? '';
        document.getElementById('edit_apellido').value  = u.apellido  ?? '';
        document.getElementById('edit_email').value     = u.email     ?? '';
        document.getElementById('edit_telefono').value  = u.telefono  ?? '';
        document.getElementById('edit_idRol').value     = u.idRol     ?? '';
        openModal('modalEditar');
    }

    function filtrarTabla() {
        const texto = document.getElementById('buscador').value.toLowerCase();
        const rol   = document.getElementById('filtroRol').value.toLowerCase();
        document.querySelectorAll('.fila-usuario').forEach(fila => {
            const coincideTexto = fila.textContent.toLowerCase().includes(texto);
            const coincideRol   = !rol || fila.dataset.rol === rol;
            fila.style.display  = coincideTexto && coincideRol ? '' : 'none';
        });
    }

    document.querySelectorAll('.fixed.inset-0').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) closeModal(this.id);
        });
    });
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
