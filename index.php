<?php
require_once __DIR__ . '/includes/auth.php';
iniciarSesionSegura();
header(estaAutenticado() ? 'Location: /sst/views/dashboard.php' : 'Location: /sst/views/auth/login.php');
exit;
