<?php
require_once __DIR__ . '/../../includes/auth.php';
iniciarSesionSegura();
if (estaAutenticado()) { header('Location: /sst/views/dashboard.php'); exit; }
$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);
?>
<!DOCTYPE html><html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>SST — Iniciar sesión</title>
<link rel="stylesheet" href="/sst/public/css/style.css">
</head><body class="login-page">
<div class="login-card">
    <div class="login-icon">🛡️</div>
    <h1>Sistema SST</h1>
    <p class="sub">Seguridad y Salud en el Trabajo</p>

    <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/sst/controllers/auth_controller.php?accion=login">
        <div class="form-group">
            <label>Correo electrónico</label>
            <input type="email" name="email" required autocomplete="email" placeholder="usuario@empresa.com">
        </div>
        <div class="form-group">
            <label>Contraseña</label>
            <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary btn-full" style="margin-top:8px">Ingresar al sistema</button>
    </form>
    <p style="text-align:center;font-size:12px;color:#9ca3af;margin-top:20px">
        Usuario por defecto: admin@sst.com / Admin1234
    </p>
</div>
</body></html>
