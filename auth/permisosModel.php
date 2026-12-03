<?php
// Modelo de permisos por usuario

// Estructura de módulos
function permisosEstructura(){
    return [
        'catalogos'  => ['etiqueta' => 'Catálogos',      'hijos' => ['maestros' => 'Maestros', 'relaciones' => 'Relaciones']],
        'sellado'    => ['etiqueta' => 'Sellado',        'hijos' => ['panel' => 'Panel', 'planilla' => 'Planilla', 'historial' => 'Historial']],
        'rollo'      => ['etiqueta' => 'Rollos',         'hijos' => ['panel' => 'Panel', 'formulario' => 'Formulario', 'historial' => 'Historial']],
        'plana'      => ['etiqueta' => 'Máquina Plana',  'hijos' => ['panel' => 'Panel', 'formulario' => 'Formulario', 'historial' => 'Historial']],
        'extrusion'  => ['etiqueta' => 'Extrusión',      'hijos' => ['panel' => 'Panel', 'planilla' => 'Planilla', 'historial' => 'Historial']],
        'peletizado' => ['etiqueta' => 'Peletizado',     'hijos' => ['panel' => 'Panel', 'planilla' => 'Planilla', 'historial' => 'Historial']],
        'mezclas'    => ['etiqueta' => 'Mezclas',        'hijos' => ['panel' => 'Panel', 'planilla' => 'Planilla', 'historial' => 'Historial']],
    ];
}

// Claves hijo
function permisosClaves(){
    $claves = [];
    foreach(permisosEstructura() as $modulo => $m){
        foreach($m['hijos'] as $hijo => $et){
            $claves[] = "{$modulo}.{$hijo}";
        }
    }
    return $claves;
}

// Plantilla por rol
function permisosPlantillaPorRol($rol){
    $marcados = [];
    foreach(permisosEstructura() as $modulo => $m){
        foreach($m['hijos'] as $hijo => $et){
            $clave = "{$modulo}.{$hijo}";
            if($rol === 'admin'){
                $marcados[$clave] = true;
            } else {
                // Plantilla operador
                $marcados[$clave] = in_array($hijo, ['planilla', 'formulario', 'historial'], true) && $modulo !== 'catalogos';
            }
        }
    }
    return $marcados;
}

// Permisos del usuario
function obtenerPermisosUsuario($conexion, $idUsuario, $rolPorDefecto = 'operador'){
    $stmt = $conexion->prepare("SELECT clave_permiso, habilitado FROM USUARIO_PERMISOS WHERE id_usuario = ?");
    $stmt->bind_param('i', $idUsuario);
    $stmt->execute();
    $res = $stmt->get_result();

    $marcados = [];
    while($fila = $res->fetch_assoc()){
        $marcados[$fila['clave_permiso']] = (bool) $fila['habilitado'];
    }
    if(empty($marcados)){
        // Primera vez: sembrar
        $marcados = permisosPlantillaPorRol($rolPorDefecto);
        guardarPermisosUsuario($conexion, $idUsuario, array_keys(array_filter($marcados)));
    }
    return $marcados;
}

// Guardar permisos
function guardarPermisosUsuario($conexion, $idUsuario, array $clavesMarcadas){
    $conexion->begin_transaction();
    $del = $conexion->prepare("DELETE FROM USUARIO_PERMISOS WHERE id_usuario = ?");
    $del->bind_param('i', $idUsuario);
    $del->execute();

    $ins = $conexion->prepare("INSERT INTO USUARIO_PERMISOS (id_usuario, clave_permiso, habilitado) VALUES (?, ?, ?)");
    foreach(permisosClaves() as $clave){
        $habilitado = in_array($clave, $clavesMarcadas, true) ? 1 : 0;
        $ins->bind_param('isi', $idUsuario, $clave, $habilitado);
        $ins->execute();
    }
    $conexion->commit();
}

// Sembrar por defecto
function sembrarPermisosUsuario($conexion, $idUsuario, $rol){
    $plantilla = permisosPlantillaPorRol($rol);
    guardarPermisosUsuario($conexion, $idUsuario, array_keys(array_filter($plantilla)));
}
