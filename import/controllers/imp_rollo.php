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
$ultimo_id_sheet = obtenerUltimoIdSheet($conexion, 'rollo');

// Fuente de datos
$url = "https://docs.google.com/spreadsheets/d/1LtibtaYF6GEsXE5Mxgq6uq8BR_ZEQ1idlqFUof5mgRo/export?format=csv&gid=46026898";
$titulo     = "Producción de Rollos";
$subtitulo  = "PRODUCCION_ROLLO";
$volver_url = BASE_URL . "/modules/rollo/views/dashboard.php";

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

$operarios      = cargarCatalogo($conexion, "OPERARIOS",   "nombre_operario",   "id_operario");
$maquinas       = cargarCatalogo($conexion, "MAQUINAS",    "nombre_maquina",    "id_maquina");
$referencias    = cargarCatalogo($conexion, "REFERENCIAS", "nombre_referencia", "id_referencia");
$referenciasEsp = cargarCatalogo($conexion, "REFERENCIAS_ESP", "nombre_referencia_esp", "id_referencia_esp");
$colores        = cargarCatalogo($conexion, "COLORES",     "nombre_color",      "id_color");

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
    $operario    = limpiarNombre($data[2]);
    $maquina     = limpiarNombre($data[3]);
    $referencia  = limpiarNombre($data[4]);
    $color       = limpiarNombre($data[5]);
    $peso_rollo  = convertirNumero($data[6]);
    $peso_retal  = convertirNumero($data[7]);

    // Máquina: catálogo cerrado, si no coincide se omite la fila
    $id_maquina = idCatalogoCerrado($maquinas, $maquina);
    if ($id_maquina === null) {
        avisarFilaOmitida($contador, $total, $insertados, $actualizados, $duplicados, $omitidos, $id_sheet, "máquina «{$maquina}» no existe en el catálogo");
        continue;
    }

    // Operario y color: pendientes de revisión si son nuevos
    $id_operario = idCatalogoPendienteImport($conexion, $operarios, "OPERARIOS", "nombre_operario", $operario, 'nuevo operario', 'rollo');
    $id_color    = idCatalogoPendienteImport($conexion, $colores,   "COLORES",   "nombre_color",    $color,    'nuevo color',    'rollo');

    // Referencia: catálogo cerrado (REFERENCIAS). Si el texto no coincide con
    // una ya existente, SIEMPRE se resuelve/crea en REFERENCIAS_ESP, nunca aquí.
    $id_referencia = $referencias[$referencia] ?? null;
    $id_referencia_esp = null;
    if ($id_referencia === null && trim((string) $referencia) !== '') {
        $id_referencia_esp = idCatalogoPendienteImport($conexion, $referenciasEsp, "REFERENCIAS_ESP", "nombre_referencia_esp", $referencia, 'nueva referencia especial', 'rollo');
    }
    $id_referencia_sql     = ($id_referencia === null) ? "NULL" : "'{$id_referencia}'";
    $id_referencia_esp_sql = ($id_referencia_esp === null) ? "NULL" : "'{$id_referencia_esp}'";

    // Modo todo: insertar/actualizar
    if ($modo === 'todo') {
        $sql = "INSERT INTO PRODUCCION_ROLLO
                    (id_sheet,fecha_rollo,id_operario,id_maquina,
                    id_referencia,id_referencia_esp,id_color,peso_rollo,peso_retal,creado_en)
                VALUES
                    ('$id_sheet','$fecha','$id_operario','$id_maquina',
                    $id_referencia_sql,$id_referencia_esp_sql,'$id_color','$peso_rollo','$peso_retal','$fecha')
                ON DUPLICATE KEY UPDATE
                    fecha_rollo       = VALUES(fecha_rollo),
                    id_operario       = VALUES(id_operario),
                    id_maquina        = VALUES(id_maquina),
                    id_referencia     = VALUES(id_referencia),
                    id_referencia_esp = VALUES(id_referencia_esp),
                    id_color          = VALUES(id_color),
                    peso_rollo        = VALUES(peso_rollo),
                    peso_retal        = VALUES(peso_retal)";
    // Modo nuevos: solo insertar
    } else {
        $sql = "INSERT IGNORE INTO PRODUCCION_ROLLO
                    (id_sheet,fecha_rollo,id_operario,id_maquina,
                    id_referencia,id_referencia_esp,id_color,peso_rollo,peso_retal,creado_en)
                VALUES
                    ('$id_sheet','$fecha','$id_operario','$id_maquina',
                    $id_referencia_sql,$id_referencia_esp_sql,'$id_color','$peso_rollo','$peso_retal','$fecha')";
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
    $eliminados = eliminarFilasAusentes($conexion, 'PRODUCCION_ROLLO', 'id_sheet', $idsEnSheet);
    if ($eliminados === null) {
        echo "<script>document.getElementById('msg').textContent += ' \u00b7 No se revisaron borrados (Sheet con muy pocas filas)';</script>\n";
        if (ob_get_level()) ob_flush(); flush();
        $eliminados = 0;
    }
}

// Mostrar contadores al final
finalizarImportacion($conexion,'rollo',$insertados,$actualizados,$duplicados,$omitidos,$total,$ultimo_id_sheet,$eliminados);
?>