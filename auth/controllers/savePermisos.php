<?php
/** @var mysqli $conexion */

// Restringir acceso solo a administradores
$soloAdmin = true;
// Importar authMiddleware.php
require_once dirname(__DIR__) . '/authMiddleware.php';
// Importar conexion.php
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
// Importar config.php
require_once dirname(__DIR__, 2) . '/includes/config.php';
// Importar permisosModel.php
require_once dirname(__DIR__) . '/permisosModel.php';

$idUsuario = (int) ($_POST['id_usuario'] ?? 0);
$marcados  = (array) ($_POST['permisos'] ?? []);

if($idUsuario > 0){
    guardarPermisosUsuario($conexion, $idUsuario, $marcados);
}

// Redirigir al Usuarios
header("Location: " . BASE_URL . "/auth/views/users.php");
exit;
