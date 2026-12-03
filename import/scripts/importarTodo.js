// Importar todo
(function () {
    const BASE = window.BASE_URL;
    const modo = window.MODO_IMPORTAR || 'nuevos';
    const modulos = window.MODULOS_IMPORTABLES || [];
    const total = modulos.length;
    const lista = document.getElementById('moduloLista');
    const totales = { ok: 0, upd: 0, dup: 0, omit: 0, tot: 0, elim: 0 };
    let cancelado = false;
    let frameActual = null;

    // Cancelar la secuencia
    window.onCancelarImportacion = function () {
        cancelado = true;
        if (frameActual) { frameActual.src = 'about:blank'; frameActual.remove(); }
        volverAtras();
    };

    // Fila por módulo
    function fila(m) {
        const li = document.createElement('li');
        li.className = 'modulo-fila';
        li.dataset.clave = m.clave;
        li.innerHTML = '<span class="dot idle"></span>'
            + '<span class="modulo-nombre">' + m.etiqueta + '</span>'
            + '<span class="modulo-detalle">Pendiente</span>';
        lista.appendChild(li);
    }
    modulos.forEach(fila);

    // Leer resultado
    function leer(doc) {
        const dot = doc.getElementById('dot');
        if (dot && dot.className.indexOf('error') !== -1) {
            const msg = doc.getElementById('msg');
            return { ok: false, texto: msg ? msg.textContent : 'Error' };
        }
        const stats = doc.getElementById('stats');
        if (stats && stats.classList.contains('show')) {
            const n = id => {
                const el = doc.getElementById(id);
                return el ? Number(el.textContent.replace(/\./g, '')) || 0 : 0;
            };
            totales.ok   += n('s-ok');
            totales.upd  += n('s-upd');
            totales.dup  += n('s-dup');
            totales.omit += n('s-omit');
            totales.tot  += n('s-tot');
            totales.elim += n('s-elim');
            let texto = miles(n('s-ok')) + ' nuevos, ' + miles(n('s-upd')) + ' actualizados';
            if (n('s-omit') > 0) { texto += ', ' + miles(n('s-omit')) + ' omitidos'; }
            if (n('s-elim') > 0) { texto += ', ' + miles(n('s-elim')) + ' eliminados'; }
            return { ok: true, texto };
        }
        const msg = doc.getElementById('msg');
        return { ok: true, texto: msg ? msg.textContent : 'Sin novedades' };
    }

    // Barra general
    function actualizarBarra(avance, moduloActual) {
        const pct = Math.round((avance / total) * 100);
        document.getElementById('fill').style.width = pct + '%';
        document.getElementById('pct').textContent = pct;
        document.getElementById('counter').textContent = 'Módulo ' + moduloActual + ' / ' + total;
    }

    // Final: resumen de todos
    function finalizarTodo() {
        document.getElementById('msg').textContent = 'Importación completada exitosamente';
        document.getElementById('dot').className = 'dot done';
        document.getElementById('status-lbl').textContent = 'Completado';
        document.getElementById('s-ok').textContent   = miles(totales.ok);
        document.getElementById('s-upd').textContent  = miles(totales.upd);
        document.getElementById('s-dup').textContent  = miles(totales.dup);
        document.getElementById('s-omit').textContent = miles(totales.omit);
        document.getElementById('s-tot').textContent  = miles(totales.tot);
        const sElim = document.getElementById('s-elim');
        if (sElim) { sElim.textContent = miles(totales.elim); }
        document.getElementById('stats').classList.add('show');
        document.getElementById('btn-volver').hidden = false;
        document.getElementById('btn-cancelar').hidden = true;
    }

    function correr(i) {
        if (cancelado) { return; }
        if (i >= total) { finalizarTodo(); return; }
        const m = modulos[i];
        const li = document.querySelector('.modulo-fila[data-clave="' + m.clave + '"]');
        const dot = li.querySelector('.dot');
        const detalle = li.querySelector('.modulo-detalle');
        dot.className = 'dot';
        detalle.textContent = 'Importando…';
        document.getElementById('msg').textContent = 'Importando ' + m.etiqueta + '…';

        const frame = document.createElement('iframe');
        frame.style.cssText = 'position:absolute;width:0;height:0;border:0;opacity:0;';
        frame.src = BASE + '/import/controllers/imp_' + m.clave + '.php?modo=' + modo;
        frameActual = frame;

        // Avance del módulo
        function alAvisar(e) {
            if (e.source !== frame.contentWindow || !e.data || e.data.tipo !== 'import-progreso') { return; }
            const fraccion = (Number(e.data.pct) || 0) / 100;
            actualizarBarra(i + fraccion, i + 1);
            if (e.data.texto) { detalle.textContent = e.data.texto; }
        }
        window.addEventListener('message', alAvisar);

        frame.addEventListener('load', () => {
            window.removeEventListener('message', alAvisar);
            if (cancelado) { return; }
            let r;
            try { r = leer(frame.contentDocument); }
            catch (err) { r = { ok: false, texto: 'No se pudo leer el resultado' }; }
            dot.className = 'dot ' + (r.ok ? 'done' : 'error');
            detalle.textContent = r.texto;
            frame.remove();
            actualizarBarra(i + 1, i + 1);
            correr(i + 1);
        });
        document.body.appendChild(frame);
    }

    document.getElementById('dot').className = 'dot';
    document.getElementById('status-lbl').textContent = 'Procesando';
    actualizarBarra(0, 1);
    correr(0);
})();
