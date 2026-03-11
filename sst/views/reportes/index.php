<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
iniciarSesionSegura(); requerirLogin(); requerirPermiso('ver_reportes');
$pdo = getDB();

$estados      = $pdo->query("SELECT id,nombre FROM estados ORDER BY nombre")->fetchAll();
$responsables = $pdo->query("SELECT id,nombre FROM usuarios WHERE activo=1 ORDER BY nombre")->fetchAll();

// Filtros
$f_estado   = (int)($_GET['estado_id'] ?? 0);
$f_resp     = (int)($_GET['responsable_id'] ?? 0);
$f_desde    = trim($_GET['desde'] ?? '');
$f_hasta    = trim($_GET['hasta'] ?? '');

$where = "WHERE 1=1"; $params = [];
if ($f_estado > 0) { $where .= " AND i.estado_id=?";        $params[] = $f_estado; }
if ($f_resp > 0)   { $where .= " AND i.responsable_id=?";   $params[] = $f_resp; }
if ($f_desde)      { $where .= " AND i.fecha >= ?";          $params[] = $f_desde; }
if ($f_hasta)      { $where .= " AND i.fecha <= ?";          $params[] = $f_hasta; }

$resultados = [];
$buscando = $f_estado || $f_resp || $f_desde || $f_hasta;

if ($buscando) {
    $stmt = $pdo->prepare("
        SELECT i.id, i.fecha, i.descripcion,
               e.nombre AS estado, u.nombre AS responsable,
               (SELECT COUNT(*) FROM acciones a WHERE a.incidente_id=i.id) AS num_acciones,
               (SELECT COUNT(*) FROM testigos t WHERE t.incidente_id=i.id) AS num_testigos
        FROM incidentes i
        JOIN estados  e ON e.id=i.estado_id
        JOIN usuarios u ON u.id=i.responsable_id
        $where ORDER BY i.fecha DESC
    ");
    $stmt->execute($params);
    $resultados = $stmt->fetchAll();

    // Guardar en tabla reportes
    $pdo->prepare("INSERT INTO reportes (usuario_id, filtros) VALUES (?,?)")
        ->execute([$_SESSION['usuario_id'], json_encode($_GET)]);
}

// Resumen por estado (siempre visible)
$resumen = $pdo->query("SELECT e.nombre, COUNT(i.id) AS total FROM estados e LEFT JOIN incidentes i ON i.estado_id=e.id GROUP BY e.id,e.nombre")->fetchAll();

$tituloPagina = "Reportes";
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div><h2>Reportes multicriterio</h2><p>Consulta y análisis de incidentes</p></div>
</div>

<!-- Resumen rápido -->
<div class="stats-grid" style="margin-bottom:24px">
<?php foreach ($resumen as $r): ?>
<div class="stat-card">
    <div class="stat-n"><?= $r['total'] ?></div>
    <div class="stat-l"><?= htmlspecialchars($r['nombre']) ?></div>
</div>
<?php endforeach; ?>
</div>

<!-- Filtros -->
<div class="card">
    <strong>Filtrar reporte</strong>
    <form method="GET" style="margin-top:14px">
        <div class="form-row">
            <div class="form-group"><label>Estado</label>
                <select name="estado_id">
                    <option value="0">Todos</option>
                    <?php foreach ($estados as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $f_estado==$e['id']?'selected':'' ?>><?= htmlspecialchars($e['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Responsable</label>
                <select name="responsable_id">
                    <option value="0">Todos</option>
                    <?php foreach ($responsables as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $f_resp==$u['id']?'selected':'' ?>><?= htmlspecialchars($u['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Fecha desde</label>
                <input type="date" name="desde" value="<?= htmlspecialchars($f_desde) ?>">
            </div>
            <div class="form-group"><label>Fecha hasta</label>
                <input type="date" name="hasta" value="<?= htmlspecialchars($f_hasta) ?>">
            </div>
        </div>
        <div style="display:flex;gap:8px">
            <button type="submit" class="btn btn-primary">Generar reporte</button>
            <a href="/sst/views/reportes/index.php" class="btn btn-secondary">Limpiar</a>
        </div>
    </form>
</div>

<!-- Resultados -->
<?php if ($buscando): ?>
<h3 style="margin:24px 0 10px;font-size:17px">Resultados: <?= count($resultados) ?> incidente(s)</h3>
<?php if (empty($resultados)): ?>
    <div class="alert alert-info">No se encontraron incidentes con esos criterios.</div>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead><tr><th>#</th><th>Fecha</th><th>Descripción</th><th>Estado</th><th>Responsable</th><th>Acciones</th><th>Testigos</th></tr></thead>
    <tbody>
    <?php foreach ($resultados as $r): ?>
    <tr>
        <td><a href="/sst/views/incidentes/detalle.php?id=<?= $r['id'] ?>"><?= $r['id'] ?></a></td>
        <td><?= htmlspecialchars($r['fecha']) ?></td>
        <td style="max-width:220px"><?= htmlspecialchars(mb_strimwidth($r['descripcion'],0,70,'…')) ?></td>
        <td><span class="badge badge-<?= strtolower(str_replace(' ','-',$r['estado'])) ?>"><?= htmlspecialchars($r['estado']) ?></span></td>
        <td><?= htmlspecialchars($r['responsable']) ?></td>
        <td style="text-align:center"><?= $r['num_acciones'] ?></td>
        <td style="text-align:center"><?= $r['num_testigos'] ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
