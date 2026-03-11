<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
iniciarSesionSegura(); requerirLogin();
$pdo = getDB();

$total    = $pdo->query("SELECT COUNT(*) FROM incidentes")->fetchColumn();
$abiertos = $pdo->query("SELECT COUNT(*) FROM incidentes WHERE estado_id=(SELECT id FROM estados WHERE nombre='Abierto')")->fetchColumn();
$hoy      = $pdo->query("SELECT COUNT(*) FROM incidentes WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE activo=1")->fetchColumn();

$tituloPagina = "Dashboard";
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h2>Panel de control</h2>
        <p>Bienvenido, <strong><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></strong>
           — <span class="badge badge-<?= strtolower($_SESSION['rol']) ?>"><?= htmlspecialchars($_SESSION['rol']) ?></span>
        </p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-n"><?= $total ?></div><div class="stat-l">Total incidentes</div></div>
    <div class="stat-card warn"><div class="stat-n"><?= $abiertos ?></div><div class="stat-l">Abiertos</div></div>
    <div class="stat-card info"><div class="stat-n"><?= $hoy ?></div><div class="stat-l">Registrados hoy</div></div>
    <div class="stat-card ok"><div class="stat-n"><?= $usuarios ?></div><div class="stat-l">Usuarios activos</div></div>
</div>

<div class="actions-grid">
    <?php if (tienePermiso('crear_incidente')): ?>
    <a href="/sst/views/incidentes/crear.php" class="action-card">
        <div class="action-icon">⚠️</div>
        <div class="action-title">Nuevo incidente</div>
        <div class="action-desc">Registrar un incidente laboral</div>
    </a>
    <?php endif; ?>
    <a href="/sst/views/incidentes/index.php" class="action-card">
        <div class="action-icon">📋</div>
        <div class="action-title">Ver incidentes</div>
        <div class="action-desc">Listado completo con filtros</div>
    </a>
    <?php if (tienePermiso('ver_reportes')): ?>
    <a href="/sst/views/reportes/index.php" class="action-card">
        <div class="action-icon">📊</div>
        <div class="action-title">Reportes</div>
        <div class="action-desc">Consultas y análisis</div>
    </a>
    <?php endif; ?>
    <?php if (tienePermiso('gestionar_usuarios')): ?>
    <a href="/sst/views/usuarios/index.php" class="action-card">
        <div class="action-icon">👥</div>
        <div class="action-title">Usuarios</div>
        <div class="action-desc">Gestionar cuentas y roles</div>
    </a>
    <?php endif; ?>
    <?php if (tienePermiso('ver_auditoria')): ?>
    <a href="/sst/views/auditoria.php" class="action-card">
        <div class="action-icon">🔍</div>
        <div class="action-title">Auditoría</div>
        <div class="action-desc">Historial de acciones</div>
    </a>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
