<?php
/** @var mysqli $conexion */

// Importar conexion.php 
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
mysqli_set_charset($conexion, "utf8mb4");
// Importar config.php
require_once dirname(__DIR__, 2) . '/includes/config.php';
// Importar importModel.php
require_once dirname(__DIR__) . '/importModel.php';

// Parametros de importación
$modo         = $_GET['modo'] ?? 'nuevos';
$ultimo_id_sheet = obtenerUltimoIdSheet($conexion, 'extrusion');

// Fuente de datos
$url = "https://docs.google.com/spreadsheets/d/1TLsQx_s9tWBjJwuPm9xseJfsDQbKDQNQKOK9lf9Xezk/export?format=csv&gid=1583688034";
$titulo     = "Producción de Extrusión";
$subtitulo  = "PRODUCCION_EXTRUSION";
$volver_url = BASE_URL . "/modules/extrusion/views/dashboard.php";

// Leer filas del Google Sheet
[$filas, $omitidas] = leerSheet($url, $modo, $ultimo_id_sheet);
$total = count($filas);

// Importar import.php
include dirname(__DIR__) . '/views/import.php';
?>

<?php
// Sin registros nuevos
if ($total === 0 && $modo === 'nuevos') {
    echo "<script>
        document.getElementById('msg').textContent        = 'No hay registros nuevos...';
        document.getElementById('dot').className          = 'dot done';
        document.getElementById('status-lbl').textContent = 'Completado';
        document.getElementById('fill').style.width       = '100%';
        document.getElementById('pct').textContent        = '100';
        document.getElementById('counter').textContent    = '$omitidas registros ya importados';
        document.getElementById('btn-volver').hidden = false;
        document.getElementById('btn-cancelar').hidden = true;
    </script>";
    if (ob_get_level()) ob_flush(); flush();
    echo "</body></html>"; exit;
}

// Actualizar barra y conexión exitosa
echo "<script>
    document.getElementById('dot').className           = 'dot';
    document.getElementById('msg').textContent         = 'Conexión OK · $total registros encontrados';
    document.getElementById('fill').style.width        = '5%';
    document.getElementById('pct').textContent         = '5';
    document.getElementById('status-lbl').textContent  = 'Procesando';
</script>\n";
if (ob_get_level()) ob_flush(); flush();

// Cargar catálogos
echo "<script>document.getElementById('msg').textContent='Cargando catálogos…';</script>\n";
if (ob_get_level()) ob_flush(); flush();

$maquinas    = cargarCatalogo($conexion, "MAQUINAS",    "nombre_maquina",    "id_maquina");
$turnos      = cargarCatalogo($conexion, "TURNOS",      "nombre_turno",      "id_turno");
$operadores  = cargarCatalogo($conexion, "OPERADORES",  "nombre_operador",   "id_operador");
$referencias = cargarCatalogo($conexion, "REFERENCIAS", "nombre_referencia", "id_referencia");
$referenciasEsp = cargarCatalogo($conexion, "REFERENCIAS_ESP", "nombre_referencia_esp", "id_referencia_esp");
$colores     = cargarCatalogo($conexion, "COLORES",     "nombre_color",      "id_color");
$laminas     = cargarCatalogo($conexion, "LAMINA_P",    "nombre_lamina_p",   "id_lamina_p");

// Contadores de resultado
$contador     = 0;
$insertados   = 0;
$actualizados = 0;
$duplicados   = 0;
$omitidos     = 0;

