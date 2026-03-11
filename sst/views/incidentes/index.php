<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
iniciarSesionSegura(); requerirLogin();
$pdo = getDB();

$exito   = $_SESSION['exito'] ?? null;   unset($_SESSION['exito']);
$errores = $_SESSION['errores'] ?? [];   unset($_SESSION['errores']);

$f_estado = (int)($_GET['estado_id'] ?? 0);
$f_fecha  = trim($_GET['fecha'] ?? '');
$f_buscar = trim($_GET['buscar'] ?? '');

$where = "WHERE 1=1"; $params = [];
if ($f_estado > 0)  { $where .= " AND i.estado_id=?";    $params[] = $f_estado; }
if ($f_fecha)       { $where .= " AND i.fecha=?";         $params[] = $f_fecha; }
if ($f_buscar)      { $where .= " AND i.descripcion LIKE ?"; $params[] = "%$f_buscar%"; }

$stmt = $pdo->prepare("
    SELECT i.id, i.fecha, i.descripcion, e.nombre AS estado,
           u.nombre AS responsable, r.nombre AS reportado_por
    FROM incidentes i
    JOIN estados  e ON e.id=i.estado_id
    JOIN usuarios u ON u.id=i.responsable_id
    JOIN usuarios r ON r.id=i.reportado_por
    $where ORDER BY i.fecha DESC, i.id DESC
");
$stmt->execute($params);
$incidentes = $stmt->fetchAll();
$estados    = $pdo->query("SELECT id,nombre FROM estados ORDER BY nombre")->fetchAll();

$tituloPagina = "Incidentes";
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div><h2>Incidentes</h2><p><?= count($incidentes) ?> registro(s)</p></div>
    <?php if (tienePermiso('crear_incidente')): ?>
    <a href="/sst/views/incidentes/crear.php" class="btn btn-primary">+ Nuevo incidente</a>
    <?php endif; ?>
</div>

<?php if ($exito): ?><div class="alert alert-success"><?= htmlspecialchars($exito) ?></div><?php endif; ?>
<?php if ($errores): ?>
<div class="alert alert-error"><?php foreach($errores as $e) echo "<div>• ".htmlspecialchars($e)."</div>"; ?></div>
<?php endif; ?>

<div class="filter-bar">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;width:100%">
        <div class="form-group"><label>Estado</label>
            <select name="estado_id">
                <option value="0">Todos</option>
                <?php foreach ($estados as $est): ?>
                <option value="<?= $est['id'] ?>" <?= $f_estado==$est['id']?'selected':'' ?>><?= htmlspecialchars($est['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Fecha</label>
            <input type="date" name="fecha" value="<?= htmlspecialchars($f_fecha) ?>">
        </div>
        <div class="form-group"><label>Buscar en descripción</label>
            <input type="text" name="buscar" value="<?= htmlspecialchars($f_buscar) ?>" placeholder="Palabras clave...">
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="/sst/views/incidentes/index.php" class="btn btn-secondary">Limpiar</a>
        </div>
    </form>
</div>

<div class="table-wrap">
<?php if (empty($incidentes)): ?>
    <div class="empty-state">📭 No hay incidentes con esos filtros.</div>
<?php else: ?>
<table>
    <thead><tr>
        <th>#</th><th>Fecha</th><th>Descripción</th><th>Estado</th>
        <th>Responsable</th><th>Reportado por</th><th>Acciones</th>
    </tr></thead>
    <tbody>
    <?php foreach ($incidentes as $i): ?>
    <tr>
        <td><?= $i['id'] ?></td>
        <td><?= htmlspecialchars($i['fecha']) ?></td>
        <td style="max-width:240px"><?= htmlspecialchars(mb_strimwidth($i['descripcion'],0,80,'…')) ?></td>
        <td><span class="badge badge-<?= strtolower(str_replace(' ','-',$i['estado'])) ?>"><?= htmlspecialchars($i['estado']) ?></span></td>
        <td><?= htmlspecialchars($i['responsable']) ?></td>
        <td><?= htmlspecialchars($i['reportado_por']) ?></td>
        <td><div class="td-actions">
            <a href="/sst/views/incidentes/detalle.php?id=<?= $i['id'] ?>" class="btn btn-secondary btn-sm">Ver</a>
            <?php if (tienePermiso('editar_incidente')): ?>
            <a href="/sst/views/incidentes/editar.php?id=<?= $i['id'] ?>" class="btn btn-secondary btn-sm">Editar</a>
            <?php endif; ?>
            <?php if (tienePermiso('eliminar_incidente')): ?>
            <form method="POST" action="/sst/controllers/incidente_controller.php?accion=eliminar"
                  onsubmit="return confirm('¿Eliminar incidente #<?= $i['id'] ?>? Esta acción no se puede deshacer.')">
                <input type="hidden" name="id" value="<?= $i['id'] ?>">
                <button class="btn btn-danger btn-sm">Eliminar</button>
            </form>
            <?php endif; ?>
        </div></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
