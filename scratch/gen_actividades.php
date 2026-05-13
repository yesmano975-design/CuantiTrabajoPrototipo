<?php
// ============================================================
// Generator for views/dashboard/actividades.php
// ============================================================
$f = fopen('views/dashboard/actividades.php', 'w');
function ln($fh, $s = '') { fwrite($fh, $s . "\n"); }

// ---- PHP HEADER ----
ln($f, '<?php');
ln($f, 'session_start();');
ln($f, 'if (!isset($_SESSION[\'usuario\']) || $_SESSION[\'usuario\'][\'rol\'] !== \'administrador\') {');
ln($f, '    header("Location: ../usuarios/login.php");');
ln($f, '    exit;');
ln($f, '}');
ln($f);
ln($f, 'require_once __DIR__ . \'/../../config/database.php\';');
ln($f, 'require_once __DIR__ . \'/../../models/ActividadLaboral.php\';');
ln($f, 'require_once __DIR__ . \'/../../models/Trabajador.php\';');
ln($f, 'require_once __DIR__ . \'/../../models/Lote.php\';');
ln($f);
ln($f, '$database        = new Database();');
ln($f, '$db              = $database->conectar();');
ln($f, '$model           = new ActividadLaboral($db);');
ln($f, '$trabajadorModel = new Trabajador($db);');
ln($f, '$loteModel       = new Lote($db);');
ln($f);
ln($f, '$actividades  = $model->obtenerActividadesCompletas();');
ln($f, '$tipos        = $model->obtenerTipos();');
ln($f, '$tarifas      = $model->obtenerValoresConTipo();');
ln($f, '$tarifasVivas = $model->obtenerValoresActivos();');
ln($f, '$trabajadores = $trabajadorModel->obtenerTodos();');
ln($f, '$lotes        = $loteModel->obtenerTodos();');
ln($f);
ln($f, '$tabActiva = $_GET[\'tab\'] ?? \'actividades\';');
ln($f, 'if (!in_array($tabActiva, [\'actividades\', \'tipos\', \'tarifas\'])) $tabActiva = \'actividades\';');
ln($f);
ln($f, '$titulo = "Actividades Laborales";');
ln($f, 'require_once __DIR__ . \'/../Layouts/header.php\';');
ln($f, 'require_once __DIR__ . \'/../Layouts/sidebar.php\';');
ln($f, '?>');
echo "Header done\n";
fclose($f);
?>