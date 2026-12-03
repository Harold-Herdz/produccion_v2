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
$pagina = $_GET['pagina'] ?? 1;
$inicio = ($pagina - 1) * $limite;

// Consulta base con JOINs
$sql_base = "FROM PRODUCCION_SELLADO s
LEFT JOIN OPERARIOS o ON s.id_operario = o.id_operario
LEFT JOIN MAQUINAS m ON s.id_maquina = m.id_maquina
LEFT JOIN REFERENCIAS r ON s.id_referencia = r.id_referencia
LEFT JOIN REFERENCIAS_ESP re ON s.id_referencia_esp = re.id_referencia_esp
LEFT JOIN COLORES c ON s.id_color = c.id_color
LEFT JOIN TURNOS t ON s.id_turno = t.id_turno
LEFT JOIN JORNADAS j ON s.id_jornada = j.id_jornada
WHERE 1=1";

// Filtro de búsqueda
if(!empty($busqueda)){
    $sql_base .= " AND (
        o.nombre_operario LIKE '%$busqueda%' OR
        m.nombre_maquina LIKE '%$busqueda%' OR
        r.nombre_referencia LIKE '%$busqueda%' OR
        re.nombre_referencia_esp LIKE '%$busqueda%' OR
        c.nombre_color LIKE '%$busqueda%' OR
        t.nombre_turno LIKE '%$busqueda%' OR
        j.nombre_jornada LIKE '%$busqueda%' OR
        s.id LIKE '%$busqueda%' OR
        s.paquetes_x70 LIKE '%$busqueda%' OR
        s.paquetes_x90 LIKE '%$busqueda%' OR
        s.paquetes_x98 LIKE '%$busqueda%' OR
        s.paquetes_total LIKE '%$busqueda%' OR
        s.peso_hora1 LIKE '%$busqueda%' OR
        s.peso_hora2 LIKE '%$busqueda%' OR
        s.peso_hora3 LIKE '%$busqueda%' OR
        s.peso_hora4 LIKE '%$busqueda%' OR
        s.peso_hora5 LIKE '%$busqueda%' OR
        s.promedio_peso LIKE '%$busqueda%'
    )";
}

// Aplicar filtro por fecha
if(!empty($fecha)){
    $sql_base .= " AND DATE(s.fecha_sellado) = '$fecha'";
}

// Total para paginación
$total_sql = "SELECT COUNT(*) as total $sql_base";
$total_resultado = mysqli_query($conexion,$total_sql);
$total_fila = mysqli_fetch_assoc($total_resultado);
$total_registros = $total_fila['total'];
$total_paginas = ceil($total_registros / $limite);

// Consulta final paginada
$sql = "SELECT s.*,
            o.nombre_operario,
            m.nombre_maquina,
            COALESCE(r.nombre_referencia, re.nombre_referencia_esp) AS nombre_referencia,
            c.nombre_color,
            t.nombre_turno,
            j.nombre_jornada
        $sql_base
        ORDER BY s.id DESC
        LIMIT $inicio, $limite";

$resultado = mysqli_query($conexion,$sql);

if($_SERVER['REQUEST_METHOD']=="POST"){
    // ID a actualizar
    $id = $_POST['id'];

    // La referencia viaja como "r:ID" (catálogo K) o "e:ID" (especial)
    $refValor = $_POST['referencia_valor'] ?? '';
    $idReferencia = null;
    $idReferenciaEsp = null;
    if(strncmp($refValor, 'r:', 2) === 0){
        $idReferencia = (int) substr($refValor, 2);
    } elseif(strncmp($refValor, 'e:', 2) === 0){
        $idReferenciaEsp = (int) substr($refValor, 2);
    }

    // Recopilar datos del formulario
    $datos = [
        'fecha' => $_POST['fecha_sellado'],

        'id_operario' => $_POST['id_operario'],

        'id_maquina' => $_POST['id_maquina'],

        'id_referencia' => $idReferencia,

        'id_referencia_esp' => $idReferenciaEsp,

        'id_color' => $_POST['id_color'],

        'id_turno' => $_POST['id_turno'],

        'id_jornada' => $_POST['id_jornada'],

        'paq_x70' => $_POST['paquetes_x70'],

        'paq_x90' => $_POST['paquetes_x90'],

        'paq_x98' => $_POST['paquetes_x98'],

        'peso_h1' => $_POST['peso_hora1'],

        'peso_h2' => $_POST['peso_hora2'],

        'peso_h3' => $_POST['peso_hora3'],

        'peso_h4' => $_POST['peso_hora4'],

        'peso_h5' => $_POST['peso_hora5'],

        'obs_sellado' => $_POST['obs_sellado']
    ];

    // Actualizar registro
    actualizarProduccion($conexion, $id, $datos);

    // Redirigir al Historial
    header("Location: " . BASE_URL . "/modules/sellado/views/history.php");
    exit;
}

if(isset($_GET['id'])){

    // Solo administradores pueden eliminar
    if (($_SESSION['rol'] ?? '') !== 'admin') {
        header("Location: " . BASE_URL . "/modules/sellado/views/history.php");
        exit;
    }
    // ID a eliminar
    $id = intval($_GET['id'] ?? 0);

    // Eliminar registro
    eliminarProduccion($conexion, $id);

    // Redirigir al Historial
    header("Location: " . BASE_URL . "/modules/sellado/views/history.php");
    exit;
}
