<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
iniciarSesionSegura(); requerirLogin(); requerirPermiso('crear_incidente');
$pdo = getDB();

$errores   = $_SESSION['errores'] ?? [];   unset($_SESSION['errores']);
$fd        = $_SESSION['form_data'] ?? []; unset($_SESSION['form_data']);
$estados      = $pdo->query("SELECT id,nombre FROM estados ORDER BY nombre")->fetchAll();
$responsables = $pdo->query("SELECT id,nombre FROM usuarios WHERE activo=1 ORDER BY nombre")->fetchAll();

$tituloPagina = "Nuevo incidente";
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div><h2>Registrar nuevo incidente</h2><p><a href="/sst/views/incidentes/index.php">← Volver al listado</a></p></div>
</div>
<?php if ($errores): ?>
<div class="alert alert-error"><?php foreach($errores as $e) echo "<div>• ".htmlspecialchars($e)."</div>"; ?></div>
<?php endif; ?>
<div class="card">
<form method="POST" action="/sst/controllers/incidente_controller.php?accion=crear">
    <div class="form-row">
        <div class="form-group"><label>Fecha del incidente *</label>
            <input type="date" name="fecha" required max="<?= date('Y-m-d') ?>"
                   value="<?= htmlspecialchars($fd['fecha'] ?? date('Y-m-d')) ?>">
        </div>
        <div class="form-group"><label>Estado *</label>
            <select name="estado_id" required>
                <option value="">— Selecciona —</option>
                <?php foreach ($estados as $e): ?>
                <option value="<?= $e['id'] ?>" <?= ($fd['estado_id']??'')==$e['id']?'selected':'' ?>><?= htmlspecialchars($e['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-group"><label>Responsable *</label>
        <select name="responsable_id" required>
            <option value="">— Selecciona —</option>
            <?php foreach ($responsables as $u): ?>
            <option value="<?= $u['id'] ?>" <?= ($fd['responsable_id']??'')==$u['id']?'selected':'' ?>><?= htmlspecialchars($u['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group"><label>Descripción del incidente *</label>
        <textarea name="descripcion" required minlength="10"
                  placeholder="Describe qué ocurrió, cómo, dónde y condiciones presentes..."
                  style="min-height:130px"><?= htmlspecialchars($fd['descripcion'] ?? '') ?></textarea>
    </div>
    <div class="form-group"><label>Testigos (uno por línea, opcional)</label>
        <textarea name="testigos" placeholder="Juan Pérez&#10;María López"
                  style="min-height:70px"><?= htmlspecialchars($fd['testigos'] ?? '') ?></textarea>
    </div>
    <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px">
        <a href="/sst/views/incidentes/index.php" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">Guardar incidente</button>
    </div>
</form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
