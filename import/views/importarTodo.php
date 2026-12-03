<?php
/** @var array $modulosImportables */

// Restringir acceso solo a administradores
$soloAdmin = true;
require_once dirname(__DIR__, 2) . '/auth/authMiddleware.php';
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/modules/home/models/homeModel.php';

$modo = ($_GET['modo'] ?? '') === 'todo' ? 'todo' : 'nuevos';

$modulosImportables = [];
foreach (homeModulos() as $clave => $m) {
    if (isset(homeHojas()[$clave])) {
        $modulosImportables[] = ['clave' => $clave, 'etiqueta' => $m['etiqueta']];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Importando Todo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/import.css?v=<?= filemtime(dirname(__DIR__, 2) . '/assets/css/import.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dialog.css">

</head>
<body>
    <div class="wrapper">

        <div class="top">
            <div>
                <h1>Importar Todo</h1>
                <p>Google Sheets &rarr; MySQL &middot; 6 módulos</p>
            </div>
        </div>

        <div class="card">

            <div class="status-row">
                <span class="dot idle" id="dot"></span>
                <span id="status-lbl">Iniciando</span>
            </div>

            <div id="msg">Preparando importación…</div>

            <div class="track">
                <div id="fill"></div>
            </div>

            <div class="num-row">
                <div class="pct-wrap">
                    <span id="pct">0</span><span class="sign">%</span>
                </div>
                <span id="counter">Módulo 0 / <?= count($modulosImportables) ?></span>
            </div>

            <!-- Progreso por módulo -->
            <ul id="moduloLista" class="modulo-lista"></ul>

            <!-- Resumen de los 6 módulos -->
            <div id="stats">
                <div class="st ok">
                    <div class="v" id="s-ok">0</div>
                    <div class="l">Insertados</div>
                </div>
                <div class="st upd">
                    <div class="v" id="s-upd">0</div>
                    <div class="l">Actualizados</div>
                </div>
                <div class="st dup">
                    <div class="v" id="s-dup">0</div>
                    <div class="l">Duplicados</div>
                </div>
                <div class="st omit">
                    <div class="v" id="s-omit">0</div>
                    <div class="l">Omitidos</div>
                </div>
                <?php if ($modo === 'todo'): ?>
                <div class="st elim">
                    <div class="v" id="s-elim">0</div>
                    <div class="l">Eliminados</div>
                </div>
                <?php endif; ?>
                <div class="st tot">
                    <div class="v" id="s-tot">0</div>
                    <div class="l">Total</div>
                </div>
            </div>

        </div>

    </div>

<button id="btn-cancelar" type="button" onclick="confirmarCancelar()">Cancelar</button>
<a id="btn-volver" hidden href="#" onclick="volverAtras(); return false;">← Volver</a>

<script>window.VOLVER_URL = '<?= BASE_URL ?>/index.php';</script>
<script>window.BASE_URL = '<?= BASE_URL ?>';</script>
<script>window.MODULOS_IMPORTABLES = <?= json_encode($modulosImportables, JSON_UNESCAPED_UNICODE) ?>;</script>
<script>window.MODO_IMPORTAR = '<?= $modo ?>';</script>
<script src="<?= BASE_URL ?>/assets/js/dialog.js"></script>
<script src="<?= BASE_URL ?>/import/scripts/import.js?v=<?= filemtime(dirname(__DIR__) . '/scripts/import.js') ?>"></script>
<script src="<?= BASE_URL ?>/import/scripts/importarTodo.js?v=<?= filemtime(dirname(__DIR__) . '/scripts/importarTodo.js') ?>"></script>
</body>
</html>
