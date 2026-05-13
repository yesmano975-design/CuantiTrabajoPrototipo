<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../usuarios/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/ActividadLaboral.php';

$database = new Database();
$db       = $database->conectar();
$model    = new ActividadLaboral($db);

$tipos   = $model->obtenerTipos();
$tarifas = $model->obtenerValoresConTipo();

$titulo = "Tarifas y Valores";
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
        $totalTipos   = count($tipos);
        $totalActivas = count(array_filter($tarifas, fn($t) => $t['estado'] === 'activo'));
    ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="premium-card stat-card">
            <div>
                <div class="title">Tipos de Actividad</div>
                <div class="value"><?= $totalTipos ?></div>
                <div class="subtitle">Registrados en el sistema</div>
            </div>
            <div class="icon-box"><i class="fas fa-layer-group"></i></div>
        </div>
        <div class="premium-card stat-card">
            <div>
                <div class="title">Tarifas Activas</div>
                <div class="value"><?= $totalActivas ?></div>
                <div class="subtitle">Vigentes hoy</div>
            </div>
            <div class="icon-box" style="background:#dcfce7;color:#166534"><i class="fas fa-tags"></i></div>
        </div>
    </div>

    <!-- Formulario nuevo tipo + tarifa -->
    <div class="premium-card p-6">
        <h2 class="text-2xl font-bold text-[var(--text-dark)] font-['Outfit'] mb-6">
            <i class="fas fa-plus-circle text-[var(--primary)] mr-2"></i>
            Agregar Tipo con <span class="text-[var(--primary)]">Tarifa</span>
        </h2>
        <form action="../../controllers/ActividadController.php?accion=crearTipoConTarifa" method="POST">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nombre *</label>
                    <input type="text" name="nombre" required placeholder="Ej: Rastra, Abono..."
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Valor unitario ($) *</label>
                    <input type="number" name="valorUnitario" required min="1" placeholder="Ej: 11000"
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Unidad de medida *</label>
                    <select name="unidadMedida" required
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none bg-white">
                        <option value="">Selecciona...</option>
                        <option value="Hectarea">Hectarea</option>
                        <option value="Hora">Hora</option>
                        <option value="Dia">Dia</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Descripcion</label>
                    <input type="text" name="descripcion" placeholder="Opcional..."
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[var(--primary)] outline-none">
                </div>
            </div>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="btn-premium px-6 py-2 rounded-lg shadow flex items-center gap-2">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </form>
    </div>

    <!-- Lista de tipos con sus tarifas -->
    <div class="premium-card p-6">
        <h2 class="text-2xl font-bold text-[var(--text-dark)] font-['Outfit'] mb-6">
            Tipos y <span class="text-[var(--primary)]">Tarifas</span> registradas
        </h2>

        <?php if (empty($tipos)): ?>
        <div class="text-center py-12 text-slate-400">
            <i class="fas fa-tags text-4xl mb-3 block opacity-30"></i>
            No hay tipos registrados aun. Agrega el primero arriba.
        </div>
        <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($tipos as $tp):
                // Buscar tarifa activa de este tipo
                $tarifaActiva = null;
                foreach ($tarifas as $tv) {
                    if ($tv['idTipoActividad'] == $tp['idTipoActividad'] && $tv['estado'] === 'activo') {
                        $tarifaActiva = $tv;
                        break;
                    }
                }
            ?>
            <div class="flex items-center justify-between bg-slate-50 hover:bg-[var(--primary-ultra)] rounded-xl px-5 py-4 border border-[var(--border)] hover:border-[var(--primary)] transition group">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-xl bg-white border border-[var(--border)] flex items-center justify-center text-[var(--primary)] group-hover:bg-[var(--primary)] group-hover:text-white transition">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <div class="font-bold text-slate-800 text-base"><?= htmlspecialchars($tp['nombre']) ?></div>
                        <div class="text-xs text-slate-400 flex items-center gap-2">
                            <span><i class="fas fa-ruler-horizontal mr-1"></i><?= htmlspecialchars($tp['unidadMedida']) ?></span>
                            <?php if ($tp['descripcion']): ?>
                            <span>· <?= htmlspecialchars($tp['descripcion']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <?php if ($tarifaActiva): ?>
                    <div class="text-right">
                        <div class="text-xl font-bold text-[var(--primary)]">
                            $<?= number_format($tarifaActiva['valorUnitario'], 0, ',', '.') ?>
                        </div>
                        <div class="text-xs text-slate-400">por <?= htmlspecialchars($tp['unidadMedida']) ?></div>
                    </div>
                    <span class="badge-active px-3 py-1 rounded-full text-xs font-semibold">Activa</span>
                    <?php else: ?>
                    <span class="badge-inactive px-3 py-1 rounded-full text-xs font-semibold">Sin tarifa</span>
                    <?php endif; ?>
                    <a href="../../controllers/ActividadController.php?accion=eliminarTipo&id=<?= $tp['idTipoActividad'] ?>"
                       class="px-3 py-1.5 rounded-lg border text-red-500 border-red-200 hover:bg-red-50 transition text-xs"
                       onclick="return confirmarEliminar(event, this, '<?= htmlspecialchars(addslashes($tp['nombre'])) ?>')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
    function confirmarEliminar(e, link, nombre) {
        e.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: 'Eliminar tipo?',
            html: `Seguro que deseas eliminar <strong>${nombre}</strong>?<br><span class="text-sm text-slate-500">Solo se puede eliminar si no tiene actividades asociadas.</span>`,
            showCancelButton: true,
            confirmButtonText: 'Si, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: 'var(--primary)'
        }).then(result => {
            if (result.isConfirmed) window.location.href = link.href;
        });
        return false;
    }
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>