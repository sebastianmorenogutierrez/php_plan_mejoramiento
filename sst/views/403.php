<?php
$tituloPagina = "Acceso denegado";
require_once __DIR__ . '/../includes/header.php';
?>
<div class="error-page">
    <h1>403</h1>
    <h2>Acceso denegado</h2>
    <p style="color:var(--muted);margin-bottom:20px">No tienes permiso para acceder a esta sección.</p>
    <a href="/sst/views/dashboard.php" class="btn btn-primary">← Volver al inicio</a>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
