<?php
// Iniciar sesión si falta
if(session_status() === PHP_SESSION_NONE){
    session_set_cookie_params(28800); // Sesión de 8 horas
    session_start();
}

// Importar config.php
require_once dirname(__DIR__) . '/includes/config.php';

// Redirigir al login sin sesión
if(!isset($_SESSION['usuario'])){
    header("Location: " . BASE_URL . "/auth/views/login.php");
    exit;
}

// Restringir acceso solo a administradores
if(isset($soloAdmin) && $soloAdmin === true){
    if($_SESSION['rol'] != 'admin'){
        header("Location: " . BASE_URL . "/index.php");
        exit;
    }
}

// Restringir por permiso
if(isset($permiso) && $permiso !== ''){
    $permisos = $_SESSION['permisos'] ?? [];
    if(empty($permisos[$permiso])){
        require dirname(__DIR__) . '/includes/accesoBloqueado.php';
        exit;
    }
}