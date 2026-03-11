<?php require_once __DIR__ . '/../includes/auth.php'; iniciarSesionSegura(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>SST — <?= htmlspecialchars($tituloPagina ?? 'Sistema') ?></title>
<link rel="stylesheet" href="/sst/public/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">🛡️ SST</div>
    <div class="nav-links">
        <a href="/sst/views/dashboard.php">Inicio</a>
        <a href="/sst/views/incidentes/index.php">Incidentes</a>
        <?php if (tienePermiso('ver_reportes')): ?>
        <a href="/sst/views/reportes/index.php">Reportes</a>
        <?php endif; ?>
        <?php if (tienePermiso('gestionar_usuarios')): ?>
        <a href="/sst/views/usuarios/index.php">Usuarios</a>
        <?php endif; ?>
        <?php if (tienePermiso('ver_auditoria')): ?>
        <a href="/sst/views/auditoria.php">Auditoría</a>
        <?php endif; ?>
    </div>
    <div class="nav-user">
        <span>👤 <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? '') ?></span>
        <span class="badge-rol"><?= htmlspecialchars($_SESSION['rol'] ?? '') ?></span>
        <a href="/sst/controllers/auth_controller.php?accion=logout" class="btn-logout">Salir</a>
    </div>
</nav>
<main class="main-content">
