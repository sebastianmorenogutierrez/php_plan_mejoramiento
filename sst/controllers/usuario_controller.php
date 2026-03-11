<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
iniciarSesionSegura();
requerirLogin();
requerirPermiso('gestionar_usuarios');

$pdo    = getDB();
$accion = $_GET['accion'] ?? '';

// ── CREAR ────────────────────────────────────────────────────────────────────
if ($accion === 'crear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol_id   = (int)($_POST['rol_id'] ?? 0);
    $err = [];

    if (empty($nombre))                                  $err[] = "El nombre es obligatorio.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))      $err[] = "Email inválido.";
    if (strlen($password) < 8)                           $err[] = "La contraseña debe tener al menos 8 caracteres.";
    if ($rol_id <= 0)                                    $err[] = "Selecciona un rol.";

    if (empty($err)) {
        $dup = $pdo->prepare("SELECT id FROM usuarios WHERE email=?");
        $dup->execute([$email]);
        if ($dup->fetch()) $err[] = "El email ya está registrado.";
    }

    if ($err) {
        $_SESSION['errores']   = $err;
        $_SESSION['form_data'] = $_POST;
        header('Location: /sst/views/usuarios/crear.php'); exit;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $pdo->prepare("INSERT INTO usuarios (nombre,email,password_hash) VALUES (?,?,?)")->execute([$nombre, $email, $hash]);
    $uid = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO usuario_rol (usuario_id,rol_id) VALUES (?,?)")->execute([$uid, $rol_id]);
    auditoria('CREAR_USUARIO', 'usuarios', $uid, $email);
    $_SESSION['exito'] = "Usuario '$nombre' creado.";
    header('Location: /sst/views/usuarios/index.php'); exit;
}

// ── EDITAR ───────────────────────────────────────────────────────────────────
if ($accion === 'editar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $rol_id = (int)($_POST['rol_id'] ?? 0);
    $err    = [];

    if ($id <= 0)                                   $err[] = "Usuario inválido.";
    if (empty($nombre))                             $err[] = "El nombre es obligatorio.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = "Email inválido.";
    if ($rol_id <= 0)                               $err[] = "Selecciona un rol.";

    if (empty($err)) {
        $dup = $pdo->prepare("SELECT id FROM usuarios WHERE email=? AND id!=?");
        $dup->execute([$email, $id]);
        if ($dup->fetch()) $err[] = "El email ya está en uso por otro usuario.";
    }

    if ($err) {
        $_SESSION['errores'] = $err;
        header("Location: /sst/views/usuarios/editar.php?id=$id"); exit;
    }

    $pdo->prepare("UPDATE usuarios SET nombre=?,email=? WHERE id=?")->execute([$nombre, $email, $id]);
    $pdo->prepare("DELETE FROM usuario_rol WHERE usuario_id=?")->execute([$id]);
    $pdo->prepare("INSERT INTO usuario_rol (usuario_id,rol_id) VALUES (?,?)")->execute([$id, $rol_id]);

    // Cambio de contraseña opcional
    $nueva = $_POST['password'] ?? '';
    if (!empty($nueva)) {
        if (strlen($nueva) < 8) {
            $_SESSION['errores'] = ["La nueva contraseña debe tener al menos 8 caracteres."];
            header("Location: /sst/views/usuarios/editar.php?id=$id"); exit;
        }
        $pdo->prepare("UPDATE usuarios SET password_hash=? WHERE id=?")->execute([password_hash($nueva, PASSWORD_BCRYPT), $id]);
    }

    auditoria('EDITAR_USUARIO', 'usuarios', $id);
    $_SESSION['exito'] = "Usuario actualizado.";
    header('Location: /sst/views/usuarios/index.php'); exit;
}

// ── TOGGLE ACTIVO ────────────────────────────────────────────────────────────
if ($accion === 'toggle_activo' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id === ($_SESSION['usuario_id'] ?? 0)) {
        $_SESSION['errores'] = ["No puedes desactivarte a ti mismo."];
        header('Location: /sst/views/usuarios/index.php'); exit;
    }
    $pdo->prepare("UPDATE usuarios SET activo = NOT activo WHERE id=?")->execute([$id]);
    auditoria('TOGGLE_USUARIO', 'usuarios', $id);
    $_SESSION['exito'] = "Estado del usuario actualizado.";
    header('Location: /sst/views/usuarios/index.php'); exit;
}

header('Location: /sst/views/usuarios/index.php'); exit;
