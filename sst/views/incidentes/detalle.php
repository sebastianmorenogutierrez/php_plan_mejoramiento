<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
iniciarSesionSegura(); requerirLogin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /sst/views/incidentes/index.php'); exit; }

$stmt = $pdo->prepare("
    SELECT i.*, e.nombre AS estado, u.nombre AS responsable, r.nombre AS reportado_por
    FROM incidentes i
    JOIN estados  e ON e.id=i.estado_id
    JOIN usuarios u ON u.id=i.responsable_id
    JOIN usuarios r ON r.id=i.reportado_por
    WHERE i.id=?
");
$stmt->execute([$id]); $inc = $stmt->fetch();
if (!$inc) { $_SESSION['errores'] = ["Incidente no encontrado."]; header('Location: /sst/views/incidentes/index.php'); exit; }

$acciones = $pdo->prepare("SELECT a.*, u.nombre AS autor FROM acciones a JOIN usuarios u ON u.id=a.realizada_por WHERE a.incidente_id=? ORDER BY a.fecha ASC");
$acciones->execute([$id]); $acciones = $acciones->fetchAll();

$testigos = $pdo->prepare("SELECT nombre FROM testigos WHERE incidente_id=?");
$testigos->execute([$id]); $testigos = $testigos->fetchAll(PDO::FETCH_COLUMN);

$evidencias = $pdo->prepare("SELECT * FROM evidencias WHERE incidente_id=?");
$evidencias->execute([$id]); $evidencias = $evidencias->fetchAll();

$exito   = $_SESSION['exito'] ?? null;   unset($_SESSION['exito']);
$errores = $_SESSION['errores'] ?? [];   unset($_SESSION['errores']);

$tituloPagina = "Incidente #$id";
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h2>Incidente <span style="color:var(--muted)">#<?= $id ?></span></h2>
        <p><a href="/sst/views/incidentes/index.php">← Volver al listado</a></p>
    </div>
    <?php if (tienePermiso('editar_incidente')): ?>
    <a href="/sst/views/incidentes/editar.php?id=<?= $id ?>" class="btn btn-primary">Editar</a>
    <?php endif; ?>
</div>

<?php if ($exito): ?><div class="alert alert-success"><?= htmlspecialchars($exito) ?></div><?php endif; ?>
<?php if ($errores): ?><div class="alert alert-error"><?php foreach($errores as $e) echo "<div>• ".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>

<div class="card">
    <div class="form-row" style="margin-bottom:16px">
        <div><strong>Fecha:</strong><br><?= htmlspecialchars($inc['fecha']) ?></div>
        <div><strong>Estado:</strong><br>
            <span class="badge badge-<?= strtolower(str_replace(' ','-',$inc['estado'])) ?>"><?= htmlspecialchars($inc['estado']) ?></span>
        </div>
        <div><strong>Responsable:</strong><br><?= htmlspecialchars($inc['responsable']) ?></div>
        <div><strong>Reportado por:</strong><br><?= htmlspecialchars($inc['reportado_por']) ?></div>
    </div>
    <div><strong>Descripción:</strong>
        <p style="margin-top:6px;white-space:pre-wrap;background:#f9fafb;padding:14px;border-radius:var(--radius);font-size:14px"><?= htmlspecialchars($inc['descripcion']) ?></p>
    </div>

    <?php if ($testigos): ?>
    <div style="margin-top:16px"><strong>Testigos:</strong>
        <ul style="margin-top:6px;padding-left:20px">
            <?php foreach($testigos as $t): ?><li><?= htmlspecialchars($t) ?></li><?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>

<!-- Acciones correctivas -->
<h3 style="margin:24px 0 10px;font-size:17px">Acciones correctivas (<?= count($acciones) ?>)</h3>
<?php if ($acciones): ?>
<div class="table-wrap">
<table>
    <thead><tr><th>Fecha</th><th>Descripción</th><th>Realizada por</th></tr></thead>
    <tbody>
    <?php foreach ($acciones as $a): ?>
    <tr>
        <td style="white-space:nowrap"><?= htmlspecialchars(substr($a['fecha'],0,16)) ?></td>
        <td><?= htmlspecialchars($a['descripcion']) ?></td>
        <td><?= htmlspecialchars($a['autor']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?>
<div class="alert alert-info">No hay acciones correctivas registradas aún.</div>
<?php endif; ?>

<?php if (tienePermiso('crear_incidente')): ?>
<div class="card" style="margin-top:16px">
    <strong>Registrar nueva acción</strong>
    <form method="POST" action="/sst/controllers/incidente_controller.php?accion=agregar_accion" style="margin-top:12px">
        <input type="hidden" name="incidente_id" value="<?= $id ?>">
        <div class="form-group">
            <textarea name="descripcion" required minlength="5" placeholder="Describe la acción correctiva tomada..." style="min-height:80px"></textarea>
        </div>
        <button type="submit" class="btn btn-success">Agregar acción</button>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
