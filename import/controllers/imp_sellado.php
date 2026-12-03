<?php
/** @var mysqli $conexion */

// Importar conexion.php 
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
mysqli_set_charset($conexion, "utf8mb4");
// Importar config.php
require_once dirname(__DIR__, 2) . '/includes/config.php';
// Importar importModel.php
require_once dirname(__DIR__) . '/importModel.php';
// Importar catalogosModel.php (normalizarJornada)
require_once dirname(__DIR__, 2) . '/modules/shared/catalogosModel.php';

// Parametros de importación
$modo         = $_GET['modo'] ?? 'nuevos';
$ultimo_id_sheet = obtenerUltimoIdSheet($conexion, 'sellado');

// Fuente de datos
$url        = "https://docs.google.com/spreadsheets/d/1B1A-pSUBLG9w56ibWcERxhAKEsaPJN74SjRjeNv2UCg/export?format=csv&gid=1191265238";      
$titulo     = "Producción de Sellado";
$subtitulo  = "PRODUCCION_SELLADO";
$volver_url = BASE_URL . "/modules/sellado/views/dashboard.php";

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

$maquinas       = cargarCatalogo($conexion, "MAQUINAS",       "nombre_maquina",       "id_maquina");
$operarios      = cargarCatalogo($conexion, "OPERARIOS",      "nombre_operario",      "id_operario");
$turnos         = cargarCatalogo($conexion, "TURNOS",         "nombre_turno",         "id_turno");
$jornadas       = cargarCatalogo($conexion, "JORNADAS",       "nombre_jornada",       "id_jornada");
$referencias    = cargarCatalogo($conexion, "REFERENCIAS",    "nombre_referencia",    "id_referencia");
$referenciasEsp = cargarCatalogo($conexion, "REFERENCIAS_ESP", "nombre_referencia_esp", "id_referencia_esp");
$colores        = cargarCatalogo($conexion, "COLORES",        "nombre_color",         "id_color");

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
    $turno      = $data[2];
    $maquina    = limpiarNombre($data[3]);
    $operario   = limpiarNombre($data[4]);
    $jornada    = limpiarNombre($data[5]);
    $referencia = limpiarNombre($data[6]);
    $color      = limpiarNombre($data[7]);
    $paq_x70    = (int)$data[8];
    $paq_x90    = (int)$data[9];
    $paq_x98    = (int)$data[10];
    $peso_h1    = ($data[11] === "") ? null : convertirNumero($data[11]);
    $peso_h2    = ($data[12] === "") ? null : convertirNumero($data[12]);
    $peso_h3    = ($data[13] === "") ? null : convertirNumero($data[13]);
    $peso_h4    = ($data[14] === "") ? null : convertirNumero($data[14]);
    $peso_h5    = ($data[15] === "") ? null : convertirNumero($data[15]);
    $obs_sellado        = mysqli_real_escape_string($conexion, $data[16]);

    // Máquina: catálogo cerrado, si no coincide se omite la fila
    $id_maquina = idCatalogoCerrado($maquinas, $maquina);
    if ($id_maquina === null) {
        avisarFilaOmitida($contador, $total, $insertados, $actualizados, $duplicados, $omitidos, $id_sheet, "máquina «{$maquina}» no existe en el catálogo");
        continue;
    }

    // Operario y color: pendientes de revisión si son nuevos (color es opcional)
    $id_operario   = idCatalogoPendienteImport($conexion, $operarios, "OPERARIOS", "nombre_operario", $operario, 'nuevo operario', 'sellado');
    $id_color      = idCatalogoPendienteImport($conexion, $colores,   "COLORES",   "nombre_color",    $color,    'nuevo color',    'sellado');
    $id_color_sql  = ($id_color === null) ? "NULL" : "'{$id_color}'";

    // Referencia: solo las «…K» van al catálogo REFERENCIAS; cualquier otra
    // (ya exista o no) va a REFERENCIAS_ESP, nunca se crea una nueva en REFERENCIAS.
    if (isset($referencias[$referencia])) {
        $id_referencia     = $referencias[$referencia];
        $id_referencia_esp = null;
    } else {
        $id_referencia     = null;
        $id_referencia_esp = idCatalogoPendienteImport($conexion, $referenciasEsp, "REFERENCIAS_ESP", "nombre_referencia_esp", $referencia, 'nueva referencia especial', 'sellado');
    }
    $id_referencia_sql     = ($id_referencia === null) ? "NULL" : "'{$id_referencia}'";
    $id_referencia_esp_sql = ($id_referencia_esp === null) ? "NULL" : "'{$id_referencia_esp}'";

    // Peso NULL
    $peso1 = is_null($peso_h1) ? "NULL" : $peso_h1;
    $peso2 = is_null($peso_h2) ? "NULL" : $peso_h2;
    $peso3 = is_null($peso_h3) ? "NULL" : $peso_h3;
    $peso4 = is_null($peso_h4) ? "NULL" : $peso_h4;
    $peso5 = is_null($peso_h5) ? "NULL" : $peso_h5;

    // Turno: catálogo cerrado
    $nombreTurno = convertirBloque($turno);
    $id_turno = ($nombreTurno !== null) ? ($turnos[$nombreTurno] ?? null) : null;
    $id_turno_sql = ($id_turno === null) ? "NULL" : "'{$id_turno}'";
    if ($id_turno === null) {
        $logMsg = addslashes("⚠ Turno no reconocido «{$turno}» · {$id_sheet}: guardado sin turno");
        echo "<script>tick($contador,$total,$insertados,$actualizados,$duplicados,$omitidos,'$logMsg','dup');</script>\n";
        if (ob_get_level()) ob_flush();
        flush();
    }

    // Jornada: catálogo cerrado
    $nombreJornada = normalizarJornada($jornada);
    $id_jornada = $jornadas[$nombreJornada] ?? null;
    $id_jornada_sql = ($id_jornada === null) ? "NULL" : "'{$id_jornada}'";
    if ($id_jornada === null) {
        $logMsg = addslashes("⚠ Jornada «{$nombreJornada}» aún no existe en el catálogo · {$id_sheet}: guardado sin jornada");
        echo "<script>tick($contador,$total,$insertados,$actualizados,$duplicados,$omitidos,'$logMsg','dup');</script>\n";
        if (ob_get_level()) ob_flush();
        flush();
    }

    // Modo todo: insertar/actualizar
    if ($modo === 'todo') {
        $sql = "INSERT INTO PRODUCCION_SELLADO
                    (id_sheet,fecha_sellado,id_maquina,id_operario,id_turno,id_jornada,
                    id_referencia,id_referencia_esp,id_color,paquetes_x70,paquetes_x90,paquetes_x98,
                    peso_hora1,peso_hora2,peso_hora3,peso_hora4,peso_hora5,obs_sellado,creado_en)
                VALUES
                    ('$id_sheet','$fecha','$id_maquina','$id_operario',$id_turno_sql,$id_jornada_sql,
                    $id_referencia_sql,$id_referencia_esp_sql,$id_color_sql,'$paq_x70','$paq_x90','$paq_x98',
                    $peso1, $peso2, $peso3, $peso4, $peso5,'$obs_sellado','$fecha')
                ON DUPLICATE KEY UPDATE
                    fecha_sellado      = VALUES(fecha_sellado),
                    id_maquina         = VALUES(id_maquina),
                    id_operario        = VALUES(id_operario),
                    id_turno           = VALUES(id_turno),
                    id_jornada         = VALUES(id_jornada),
                    id_referencia      = VALUES(id_referencia),
                    id_referencia_esp  = VALUES(id_referencia_esp),
                    id_color           = VALUES(id_color),
                    paquetes_x70    = VALUES(paquetes_x70),
                    paquetes_x90    = VALUES(paquetes_x90),
                    paquetes_x98    = VALUES(paquetes_x98),
                    peso_hora1      = VALUES(peso_hora1),
                    peso_hora2      = VALUES(peso_hora2),
                    peso_hora3      = VALUES(peso_hora3),
                    peso_hora4      = VALUES(peso_hora4),
                    peso_hora5      = VALUES(peso_hora5),
                    obs_sellado     = VALUES(obs_sellado)";
    // Modo nuevos: solo insertar
    } else {
        $sql = "INSERT IGNORE INTO PRODUCCION_SELLADO
                    (id_sheet,fecha_sellado,id_maquina,id_operario,id_turno,id_jornada,
                    id_referencia,id_referencia_esp,id_color,paquetes_x70,paquetes_x90,paquetes_x98,
                    peso_hora1,peso_hora2,peso_hora3,peso_hora4,peso_hora5,obs_sellado,creado_en)
                VALUES
                    ('$id_sheet','$fecha','$id_maquina','$id_operario',$id_turno_sql,$id_jornada_sql,
                    $id_referencia_sql,$id_referencia_esp_sql,$id_color_sql,'$paq_x70','$paq_x90','$paq_x98',
                    $peso1, $peso2, $peso3, $peso4, $peso5,'$obs_sellado','$fecha')";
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
    $eliminados = eliminarFilasAusentes($conexion, 'PRODUCCION_SELLADO', 'id_sheet', $idsEnSheet);
    if ($eliminados === null) {
        echo "<script>document.getElementById('msg').textContent += ' \u00b7 No se revisaron borrados (Sheet con muy pocas filas)';</script>\n";
        if (ob_get_level()) ob_flush(); flush();
        $eliminados = 0;
    }
}

// Mostrar contadores al final
finalizarImportacion($conexion,'sellado',$insertados,$actualizados,$duplicados,$omitidos,$total,$ultimo_id_sheet,$eliminados);
?>