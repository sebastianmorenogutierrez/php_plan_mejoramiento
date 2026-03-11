<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
iniciarSesionSegura(); requerirLogin(); requerirPermiso('gestionar_usuarios');
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /sst/views/usuarios/index.php'); exit; }

$stmt = $pdo->prepare("SELECT u.*, ur.rol_id FROM usuarios u LEFT JOIN usuario_rol ur ON ur.usuario_id=u.id WHERE u.id=?");
$stmt->execute([$id]); $u = $stmt->fetch();
if (!$u) { header('Location: /sst/views/usuarios/index.php'); exit; }

$errores = $_SESSION['errores'] ?? []; unset($_SESSION['errores']);
$roles   = $pdo->query("SELECT id,nombre FROM roles ORDER BY nombre")->fetchAll();

$tituloPagina = "Editar usuario";
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div><h2>Editar usuario</h2><p><a href="/sst/views/usuarios/index.php">← Volver</a></p></div>
</div>
<?php if ($errores): ?><div class="alert alert-error"><?php foreach($errores as $e) echo "<div>• ".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>
<div class="card">
<form method="POST" action="/sst/controllers/usuario_controller.php?accion=editar">
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-row">
        <div class="form-group"><label>Nombre completo *</label>
            <input type="text" name="nombre" required value="<?= htmlspecialchars($u['nombre']) ?>">
        </div>
        <div class="form-group"><label>Correo electrónico *</label>
            <input type="email" name="email" required value="<?= htmlspecialchars($u['email']) ?>">
        </div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Nueva contraseña (dejar vacío para no cambiar)</label>
            <input type="password" name="password" minlength="8" placeholder="••••••••">
        </div>
        <div class="form-group"><label>Rol *</label>
            <select name="rol_id" required>
                <?php foreach ($roles as $r): ?>
                <option value="<?= $r['id'] ?>" <?= $u['rol_id']==$r['id']?'selected':'' ?>><?= htmlspecialchars($r['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px">
        <a href="/sst/views/usuarios/index.php" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
    </div>
</form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
