<?php
/** @var mysqli $conexion */

// Importar conexion.php
require_once dirname(__DIR__, 3) . '/includes/conexion.php';
// Iniciar sesión si falta
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Importar config.php
require_once dirname(__DIR__, 3) . '/includes/config.php';
// Importar produccionModel.php
require_once dirname(__DIR__) . '/models/historyModel.php';

// Obtener y sanear filtros
$busqueda = $_GET['buscar'] ?? '';
$fecha = $_GET['fecha'] ?? '';
$busqueda = mysqli_real_escape_string($conexion, $busqueda);
$fecha = mysqli_real_escape_string($conexion, $fecha);

// Configurar paginación
$limite = 10;
$pagina = max(1, intval($_GET['pagina'] ?? 1));
$inicio = ($pagina - 1) * $limite;

// Consulta base con JOINs
$sql_base = "FROM PRODUCCION_ROLLO r
LEFT JOIN OPERARIOS o ON r.id_operario = o.id_operario
LEFT JOIN MAQUINAS m ON r.id_maquina = m.id_maquina
LEFT JOIN REFERENCIAS ref ON r.id_referencia = ref.id_referencia
LEFT JOIN REFERENCIAS_ESP refesp ON r.id_referencia_esp = refesp.id_referencia_esp
LEFT JOIN COLORES c ON r.id_color = c.id_color
WHERE 1=1";

// Filtro de búsqueda
if(!empty($busqueda)){
    $sql_base .= " AND (
        ref.nombre_referencia LIKE '%$busqueda%' OR
        refesp.nombre_referencia_esp LIKE '%$busqueda%' OR
        o.nombre_operario LIKE '%$busqueda%' OR
        m.nombre_maquina LIKE '%$busqueda%' OR
        c.nombre_color LIKE '%$busqueda%' OR
        r.id LIKE '%$busqueda%' OR
        r.peso_rollo LIKE '%$busqueda%' OR
        r.peso_retal LIKE '%$busqueda%' OR
        r.peso_total LIKE '%$busqueda%'
    )";
}

// Aplicar filtro por fecha
if(!empty($fecha)){
    $sql_base .= " AND DATE(r.fecha_rollo) = '$fecha'";
}

// Total para paginación
$total_sql = "SELECT COUNT(*) as total $sql_base";
$total_resultado = mysqli_query($conexion, $total_sql);
$total_fila = mysqli_fetch_assoc($total_resultado);
$total_registros = $total_fila['total'];

$total_paginas = ceil($total_registros / $limite);

// Consulta final paginada
$sql = "SELECT r.*,
            o.nombre_operario,
            m.nombre_maquina,
            COALESCE(ref.nombre_referencia, refesp.nombre_referencia_esp) AS nombre_referencia,
            c.nombre_color
        $sql_base
        ORDER BY r.id DESC
        LIMIT $inicio, $limite";

$resultado = mysqli_query($conexion, $sql);

if($_SERVER['REQUEST_METHOD']=="POST"){
    // ID a actualizar
    $id = $_POST['id'];

    // Recopilar datos del formulario
    $datos = [
        'fecha' => $_POST['fecha_rollo'],

        'id_operario' => $_POST['id_operario'],

        'id_maquina' => $_POST['id_maquina'],

        'id_referencia' => $_POST['id_referencia'],

        'id_color' => $_POST['id_color'],

        'peso_rollo' => $_POST['peso_rollo'],

        'peso_retal' => $_POST['peso_retal'],
    ];

    // Actualizar registro
    actualizarProduccion($conexion, $id, $datos);

    // Redirigir al Historial
    header("Location: " . BASE_URL . "/modules/rollo/views/history.php");
    exit;
}

if(isset($_GET['id'])){

    // Solo administradores pueden eliminar
    if (($_SESSION['rol'] ?? '') !== 'admin') {
        header("Location: " . BASE_URL . "/modules/rollo/views/history.php");
        exit;
    }
    // ID a eliminar
    $id = intval($_GET['id'] ?? 0);

    // Eliminar registro
    eliminarProduccion($conexion, $id);

    // Redirigir al Historial
    header("Location: " . BASE_URL . "/modules/rollo/views/history.php");
    exit;
}
