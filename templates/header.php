<?php
// Importar config.php
require_once dirname(__DIR__) . '/includes/config.php';

// ¿Tiene este permiso?
function tienePermiso($clave){
    return !empty($_SESSION['permisos'][$clave]);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8" name="viewport" content="width=device-width, initial-scale=1.0">
<title>Control Producción</title>
    <!-- Ícono y estilos -->
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/logo.png">    
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dialog.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/selectBuscable.css">
    <?php if($_SESSION['rol'] == 'admin'){ ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/notifications.css">
    <?php } ?>

    <script src="<?= BASE_URL ?>/assets/js/keepScroll.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/dialog.js?v=<?= filemtime(dirname(__DIR__) . '/assets/js/dialog.js') ?>"></script>
    <script src="<?= BASE_URL ?>/assets/js/selectBuscable.js"></script>

</head>

<body>
    <!-- Barra de navegación -->
    <div class="navbar">

        <!-- Logo -->
        <div class="navbar-logo">
            <a href="<?= BASE_URL ?>/index.php">
                <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="Logo Plastypetco">
            </a>
            <!-- Botón de menú rápido -->
            <button class="menu-toggle" onclick="toggleMenu()" aria-label="Abrir menú">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>

        <!-- Título -->
        <h1>Control Producción</h1>

        <!-- Rol -->
        <div class="rol">
            <?php if($_SESSION['rol'] == 'admin'){ ?>
            <!-- Campanita de notificaciones -->
            <div class="campana-wrap">
                <button type="button" id="campanaBtn" class="campana-btn" data-url="<?= BASE_URL ?>/modules/catalogs/controllers/pendientesController.php" aria-label="Notificaciones">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    <span id="campanaBadge" class="campana-badge" hidden>0</span>
                </button>
                <div id="campanaPanel" class="campana-panel" hidden>
                    <div class="campana-panel-header">
                        <span>Notificaciones</span>
                        <button type="button" onclick="document.getElementById('campanaPanel').hidden = true;">&times;</button>
                    </div>
                    <div id="campanaPanelBody" class="campana-panel-body"></div>
                </div>
            </div>
            <?php } ?>
            <a href="<?php
                    echo ($_SESSION['rol'] == 'admin')
                        ? BASE_URL . '/auth/views/users.php'
                        : '';
                ?>"><h2><?php echo htmlspecialchars($_SESSION['usuario'] ?? '') ?></h2>
            </a>
        </div>

    </div>

    <?php if($_SESSION['rol'] == 'admin'){ ?>
    <script src="<?= BASE_URL ?>/assets/js/notifications.js"></script>
    <?php } ?>

    <!-- Menú lateral de acceso rápido -->
    <nav id="sideMenu" class="side-menu">
        <div class="side-menu-content">

            <!-- Inicio: para todos -->
            <div class="side-menu-module">
                <a class="side-menu-inicio" href="<?= BASE_URL ?>/index.php">Inicio</a>
            </div>

            <?php if(tienePermiso('catalogos.maestros') || tienePermiso('catalogos.relaciones')){ ?>
            <!-- Módulo Catálogos -->
            <div class="side-menu-module">
                <span class="side-menu-module-name">Catálogos</span>
                <?php if(tienePermiso('catalogos.maestros')){ ?>
                    <a href="<?= BASE_URL ?>/modules/catalogs/views/catalogs.php">Maestros</a>
                <?php } ?>
                <?php if(tienePermiso('catalogos.relaciones')){ ?>
                    <a href="<?= BASE_URL ?>/modules/catalogs/views/relations.php">Relaciones</a>
                <?php } ?>
            </div>
            <?php } ?>

            <p class="side-menu-title">Módulos</p>

            <?php if(tienePermiso('sellado.panel') || tienePermiso('sellado.planilla') || tienePermiso('sellado.historial')){ ?>
            <!-- Modulo Sellado -->
            <div class="side-menu-module">
                <span class="side-menu-module-name">Sellado</span>
                <?php if(tienePermiso('sellado.panel')){ ?>
                    <a href="<?= BASE_URL ?>/modules/sellado/views/dashboard.php">Panel</a>
                <?php } ?>
                <?php if(tienePermiso('sellado.planilla')){ ?>
                    <a href="<?= BASE_URL ?>/modules/sellado/views/register.php">Planilla</a>
                <?php } ?>
                <?php if(tienePermiso('sellado.historial')){ ?>
                    <a href="<?= BASE_URL ?>/modules/sellado/views/history.php">Historial</a>
                <?php } ?>
            </div>
            <?php } ?>

            <?php if(tienePermiso('rollo.panel') || tienePermiso('rollo.formulario') || tienePermiso('rollo.historial')){ ?>
            <!-- Modulo Rollos -->
            <div class="side-menu-module">
                <span class="side-menu-module-name">Rollos</span>
                <?php if(tienePermiso('rollo.panel')){ ?>
                    <a href="<?= BASE_URL ?>/modules/rollo/views/dashboard.php">Panel</a>
                <?php } ?>
                <?php if(tienePermiso('rollo.formulario')){ ?>
                    <a href="<?= BASE_URL ?>/modules/rollo/views/register.php">Formulario</a>
                <?php } ?>
                <?php if(tienePermiso('rollo.historial')){ ?>
                    <a href="<?= BASE_URL ?>/modules/rollo/views/history.php">Historial</a>
                <?php } ?>
            </div>
            <?php } ?>

            <?php if(tienePermiso('plana.panel') || tienePermiso('plana.formulario') || tienePermiso('plana.historial')){ ?>
            <!-- Modulo Máquina Plana -->
            <div class="side-menu-module">
                <span class="side-menu-module-name">Máquina Plana</span>
                <?php if(tienePermiso('plana.panel')){ ?>
                    <a href="<?= BASE_URL ?>/modules/plana/views/dashboard.php">Panel</a>
                <?php } ?>
                <?php if(tienePermiso('plana.formulario')){ ?>
                    <a href="<?= BASE_URL ?>/modules/plana/views/register.php">Formulario</a>
                <?php } ?>
                <?php if(tienePermiso('plana.historial')){ ?>
                    <a href="<?= BASE_URL ?>/modules/plana/views/history.php">Historial</a>
                <?php } ?>
            </div>
            <?php } ?>

            <?php if(tienePermiso('extrusion.panel') || tienePermiso('extrusion.planilla') || tienePermiso('extrusion.historial')){ ?>
            <!-- Modulo Extrusión -->
            <div class="side-menu-module">
                <span class="side-menu-module-name">Extrusión</span>
                <?php if(tienePermiso('extrusion.panel')){ ?>
                    <a href="<?= BASE_URL ?>/modules/extrusion/views/dashboard.php">Panel</a>
                <?php } ?>
                <?php if(tienePermiso('extrusion.planilla')){ ?>
                    <a href="<?= BASE_URL ?>/modules/extrusion/views/register.php">Planilla</a>
                <?php } ?>
                <?php if(tienePermiso('extrusion.historial')){ ?>
                    <a href="<?= BASE_URL ?>/modules/extrusion/views/history.php">Historial</a>
                <?php } ?>
            </div>
            <?php } ?>

            <?php if(tienePermiso('peletizado.panel') || tienePermiso('peletizado.planilla') || tienePermiso('peletizado.historial')){ ?>
            <!-- Modulo Peletizado -->
            <div class="side-menu-module">
                <span class="side-menu-module-name">Peletizado</span>
                <?php if(tienePermiso('peletizado.panel')){ ?>
                    <a href="<?= BASE_URL ?>/modules/peletizado/views/dashboard.php">Panel</a>
                <?php } ?>
                <?php if(tienePermiso('peletizado.planilla')){ ?>
                    <a href="<?= BASE_URL ?>/modules/peletizado/views/register.php">Planilla</a>
                <?php } ?>
                <?php if(tienePermiso('peletizado.historial')){ ?>
                    <a href="<?= BASE_URL ?>/modules/peletizado/views/history.php">Historial</a>
                <?php } ?>
            </div>
            <?php } ?>

            <?php if(tienePermiso('mezclas.panel') || tienePermiso('mezclas.planilla') || tienePermiso('mezclas.historial')){ ?>
            <p class="side-menu-title">Mezclas</p>

            <!-- Modulo Mezclas -->
            <div class="side-menu-module">
                <span class="side-menu-module-name">Mezclas</span>
                <?php if(tienePermiso('mezclas.panel')){ ?>
                    <a href="<?= BASE_URL ?>/modules/mezclas/views/dashboard.php">Panel</a>
                <?php } ?>
                <?php if(tienePermiso('mezclas.planilla')){ ?>
                    <a href="<?= BASE_URL ?>/modules/mezclas/views/register.php">Planilla</a>
                <?php } ?>
                <?php if(tienePermiso('mezclas.historial')){ ?>
                    <a href="<?= BASE_URL ?>/modules/mezclas/views/history.php">Historial</a>
                <?php } ?>
            </div>
            <?php } ?>
        </div>

        <div class="side-menu-bottom">
            <!-- Botón de cerrar sesión -->
            <div class="cerrar-sesion">
                <a id="btnCerrar" href="<?= BASE_URL ?>/auth/controllers/logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <script>
        function toggleMenu() {
            document.getElementById('sideMenu').classList.toggle('open');
            document.body.classList.toggle('menu-open');
        }

        // Mantiene el scroll del menú lateral al navegar a otro módulo
        (function () {
            var CLAVE = 'scrollSideMenu';
            var cont = document.querySelector('#sideMenu .side-menu-content');
            if (!cont) return;
            try {
                var y = sessionStorage.getItem(CLAVE);
                if (y !== null) cont.scrollTop = parseInt(y, 10) || 0;
            } catch (e) { /* almacenamiento bloqueado: se ignora */ }
            cont.addEventListener('scroll', function () {
                try { sessionStorage.setItem(CLAVE, cont.scrollTop); } catch (e) { /* ignorado */ }
            });
        })();
    </script>

    <?php if($_SESSION['rol'] == 'admin'){ ?>

<?php } ?>

<!-- Contenido principal -->
<div class="contenido">