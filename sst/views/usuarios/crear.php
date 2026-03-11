<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
iniciarSesionSegura(); requerirLogin(); requerirPermiso('gestionar_usuarios');
$pdo = getDB();

$errores = $_SESSION['errores'] ?? []; unset($_SESSION['errores']);
$fd      = $_SESSION['form_data'] ?? []; unset($_SESSION['form_data']);
$roles   = $pdo->query("SELECT id,nombre FROM roles ORDER BY nombre")->fetchAll();

$tituloPagina = "Nuevo usuario";
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div><h2>Crear nuevo usuario</h2><p><a href="/sst/views/usuarios/index.php">← Volver</a></p></div>
</div>
<?php if ($errores): ?><div class="alert alert-error"><?php foreach($errores as $e) echo "<div>• ".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>
<div class="card">
<form method="POST" action="/sst/controllers/usuario_controller.php?accion=crear">
    <div class="form-row">
        <div class="form-group"><label>Nombre completo *</label>
            <input type="text" name="nombre" required value="<?= htmlspecialchars($fd['nombre'] ?? '') ?>">
        </div>
        <div class="form-group"><label>Correo electrónico *</label>
            <input type="email" name="email" required value="<?= htmlspecialchars($fd['email'] ?? '') ?>">
        </div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Contraseña * (mín. 8 caracteres)</label>
            <input type="password" name="password" required minlength="8">
        </div>
        <div class="form-group"><label>Rol *</label>
            <select name="rol_id" required>
                <option value="">— Selecciona —</option>
                <?php foreach ($roles as $r): ?>
                <option value="<?= $r['id'] ?>" <?= ($fd['rol_id']??'')==$r['id']?'selected':'' ?>><?= htmlspecialchars($r['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px">
        <a href="/sst/views/usuarios/index.php" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">Crear usuario</button>
    </div>
</form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
