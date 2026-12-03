// Abrir modal por ID
function abrirModal(idModal){
    document.getElementById(idModal).style.display = "flex";
}
// Cerrar modal por ID
function cerrarModal(idModal){
    document.getElementById(idModal).style.display = "none";
}
// Cerrar modal de Editar
function abrirEditar(
    id,
    usuario,
    rol,
    estado
){

    document.getElementById("edit_id").value = id;

    document.getElementById("edit_usuario").value = usuario;

    document.getElementById("edit_rol").value = rol;

    document.getElementById("edit_estado").value = estado;

    document.getElementById("edit_contrasena").value = "";

    abrirModal("modalEditar");
}

// Abrir modal de Permisos
function abrirPermisos(id, nombre){
    document.getElementById("perm_id_usuario").value = id;
    document.getElementById("perm_usuario_nombre").textContent = nombre;

    const datos = (window.PERMISOS_POR_USUARIO || {})[id] || {};
    document.querySelectorAll("#formPermisos .perm-hijo").forEach(function(input){
        input.checked = !!datos[input.value];
    });
    actualizarGeneralesPermisos();

    abrirModal("modalPermisos");
}

// General: encendido si algún hijo está encendido
function actualizarGeneralesPermisos(){
    document.querySelectorAll(".permisos-grupo").forEach(function(grupo){
        const general = grupo.querySelector(".perm-general");
        let algunoEncendido = false;
        grupo.querySelectorAll(".perm-hijo").forEach(function(h){ if(h.checked){ algunoEncendido = true; } });
        general.checked = algunoEncendido;
    });
}

// Cambios en los interruptores de permisos
document.addEventListener("change", function(e){
    if(e.target.classList.contains("perm-hijo")){
        actualizarGeneralesPermisos();
    }
    if(e.target.classList.contains("perm-general")){
        const grupo = e.target.closest(".permisos-grupo");
        grupo.querySelectorAll(".perm-hijo").forEach(function(h){ h.checked = e.target.checked; });
    }
});