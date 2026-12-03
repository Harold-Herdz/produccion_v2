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
$ultimo_id_sheet = obtenerUltimoIdSheet($conexion, 'peletizado');

// Fuente de datos
$url = "https://docs.google.com/spreadsheets/d/1GDmQDnOrJGoipBT5Cd26uYwd6My32YIJBZOpoDn5jEY/export?format=csv&gid=1650985044";
$titulo     = "Producción de Peletizado";
$subtitulo  = "PRODUCCION_PELETIZADO";
$volver_url = BASE_URL . "/modules/peletizado/views/dashboard.php";

// Leer filas del Google Sheet
[$filas, $omitidas] = leerSheet($url, $modo, $ultimo_id_sheet);
$total = is_array($filas) ? count($filas) : 0;

// Importar import.php
include dirname(__DIR__) . '/views/import.php';
?>

<?php
// No se pudo conectar al Sheet (p.ej. no está compartido públicamente)
if ($filas === null) {
    echo "<script>
        document.getElementById('dot').className          = 'dot error';
        document.getElementById('msg').textContent        = 'No se pudo leer el Sheet. Revisa que esté compartido como \'Cualquiera con el enlace: Lector\'.';
        document.getElementById('status-lbl').textContent = 'Error de conexión';
        document.getElementById('btn-volver').hidden = false;
        document.getElementById('btn-cancelar').hidden = true;
    </script>";
    if (ob_get_level()) ob_flush(); flush();
    echo "</body></html>"; exit;
}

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

$maquinas  = cargarCatalogo($conexion, "MAQUINAS",  "nombre_maquina",  "id_maquina");
$turnos    = cargarCatalogo($conexion, "TURNOS",    "nombre_turno",    "id_turno");
$operarios = cargarCatalogo($conexion, "OPERARIOS", "nombre_operario", "id_operario");
$colores   = cargarCatalogo($conexion, "COLORES",   "nombre_color",    "id_color");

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
    $id_sheet    = trim($data[0]);
    $fecha       = convertirFecha($data[1]);
    $maquina     = limpiarNombre($data[2]);
    $turno       = limpiarNombre($data[3]);
    $operario1   = limpiarNombre($data[4]);
    $operario2   = limpiarNombre($data[5]);
    $color       = limpiarNombre($data[6]);
    $alta_retal  = (int) convertirNumero($data[7]);
    $baja        = (int) convertirNumero($data[8]);
    $refiltrado  = (int) convertirNumero($data[9]);
    $soplado     = (int) convertirNumero($data[10]);
    $torta       = (int) convertirNumero($data[11]);
    $limpieza    = (int) convertirNumero($data[12]);
    $total_cat   = (int) convertirNumero($data[13]);
    $obs         = mysqli_real_escape_string($conexion, trim((string) ($data[14] ?? '')));

    // Máquina y turno: catálogos cerrados, si no coinciden se omite la fila
    $id_maquina = idCatalogoCerrado($maquinas, $maquina);
    if ($id_maquina === null) {
        avisarFilaOmitida($contador, $total, $insertados, $actualizados, $duplicados, $omitidos, $id_sheet, "máquina «{$maquina}» no existe en el catálogo");
        continue;
    }
    $id_turno = idCatalogoCerrado($turnos, $turno);
    if ($id_turno === null) {
        avisarFilaOmitida($contador, $total, $insertados, $actualizados, $duplicados, $omitidos, $id_sheet, "turno «{$turno}» no existe en el catálogo");
        continue;
    }

    // Operario 1, operario 2 y color: opcionales, pendientes de revisión si son nuevos
    $id_operario  = idCatalogoPendienteImport($conexion, $operarios, "OPERARIOS", "nombre_operario", $operario1, 'nuevo operario', 'peletizado');
    $id_operario2 = idCatalogoPendienteImport($conexion, $operarios, "OPERARIOS", "nombre_operario", $operario2, 'nuevo operario', 'peletizado');
    $id_color     = idCatalogoPendienteImport($conexion, $colores,   "COLORES",   "nombre_color",    $color,     'nuevo color',    'peletizado');

    $id_operario_sql  = ($id_operario === null) ? "NULL" : "'{$id_operario}'";
    $id_operario2_sql = ($id_operario2 === null) ? "NULL" : "'{$id_operario2}'";
    $id_color_sql      = ($id_color === null) ? "NULL" : "'{$id_color}'";

    // Modo todo: insertar/actualizar
    if ($modo === 'todo') {
        $sql = "INSERT INTO PRODUCCION_PELETIZADO
                    (id_sheet,fecha_peletizado,id_maquina,id_turno,id_operario,id_operario2,id_color,
                    alta_retal,baja,refiltrado,soplado,torta,limpieza,total,obs_peletizado,creado_en)
                VALUES
                    ('$id_sheet','$fecha','$id_maquina','$id_turno',$id_operario_sql,$id_operario2_sql,$id_color_sql,
                    '$alta_retal','$baja','$refiltrado','$soplado','$torta','$limpieza','$total_cat','$obs','$fecha')
                ON DUPLICATE KEY UPDATE
                    fecha_peletizado = VALUES(fecha_peletizado),
                    id_maquina       = VALUES(id_maquina),
                    id_turno         = VALUES(id_turno),
                    id_operario      = VALUES(id_operario),
                    id_operario2     = VALUES(id_operario2),
                    id_color         = VALUES(id_color),
                    alta_retal       = VALUES(alta_retal),
                    baja             = VALUES(baja),
                    refiltrado       = VALUES(refiltrado),
                    soplado          = VALUES(soplado),
                    torta            = VALUES(torta),
                    limpieza         = VALUES(limpieza),
                    total            = VALUES(total),
                    obs_peletizado   = VALUES(obs_peletizado)";
    // Modo nuevos: solo insertar
    } else {
        $sql = "INSERT IGNORE INTO PRODUCCION_PELETIZADO
                    (id_sheet,fecha_peletizado,id_maquina,id_turno,id_operario,id_operario2,id_color,
                    alta_retal,baja,refiltrado,soplado,torta,limpieza,total,obs_peletizado,creado_en)
                VALUES
                    ('$id_sheet','$fecha','$id_maquina','$id_turno',$id_operario_sql,$id_operario2_sql,$id_color_sql,
                    '$alta_retal','$baja','$refiltrado','$soplado','$torta','$limpieza','$total_cat','$obs','$fecha')";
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
    $eliminados = eliminarFilasAusentes($conexion, 'PRODUCCION_PELETIZADO', 'id_sheet', $idsEnSheet);
    if ($eliminados === null) {
        echo "<script>document.getElementById('msg').textContent += ' \u00b7 No se revisaron borrados (Sheet con muy pocas filas)';</script>\n";
        if (ob_get_level()) ob_flush(); flush();
        $eliminados = 0;
    }
}

// Mostrar contadores al final
finalizarImportacion($conexion,'peletizado',$insertados,$actualizados,$duplicados,$omitidos,$total,$ultimo_id_sheet,$eliminados);
?>
