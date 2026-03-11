<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
iniciarSesionSegura();

$accion = $_GET['accion'] ?? '';

if ($accion === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Datos inválidos.";
        header('Location: /sst/views/auth/login.php'); exit;
    }

    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT id, nombre, password_hash FROM usuarios WHERE email=? AND activo=1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if (!$u || !password_verify($password, $u['password_hash'])) {
        $_SESSION['error'] = "Credenciales incorrectas.";
        auditoria('LOGIN_FALLIDO', null, null, "Email: $email");
        header('Location: /sst/views/auth/login.php'); exit;
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id']     = $u['id'];
    $_SESSION['usuario_nombre'] = $u['nombre'];
    cargarSesionUsuario($u['id']);
    auditoria('LOGIN_EXITOSO');
    header('Location: /sst/views/dashboard.php'); exit;
}

if ($accion === 'logout') {
    auditoria('LOGOUT');
    session_destroy();
    header('Location: /sst/views/auth/login.php'); exit;
}

header('Location: /sst/views/auth/login.php'); exit;
