<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
iniciarSesionSegura(); requerirLogin(); requerirPermiso('ver_auditoria');
$pdo = getDB();

$registros = $pdo->query("
    SELECT a.*, u.nombre AS usuario_nombre
    FROM auditoria a
    LEFT JOIN usuarios u ON u.id=a.usuario_id
    ORDER BY a.created_at DESC LIMIT 200
")->fetchAll();

$tituloPagina = "Auditoría";
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div><h2>Registro de auditoría</h2><p>Últimas 200 acciones del sistema</p></div>
</div>
<div class="table-wrap">
<?php if (empty($registros)): ?>
    <div class="empty-state">No hay registros de auditoría aún.</div>
<?php else: ?>
<table>
    <thead><tr><th>Fecha/Hora</th><th>Usuario</th><th>Acción</th><th>Tabla</th><th>Registro</th><th>Detalle</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($registros as $r): ?>
    <tr>
        <td style="white-space:nowrap;font-size:13px"><?= htmlspecialchars(substr($r['created_at'],0,16)) ?></td>
        <td><?= htmlspecialchars($r['usuario_nombre'] ?? 'Eliminado') ?></td>
        <td><code style="font-size:12px;background:#f3f4f6;padding:2px 6px;border-radius:4px"><?= htmlspecialchars($r['accion']) ?></code></td>
        <td><?= htmlspecialchars($r['tabla_afectada'] ?? '—') ?></td>
        <td style="text-align:center"><?= $r['registro_id'] ?? '—' ?></td>
        <td style="font-size:13px;color:var(--muted)"><?= htmlspecialchars($r['detalle'] ?? '') ?></td>
        <td style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($r['ip'] ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
