<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
iniciarSesionSegura();
requerirLogin();

$pdo    = getDB();
$accion = $_GET['accion'] ?? '';

function validarIncidente(array $data, PDO $pdo): array {
    $err = [];
    if (empty($data['fecha']))                   $err[] = "La fecha es obligatoria.";
    if (!empty($data['fecha']) && strtotime($data['fecha']) > time()) $err[] = "La fecha no puede ser futura.";
    if (empty(trim($data['descripcion'] ?? ''))) $err[] = "La descripción es obligatoria.";
    if (strlen(trim($data['descripcion'] ?? '')) < 10) $err[] = "Descripción mínimo 10 caracteres.";
    if (empty($data['estado_id']))               $err[] = "Selecciona un estado.";
    if (empty($data['responsable_id']))          $err[] = "Selecciona un responsable.";

    if (!empty($data['estado_id'])) {
        $c = $pdo->prepare("SELECT id FROM estados WHERE id=?");
        $c->execute([$data['estado_id']]);
        if (!$c->fetch()) $err[] = "Estado inválido.";
    }
    if (!empty($data['responsable_id'])) {
        $c = $pdo->prepare("SELECT id FROM usuarios WHERE id=? AND activo=1");
        $c->execute([$data['responsable_id']]);
        if (!$c->fetch()) $err[] = "Responsable inválido.";
    }
    return $err;
}

// ── CREAR ────────────────────────────────────────────────────────────────────
if ($accion === 'crear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requerirPermiso('crear_incidente');
    $err = validarIncidente($_POST, $pdo);
    if ($err) {
        $_SESSION['errores']   = $err;
        $_SESSION['form_data'] = $_POST;
        header('Location: /sst/views/incidentes/crear.php'); exit;
    }
    $s = $pdo->prepare("INSERT INTO incidentes (fecha,descripcion,estado_id,responsable_id,reportado_por) VALUES (?,?,?,?,?)");
    $s->execute([trim($_POST['fecha']), trim($_POST['descripcion']), $_POST['estado_id'], $_POST['responsable_id'], $_SESSION['usuario_id']]);
    $id = (int)$pdo->lastInsertId();

    // Testigos
    $testigos = array_filter(array_map('trim', explode("\n", $_POST['testigos'] ?? '')));
    foreach ($testigos as $t) {
        $pdo->prepare("INSERT INTO testigos (incidente_id, nombre) VALUES (?,?)")->execute([$id, $t]);
    }

    auditoria('CREAR_INCIDENTE', 'incidentes', $id);
    $_SESSION['exito'] = "Incidente #$id registrado correctamente.";
    header('Location: /sst/views/incidentes/index.php'); exit;
}

// ── EDITAR ───────────────────────────────────────────────────────────────────
if ($accion === 'editar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requerirPermiso('editar_incidente');
    $id  = (int)($_POST['id'] ?? 0);
    $err = validarIncidente($_POST, $pdo);
    if ($id <= 0) $err[] = "Incidente inválido.";
    if ($err) {
        $_SESSION['errores'] = $err;
        header("Location: /sst/views/incidentes/editar.php?id=$id"); exit;
    }
    $pdo->prepare("UPDATE incidentes SET fecha=?,descripcion=?,estado_id=?,responsable_id=? WHERE id=?")
        ->execute([trim($_POST['fecha']), trim($_POST['descripcion']), $_POST['estado_id'], $_POST['responsable_id'], $id]);
    auditoria('EDITAR_INCIDENTE', 'incidentes', $id);
    $_SESSION['exito'] = "Incidente #$id actualizado.";
    header('Location: /sst/views/incidentes/index.php'); exit;
}

// ── ELIMINAR ─────────────────────────────────────────────────────────────────
if ($accion === 'eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requerirPermiso('eliminar_incidente');
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) { $_SESSION['errores'] = ["ID inválido."]; header('Location: /sst/views/incidentes/index.php'); exit; }
    $pdo->prepare("DELETE FROM incidentes WHERE id=?")->execute([$id]);
    auditoria('ELIMINAR_INCIDENTE', 'incidentes', $id);
    $_SESSION['exito'] = "Incidente eliminado.";
    header('Location: /sst/views/incidentes/index.php'); exit;
}

// ── ACCION sobre incidente ───────────────────────────────────────────────────
if ($accion === 'agregar_accion' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requerirPermiso('crear_incidente');
    $inc_id = (int)($_POST['incidente_id'] ?? 0);
    $desc   = trim($_POST['descripcion'] ?? '');
    if ($inc_id > 0 && strlen($desc) >= 5) {
        $pdo->prepare("INSERT INTO acciones (incidente_id,descripcion,realizada_por) VALUES (?,?,?)")
            ->execute([$inc_id, $desc, $_SESSION['usuario_id']]);
        auditoria('AGREGAR_ACCION', 'acciones', $inc_id);
        $_SESSION['exito'] = "Acción registrada.";
    } else {
        $_SESSION['errores'] = ["Descripción de acción inválida."];
    }
    header("Location: /sst/views/incidentes/detalle.php?id=$inc_id"); exit;
}

header('Location: /sst/views/incidentes/index.php'); exit;
