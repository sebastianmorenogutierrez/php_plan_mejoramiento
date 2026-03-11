<?php
function iniciarSesionSegura(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/',
            'secure' => false, 'httponly' => true, 'samesite' => 'Strict'
        ]);
        session_start();
    }
}

function estaAutenticado(): bool {
    iniciarSesionSegura();
    return isset($_SESSION['usuario_id']);
}

function requerirLogin(): void {
    if (!estaAutenticado()) {
        header('Location: /sst/views/auth/login.php');
        exit;
    }
}

function tienePermiso(string $permiso): bool {
    if (!estaAutenticado()) return false;
    return in_array($permiso, $_SESSION['permisos'] ?? [], true);
}

function requerirPermiso(string $permiso): void {
    requerirLogin();
    if (!tienePermiso($permiso)) {
        http_response_code(403);
        include __DIR__ . '/../views/403.php';
        exit;
    }
}

function cargarSesionUsuario(int $uid): void {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDB();
    $s = $pdo->prepare("SELECT DISTINCT p.nombre FROM permisos p JOIN rol_permiso rp ON rp.permiso_id=p.id JOIN usuario_rol ur ON ur.rol_id=rp.rol_id WHERE ur.usuario_id=?");
    $s->execute([$uid]);
    $permisos = $s->fetchAll(PDO::FETCH_COLUMN);

    $s2 = $pdo->prepare("SELECT r.nombre FROM roles r JOIN usuario_rol ur ON ur.rol_id=r.id WHERE ur.usuario_id=? LIMIT 1");
    $s2->execute([$uid]);
    $rol = $s2->fetchColumn();

    $_SESSION['permisos'] = $permisos;
    $_SESSION['rol']      = $rol ?: 'sin rol';
}

function auditoria(string $accion, string $tabla = null, int $reg_id = null, string $detalle = null): void {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDB();
    $ip  = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
    $uid = $_SESSION['usuario_id'] ?? null;
    $pdo->prepare("INSERT INTO auditoria (usuario_id,accion,tabla_afectada,registro_id,detalle,ip) VALUES (?,?,?,?,?,?)")
        ->execute([$uid, $accion, $tabla, $reg_id, $detalle, $ip]);
}
