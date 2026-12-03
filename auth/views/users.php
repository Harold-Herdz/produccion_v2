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

// Obtener todos los usuarios ordenados
$sql = "SELECT * FROM USUARIOS ORDER BY usuario";
$res = mysqli_query($conexion, $sql);
$usuarios = mysqli_fetch_all($res, MYSQLI_ASSOC);

// Permisos actuales de cada usuario (para precargar el overlay)
$permisosPorUsuario = [];
foreach($usuarios as $u){
    $permisosPorUsuario[$u['id_usuario']] = obtenerPermisosUsuario($conexion, $u['id_usuario'], $u['rol']);
}

// Importar header.php
include dirname(__DIR__, 2) . '/templates/header.php';
?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/users.css">

    <!-- Contenedor de Usuarios -->
    <div class="container">
        <!-- Título -->
        <h2 class="titulo-vista">Administración de Usuarios</h2>

        <!-- Botón para crear usuario -->
        <div class="acciones">
            <a class="btn" onclick="abrirModal('modalCrear')">
                + Crear Usuario
            </a>
        </div>

        <br>
        
        <!-- Tabla de usuarios -->
        <div id="containerHistorial">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <!-- Filas de usuarios -->
                <tbody>
                    <?php foreach($usuarios as $usuario){ ?>
                    <tr>
                        <td><?= $usuario['id_usuario'] ?></td>
                        <td><?= htmlspecialchars($usuario['usuario']) ?></td>
                        <td><?= ucfirst($usuario['rol']) ?></td>
                        <!-- Estado activo o inactivo -->
                        <td>
                        <?php if($usuario['estado']){ ?>
                            <span class="estado activo">Activo</span>
                        <?php } else { ?>
                            <span class="estado inactivo">Inactivo</span>
                        <?php } ?>
                        </td>
                         
                        <!-- Botón editar -->
                        <td>
                            <a class="btn"
                                onclick="abrirEditar(
                                    <?= $usuario['id_usuario'] ?>,
                                    '<?= htmlspecialchars($usuario['usuario']) ?>',
                                    '<?= $usuario['rol'] ?>',
                                    <?= $usuario['estado'] ?>
                                )"
                            >
                                Editar
                            </a>
                            <a class="btn"
                                onclick="abrirPermisos(
                                    <?= $usuario['id_usuario'] ?>,
                                    '<?= htmlspecialchars($usuario['usuario']) ?>'
                                )"
                            >
                                Permisos
                            </a>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

    </div>

<!-- Modal de Crear -->
<div class="overlay" id="modalCrear">
    <div class="modal">
        <!-- Título -->
        <h2 class="titulo-modal">Crear Usuario</h2>

        <!-- Formulario de creación -->
        <form action="<?= BASE_URL ?>/auth/controllers/saveUsers.php" method="POST">
            <!-- Campo usuario -->
            <label>Usuario</label>
            <input type="text" name="usuario" required>

            <!-- Campo contraseña -->
            <label>Contraseña</label>
            <input type="text" name="contrasena" required>

            <!-- Selector de rol -->
            <label>Rol</label>
            <select name="rol" required>
                <option value="operador">Operador</option>
                <option value="admin">Administrador</option>
            </select>

            <!-- Botones de acción -->
            <div class="accionesModal">
                <button class="btn" type="submit" onclick="cerrarModal('modalCrear')">
                    Guardar
                </button>

                <button class="btn" onclick="cerrarModal('modalCrear')">
                    Cancelar
                </button>
            </div>
        </form>

    </div>
</div>

<!-- Modal de Editar -->
<div class="overlay" id="modalEditar">
    <div class="modal">
        <!-- Título -->
        <h2 class="titulo-modal">Editar Usuario</h2>

        <!-- Formulario de edición -->
        <form action="<?= BASE_URL ?>/auth/controllers/updateUsers.php" method="POST">
            <!-- ID del usuario a actualizar -->    
            <input type="hidden" id="edit_id" name="id_usuario">

            <!-- Campo usuario -->
            <label>Usuario</label>
            <input type="text" id="edit_usuario" name="usuario"
                required>

            <!-- Campo contraseña (opcional) -->
            <label>Nueva Contraseña</label>
            <input type="text" id="edit_contrasena" name="contrasena" placeholder="Opcional">

            <!-- Selector de rol -->
            <label>Nuevo Rol</label>
            <select id="edit_rol" name="rol">
                <option value="operador">Operador</option>
                <option value="admin">Administrador</option>
            </select>

            <!-- Selector de estado -->
            <label>Estado</label>
            <select id="edit_estado" name="estado">
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
            </select>

            <!-- Botones de acción -->
            <div class="accionesModal">
                <button class="btn" type="submit" onclick="cerrarModal('modalEditar')">
                    Guardar
                </button>

                <button class="btn" onclick="cerrarModal('modalEditar')">
                    Cancelar
                </button>
            </div>
        </form>

    </div>
</div>

<!-- Modal de Permisos -->
<div class="overlay" id="modalPermisos">
    <div class="modal modal-permisos">
        <button type="button" class="btn-cerrar-modal" onclick="cerrarModal('modalPermisos')">X</button>
        <h2 class="titulo-modal">Permisos de <span id="perm_usuario_nombre"></span></h2>

        <form id="formPermisos" method="POST" action="<?= BASE_URL ?>/auth/controllers/savePermisos.php">
            <input type="hidden" id="perm_id_usuario" name="id_usuario">

            <div class="permisos-lista">
                <?php foreach(permisosEstructura() as $clave => $m){ ?>
                <div class="permisos-grupo" data-modulo="<?= $clave ?>">
                    <div class="permisos-fila general">
                        <span class="permisos-nombre"><?= htmlspecialchars($m['etiqueta']) ?></span>
                        <label class="perm-switch">
                            <input type="checkbox" class="perm-general">
                            <span class="perm-slider"></span>
                        </label>
                    </div>
                    <?php foreach($m['hijos'] as $hijo => $etiquetaHijo){ $claveCompleta = "{$clave}.{$hijo}"; ?>
                    <div class="permisos-fila hijo">
                        <span class="permisos-nombre"><?= htmlspecialchars($etiquetaHijo) ?></span>
                        <label class="perm-switch">
                            <input type="checkbox" class="perm-hijo" name="permisos[]" value="<?= $claveCompleta ?>">
                            <span class="perm-slider"></span>
                        </label>
                    </div>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>

            <div class="accionesModal">
                <button class="btn" type="submit">Guardar</button>
                <button type="button" class="btn btn-secundario" onclick="cerrarModal('modalPermisos')">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>window.PERMISOS_POR_USUARIO = <?= json_encode($permisosPorUsuario, JSON_FORCE_OBJECT) ?>;</script>
<script src="<?= BASE_URL ?>/auth/shared/auth.js"></script>

<?php include dirname(__DIR__, 2) . '/templates/footer.php'; ?>