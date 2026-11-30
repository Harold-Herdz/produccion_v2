// Importar todo
(function () {
    const panel = document.getElementById("homePanel");
    if (!panel) return;
    const BASE = panel.dataset.base;

    // Confirmación
    window.itElegirModo = function (m) {
        const mensaje = (m === "nuevos")
            ? "Se traerán los registros nuevos de los 6 módulos."
            : "Se reimportarán todos los registros de los 6 módulos.";
        mostrarConfirmacion(mensaje, { titulo: "Confirmar importación" }).then(ok => {
            if (ok) { window.location.href = BASE + "/import/views/importarTodo.php?modo=" + m; }
        });
    };
})();