foreach ($filas as $data) {
  $contadorAntes = $contador;
  try {
    // Limpiar datos de la fila
    $id_sheet   = trim($data[0]);
    $fecha      = convertirFecha($data[1]);
    $maquina    = limpiarNombre($data[2]);
    $turno      = limpiarNombre($data[3]);
    $operador   = limpiarNombre($data[4]);
    $referencia = limpiarNombre($data[5]);
    $color      = limpiarNombre($data[6]);
    // Hoja RESUMEN: H lámina P, I rollos, J peso total del turno
    $lamina     = limpiarNombre($data[7] ?? '');
    $rollos     = convertirNumero($data[8] ?? '');
    $peso_total = convertirNumero($data[9] ?? '');

    // Máquina y operador: catálogos cerrados, si no coinciden se omite la fila
    $id_maquina = idCatalogoCerrado($maquinas, $maquina);
    if ($id_maquina === null) {
        avisarFilaOmitida($contador, $total, $insertados, $actualizados, $duplicados, $omitidos, $id_sheet, "máquina «{$maquina}» no existe en el catálogo");
        continue;
    }
    $id_operador = idCatalogoCerrado($operadores, $operador);
    if ($id_operador === null) {
        avisarFilaOmitida($contador, $total, $insertados, $actualizados, $duplicados, $omitidos, $id_sheet, "operador «{$operador}» no existe en el catálogo");
        continue;
    }

    // Turno: catálogo cerrado también, pero se guarda la fila sin turno
    // El Sheet trae "Día"/"Tarde"/"Noche"/"18 Horas"
    $mapaTurnoExt = ['dia' => 'Día', 'día' => 'Día', 'tarde' => 'Tarde', 'noche' => 'Noche', '18 horas' => '18 Horas'];
    $nombreTurno = $mapaTurnoExt[strtolower(trim($turno))] ?? null;
    $id_turno = ($nombreTurno !== null) ? ($turnos[$nombreTurno] ?? null) : null;
    $id_turno_sql = ($id_turno === null) ? "NULL" : "'{$id_turno}'";
    if ($id_turno === null) {
        $logMsg = addslashes("⚠ Turno no reconocido «{$turno}» · {$id_sheet}: guardado sin turno");
        echo "<script>tick($contador,$total,$insertados,$actualizados,$duplicados,$omitidos,'$logMsg','dup');</script>\n";
        if (ob_get_level()) ob_flush();
        flush();
    }

    // Referencia normal o especial (el Sheet trae solo el nombre). Solo las
    // «…K» viven en REFERENCIAS; cualquier otra (ya exista o no) va a
    // REFERENCIAS_ESP, pendiente de revisión si es nueva.
    $id_referencia = $referencias[$referencia] ?? null;
    $id_referencia_esp = null;
    if ($id_referencia === null) {
        $id_referencia_esp = idCatalogoPendienteImport($conexion, $referenciasEsp, "REFERENCIAS_ESP", "nombre_referencia_esp", $referencia, 'nueva referencia especial', 'extrusion');
    }
    $id_referencia_sql     = ($id_referencia === null) ? "NULL" : "'{$id_referencia}'";
    $id_referencia_esp_sql = ($id_referencia_esp === null) ? "NULL" : "'{$id_referencia_esp}'";
    // Color y lámina P: pendientes de revisión si son nuevos (lámina es opcional)
    $id_color      = idCatalogoPendienteImport($conexion, $colores, "COLORES",  "nombre_color",    $color,  'nuevo color', 'extrusion');
    $id_lamina_p   = idCatalogoPendienteImport($conexion, $laminas, "LAMINA_P", "nombre_lamina_p", $lamina, 'nueva lámina P', 'extrusion');
    $id_lamina_sql = ($id_lamina_p === null) ? "NULL" : "'{$id_lamina_p}'";

    // Modo todo: insertar/actualizar
    if ($modo === 'todo') {
        $sql = "INSERT INTO PRODUCCION_EXTRUSION
                    (id_sheet,fecha_extrusion,id_maquina,id_turno,id_operador,
                    id_referencia,id_referencia_esp,id_color,id_lamina_p,rollos,peso_total,creado_en)
                VALUES
                    ('$id_sheet','$fecha','$id_maquina',$id_turno_sql,'$id_operador',
                    $id_referencia_sql,$id_referencia_esp_sql,'$id_color',$id_lamina_sql,'$rollos','$peso_total','$fecha')
                ON DUPLICATE KEY UPDATE
                    fecha_extrusion = VALUES(fecha_extrusion),
                    id_maquina      = VALUES(id_maquina),
                    id_turno        = VALUES(id_turno),
                    id_operador     = VALUES(id_operador),
                    id_referencia   = VALUES(id_referencia),
                    id_referencia_esp = VALUES(id_referencia_esp),
                    id_color        = VALUES(id_color),
                    id_lamina_p     = VALUES(id_lamina_p),
                    rollos          = VALUES(rollos),
                    peso_total      = VALUES(peso_total)";
    // Modo nuevos: solo insertar
    } else {
        $sql = "INSERT IGNORE INTO PRODUCCION_EXTRUSION
                    (id_sheet,fecha_extrusion,id_maquina,id_turno,id_operador,
                    id_referencia,id_referencia_esp,id_color,id_lamina_p,rollos,peso_total,creado_en)
                VALUES
                    ('$id_sheet','$fecha','$id_maquina',$id_turno_sql,'$id_operador',
                    $id_referencia_sql,$id_referencia_esp_sql,'$id_color',$id_lamina_sql,'$rollos','$peso_total','$fecha')";
    }
    // Ejecutar inserción y actualizar progreso
    procesarFila($conexion,$sql,$id_sheet,$contador,$total,$insertados,$actualizados,$duplicados,$omitidos,$ultimo_id_sheet);
  } catch (Throwable $e) {
    $contador = $contadorAntes;
    avisarFilaOmitida($contador, $total, $insertados, $actualizados, $duplicados, $omitidos, $id_sheet ?? '?', 'error inesperado al procesar esta fila');
  }
}

// Elimina filas ausentes
$eliminados = 0;
if ($modo === 'todo') {
    $idsEnSheet = array_map(fn($d) => trim($d[0] ?? ''), $filas);
    $eliminados = eliminarFilasAusentes($conexion, 'PRODUCCION_EXTRUSION', 'id_sheet', $idsEnSheet);
    if ($eliminados === null) {
        echo "<script>document.getElementById('msg').textContent += ' \u00b7 No se revisaron borrados (Sheet con muy pocas filas)';</script>\n";
        if (ob_get_level()) ob_flush(); flush();
        $eliminados = 0;
    }
}

// Mostrar contadores al final
finalizarImportacion($conexion,'extrusion',$insertados,$actualizados,$duplicados,$omitidos,$total,$ultimo_id_sheet,$eliminados);
?>