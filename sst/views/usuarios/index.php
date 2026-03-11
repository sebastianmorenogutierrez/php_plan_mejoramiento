<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
iniciarSesionSegura(); requerirLogin(); requerirPermiso('gestionar_usuarios');
$pdo = getDB();

$exito   = $_SESSION['exito'] ?? null;   unset($_SESSION['exito']);
$errores = $_SESSION['errores'] ?? [];   unset($_SESSION['errores']);

$usuarios = $pdo->query("
    SELECT u.id, u.nombre, u.email, u.activo, u.created_at, r.nombre AS rol
    FROM usuarios u
    LEFT JOIN usuario_rol ur ON ur.usuario_id=u.id
    LEFT JOIN roles r ON r.id=ur.rol_id
    ORDER BY u.id ASC
")->fetchAll();

$tituloPagina = "Usuarios";
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div><h2>Gestión de usuarios</h2><p><?= count($usuarios) ?> usuario(s)</p></div>
    <a href="/sst/views/usuarios/crear.php" class="btn btn-primary">+ Nuevo usuario</a>
</div>

<?php if ($exito): ?><div class="alert alert-success"><?= htmlspecialchars($exito) ?></div><?php endif; ?>
<?php if ($errores): ?><div class="alert alert-error"><?php foreach($errores as $e) echo "<div>• ".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>

<div class="table-wrap">
<?php if (empty($usuarios)): ?>
    <div class="empty-state">No hay usuarios registrados.</div>
<?php else: ?>
<table>
    <thead><tr><th>#</th><th>Nombre</th><th>Email</th><th>Rol</th><th>Estado</th><th>Registrado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php foreach ($usuarios as $u): ?>
    <tr>
        <td><?= $u['id'] ?></td>
        <td><?= htmlspecialchars($u['nombre']) ?></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td><span class="badge badge-<?= strtolower($u['rol'] ?? '') ?>"><?= htmlspecialchars($u['rol'] ?? 'Sin rol') ?></span></td>
        <td><span class="badge badge-<?= $u['activo']?'activo':'inactivo' ?>"><?= $u['activo']?'Activo':'Inactivo' ?></span></td>
        <td><?= htmlspecialchars(substr($u['created_at'],0,10)) ?></td>
        <td><div class="td-actions">
            <a href="/sst/views/usuarios/editar.php?id=<?= $u['id'] ?>" class="btn btn-secondary btn-sm">Editar</a>
            <?php if ($u['id'] !== ($_SESSION['usuario_id'] ?? 0)): ?>
            <form method="POST" action="/sst/controllers/usuario_controller.php?accion=toggle_activo"
                  onsubmit="return confirm('¿Cambiar estado de este usuario?')">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <button class="btn btn-sm <?= $u['activo']?'btn-danger':'btn-success' ?>">
                    <?= $u['activo']?'Desactivar':'Activar' ?>
                </button>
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
