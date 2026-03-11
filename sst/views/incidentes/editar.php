<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
iniciarSesionSegura(); requerirLogin(); requerirPermiso('editar_incidente');
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /sst/views/incidentes/index.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM incidentes WHERE id=?");
$stmt->execute([$id]); $inc = $stmt->fetch();
if (!$inc) { $_SESSION['errores'] = ["Incidente no encontrado."]; header('Location: /sst/views/incidentes/index.php'); exit; }

$errores      = $_SESSION['errores'] ?? []; unset($_SESSION['errores']);
$estados      = $pdo->query("SELECT id,nombre FROM estados ORDER BY nombre")->fetchAll();
$responsables = $pdo->query("SELECT id,nombre FROM usuarios WHERE activo=1 ORDER BY nombre")->fetchAll();

$tituloPagina = "Editar incidente #$id";
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div><h2>Editar incidente <span style="color:var(--muted)">#<?= $id ?></span></h2>
    <p><a href="/sst/views/incidentes/index.php">← Volver al listado</a></p></div>
</div>
<?php if ($errores): ?>
<div class="alert alert-error"><?php foreach($errores as $e) echo "<div>• ".htmlspecialchars($e)."</div>"; ?></div>
<?php endif; ?>
<div class="card">
<form method="POST" action="/sst/controllers/incidente_controller.php?accion=editar">
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-row">
        <div class="form-group"><label>Fecha *</label>
            <input type="date" name="fecha" required max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($inc['fecha']) ?>">
        </div>
        <div class="form-group"><label>Estado *</label>
            <select name="estado_id" required>
                <?php foreach ($estados as $e): ?>
                <option value="<?= $e['id'] ?>" <?= $inc['estado_id']==$e['id']?'selected':'' ?>><?= htmlspecialchars($e['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-group"><label>Responsable *</label>
        <select name="responsable_id" required>
            <?php foreach ($responsables as $u): ?>
            <option value="<?= $u['id'] ?>" <?= $inc['responsable_id']==$u['id']?'selected':'' ?>><?= htmlspecialchars($u['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group"><label>Descripción *</label>
        <textarea name="descripcion" required minlength="10" style="min-height:130px"><?= htmlspecialchars($inc['descripcion']) ?></textarea>
    </div>
    <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px">
        <a href="/sst/views/incidentes/detalle.php?id=<?= $id ?>" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
    </div>
</form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
