/* Panel Zafiro: botones de las pantallas y lectura de PDF en el navegador. */
(function () {
  'use strict';

  const sinTildes = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  const precioVenta = (c) => (c <= 500000 ? c + 30000 : c <= 1000000 ? c + 50000 : c + 100000);

  function descartar(tr, si) {
    tr.dataset.descartado = si ? '1' : '';
    tr.style.opacity = si ? '.45' : '';
    const b = tr.querySelector('[data-descartar]');
    if (b) b.textContent = si ? 'Descartado ✓ (deshacer)' : 'Descartar';
    const c = tr.querySelector('.zp-marca-fila');
    if (c && si) c.checked = false;
  }

  // Barra de abajo en Precios: qué va a pasar al darle "Subir a la página"
  function resumen() {
    const r = document.getElementById('zp-resumen');
    if (!r) return;
    let subir = 0, escoger = 0, desc = 0;
    document.querySelectorAll('#zp-tabla-precios tbody tr').forEach((tr) => {
      if (tr.dataset.descartado === '1') { desc++; return; }
      const c = tr.querySelector('.zp-marca-fila');
      const sel = tr.querySelector('.zp-opcion');
      const busc = tr.querySelector('.zp-buscar-prod');
      const id = busc && busc.dataset.id ? busc.dataset.id : (sel ? sel.value : '');
      if (c && c.checked) { if (id && id !== '0') subir++; else escoger++; }
    });
    r.textContent = subir + (subir === 1 ? ' precio listo' : ' precios listos') + ' para subir'
      + (desc ? ' · ' + desc + ' para descartar' : '')
      + (escoger ? ' · ' + escoger + ' marcados sin escoger producto' : '');
  }
  document.addEventListener('DOMContentLoaded', resumen);
  setTimeout(resumen, 0);

  document.addEventListener('click', (e) => {
    const t = e.target;
    if (t.matches('[data-quitar]')) {
      const filas = document.querySelectorAll('#zp-listas .zp-proveedor');
      if (filas.length > 1) t.closest('.zp-proveedor').remove();
    }
    if (t.matches('[data-agregar-lista]')) {
      const nueva = document.getElementById('zp-molde').content.cloneNode(true);
      document.getElementById('zp-listas').appendChild(nueva);
      document.querySelector('#zp-listas .zp-proveedor:last-child input').focus();
    }
    if (t.matches('[data-otro-tam]')) {
      const base = document.querySelector('.zp-tam');
      const f = base.cloneNode(true);
      f.querySelectorAll('input').forEach((i) => (i.value = ''));
      document.getElementById('zp-tamanos').appendChild(f);
      f.querySelector('input').focus();
    }
    if (t.matches('[data-quitar-tam]') && document.querySelectorAll('.zp-tam').length > 1) {
      t.closest('.zp-tam').remove();
    }
    if (t.matches('.zp-foto')) {
      const v = document.createElement('div');
      v.className = 'zp-visor';
      v.innerHTML = '<img alt=""><p></p>';
      v.querySelector('img').src = t.dataset.grande || t.src;
      v.querySelector('p').textContent = t.alt + ' · toca para cerrar';
      v.addEventListener('click', () => v.remove());
      document.body.appendChild(v);
    }
    if (t.matches('[data-ver-nivel]')) {
      e.preventDefault();
      const nivel = t.dataset.verNivel;
      t.parentElement.querySelectorAll('a').forEach((a) => a.classList.toggle('activo', a === t));
      document.querySelectorAll('#zp-tabla-precios tbody tr').forEach((tr) => {
        tr.style.display = tr.dataset.nivel === nivel ? '' : 'none';
      });
      const todo = document.querySelector('#zp-tabla-precios [data-marcar-todo]');
      if (todo) todo.checked = false;
      const nota = document.querySelector('.zp-nota-nada');
      if (nota) nota.style.display = nivel === 'nada' ? '' : 'none';
    }
    if (t.matches('[data-descartar]')) {
      descartar(t.closest('tr'), t.closest('tr').dataset.descartado !== '1');
      resumen();
    }
    if (t.matches('[data-descartar-todos]')) {
      document.querySelectorAll('#zp-tabla-precios tbody tr[data-nivel="nada"]').forEach((tr) => {
        if (tr.style.display !== 'none') descartar(tr, true);
      });
      resumen();
    }
    if (t.matches('[data-marcar-todo]')) {
      document.querySelectorAll('.zp-marca-fila').forEach((c) => {
        if (c.closest('tr').style.display !== 'none') c.checked = t.checked;
      });
    }
  });

  // Buscador en "Para revisar": muestra productos de la página y al tocar uno lo escoge
  let buscarTimer = null;
  document.addEventListener('input', (e) => {
    const t = e.target;
    if (t.matches('.zp-buscar-prod') && t.closest('#zp-tabla-precios')) {
      clearTimeout(buscarTimer);
      const caja = document.querySelector('.zp-resultados[data-i="' + t.dataset.i + '"]');
      buscarTimer = setTimeout(async () => {
        if (t.value.trim().length < 3) { caja.innerHTML = ''; return; }
        const r = await fetch(ZP.post + '?action=zp_buscar&q=' + encodeURIComponent(t.value), { credentials: 'same-origin' });
        const lista = await r.json();
        caja.innerHTML = lista.length ? '' : '<div class="zp-peque">No encontré nada.</div>';
        lista.forEach((p) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'zp-resultado';
          b.textContent = p.texto;
          b.onclick = () => {
            const sel = document.querySelector('.zp-opcion[data-i="' + t.dataset.i + '"]');
            let op = [...sel.options].find((o) => o.value === String(p.id));
            if (!op) {
              op = new Option(p.texto, p.id);
              op.dataset.img = p.img;
              op.dataset.agotado = p.agotado ? '1' : '0';
              sel.add(op, sel.options[sel.options.length - 1]);
            }
            sel.value = String(p.id);
            sel.dispatchEvent(new Event('change', { bubbles: true }));
            caja.innerHTML = '';
            t.value = '';
          };
          caja.appendChild(b);
        });
      }, 300);
      return;
    }
    if (t.matches('[data-filtrar]')) {
      const q = sinTildes(t.value);
      document.querySelectorAll(t.dataset.filtrar + ' tbody tr').forEach((tr) => {
        tr.style.display = sinTildes(tr.textContent).includes(q) ? '' : 'none';
      });
    }
    if (t.matches('[data-sugerir]')) {
      const c = parseInt(t.value.replace(/\D/g, ''), 10);
      const p = t.closest('.zp-tam').querySelector('[name="precio[]"]');
      if (c) p.value = precioVenta(c);
    }
  });

  // Aviso pequeño que desaparece solo
  function aviso(texto, error) {
    const d = document.createElement('div');
    d.className = 'zp-toast' + (error ? ' error' : '');
    d.textContent = texto;
    document.body.appendChild(d);
    setTimeout(() => d.remove(), 3500);
  }

  // Formularios que guardan sin recargar (Productos y Agotados)
  document.addEventListener('submit', async (e) => {
    const f = e.target;
    if (!f.matches('[data-ajax]')) return;
    e.preventDefault();
    const boton = e.submitter;
    if (boton && boton.dataset.confirmar && !confirm(boton.dataset.confirmar)) return;
    const fd = new FormData(f);
    if (boton && boton.name) fd.set(boton.name, boton.value);
    fd.set('zp_ajax', '1');
    if (boton) boton.disabled = true;
    try {
      // getAttribute: f.action devuelve el campo oculto llamado "action", no la dirección
      const r = await fetch(f.getAttribute('action'), { method: 'POST', body: fd, credentials: 'same-origin' });
      const res = await r.json();
      const avisos = res.avisos || [];
      const error = avisos.some((a) => a[0] === 'error');
      avisos.forEach((a) => aviso(a[1], a[0] === 'error'));
      if (!error) despues(f, boton, fd);
    } catch (err) {
      aviso('No se pudo guardar. Revisen la conexión.', true);
    } finally {
      if (boton) boton.disabled = false;
    }
  });

  function despues(f, boton, fd) {
    const tipo = f.dataset.ajax;
    if (tipo === 'stock' && boton) {
      const [id, que] = boton.value.split(':');
      if (que === 'precio') return;
      const td = boton.closest('td');
      const agotado = que === 'agotado';
      td.querySelector('.zp-chip').className = 'zp-chip ' + (agotado ? 'rojo' : 'verde');
      td.querySelector('.zp-chip').textContent = agotado ? 'Agotado' : 'Disponible';
      boton.value = id + (agotado ? ':disponible' : ':agotado');
      boton.textContent = agotado ? 'Marcar disponible' : 'Marcar agotado';
    }
    if (tipo === 'agotado' && boton && boton.value === 'llego') {
      const tr = document.querySelector('[form="' + f.id + '"]').closest('tr');
      if (tr) tr.remove();
    }
    if (tipo === 'pedido') {
      const caja = f.closest('.zp-pedido');
      const activa = document.querySelector('.zp-pestanas a.activo');
      if (!activa) { setTimeout(() => location.reload(), 900); return; } // buscando: se recarga para ver la etapa nueva
      const sumar = (etapa, n) => document.querySelectorAll('[data-cuenta="' + etapa + '"]').forEach((s) => {
        s.textContent = Math.max(0, Number(s.textContent) + n);
        if (s.classList.contains('zp-globo')) s.style.display = s.textContent === '0' ? 'none' : '';
      });
      sumar(caja.dataset.etapa, -1);
      sumar(boton.value, 1);
      caja.remove();
    }
    if (tipo === 'agregar') {
      f.reset();
    }
  }

  // Precios: manda lo elegido en un solo campo
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.matches('[data-cambios]')) {
      const cambios = [];
      let sinEscoger = 0;
      let subir = 0;
      f.querySelectorAll('.zp-marca-fila').forEach((c) => {
        const i = c.dataset.i;
        if (c.closest('tr').dataset.descartado === '1') {
          cambios.push({ i: Number(i), id: 0, precio: '', subir: false });
          return;
        }
        const sel = f.querySelector('.zp-opcion[data-i="' + i + '"]');
        const busc = f.querySelector('.zp-buscar-prod[data-i="' + i + '"]');
        const p = f.querySelector('.zp-precio[data-i="' + i + '"]');
        const id = busc && busc.dataset.id ? busc.dataset.id : (sel ? sel.value : '');
        if (c.checked && id === '') {
          sinEscoger++;
          return;
        }
        const sube = c.checked && id !== '' && id !== '0';
        const confirmo = id !== '' && (!sel || id !== sel.dataset.original); // escogieron o cambiaron el producto
        if (sube || confirmo) {
          cambios.push({ i: Number(i), id: Number(id), precio: p ? p.value : '', subir: sube });
          if (sube) subir++;
        }
      });
      if (sinEscoger) {
        e.preventDefault();
        alert('Hay ' + sinEscoger + ' renglones marcados en "Para revisar" sin escoger el producto. Escojan cuál es o desmárquenlos.');
        return;
      }
      if (!cambios.length) {
        e.preventDefault();
        alert('Marquen al menos un precio para subir o descarten algo.');
        return;
      }
      const recordar = cambios.length - subir;
      if (!confirm('Se van a subir ' + subir + ' precios a la página' + (recordar ? ' y a guardar ' + recordar + ' decisiones (productos escogidos o descartados)' : '') + '. ¿Continuar?')) {
        e.preventDefault();
        return;
      }
      f.querySelector('[name="cambios_json"]').value = JSON.stringify(cambios);
    }
    if (f.matches('[data-pdf]') && f.dataset.leyendo === '1') {
      e.preventDefault();
      alert('Espera un momento: todavía estoy leyendo el PDF o las fotos.');
    }
  });

  // PDF: el texto se saca aquí en el navegador y viaja junto con el archivo
  let pdfjs = null;
  async function cargarPdfjs() {
    if (!pdfjs) {
      // .js y no .mjs: el servidor de la tienda entrega los .mjs como descarga y el navegador los bloquea
      pdfjs = await import(ZP.pdfjs + 'pdf.min.js?v=' + (ZP.v || ''));
      pdfjs.GlobalWorkerOptions.workerSrc = ZP.pdfjs + 'pdf.worker.min.js';
    }
    return pdfjs;
  }

  async function textoDelPdf(archivo) {
    const lib = await cargarPdfjs();
    const doc = await lib.getDocument({ data: await archivo.arrayBuffer() }).promise;
    const lineas = [];
    for (let n = 1; n <= doc.numPages; n++) {
      const pag = await doc.getPage(n);
      const cont = await pag.getTextContent();
      const filas = new Map();
      cont.items.forEach((it) => {
        if (!it.str.trim()) return;
        const y = Math.round(it.transform[5] / 3) * 3;
        if (!filas.has(y)) filas.set(y, []);
        filas.get(y).push([it.transform[4], it.str]);
      });
      [...filas.keys()].sort((a, b) => b - a).forEach((y) => {
        lineas.push(filas.get(y).sort((a, b) => a[0] - b[0]).map((x) => x[1]).join(' '));
      });
    }
    return lineas.join('\n');
  }

  // Fotos de listas: se leen aquí en el navegador (Tesseract, español) y el texto va al recuadro del proveedor
  let lector = null;
  async function cargarLector() {
    if (lector) return lector;
    if (!window.Tesseract) {
      await new Promise((ok, mal) => {
        const s = document.createElement('script');
        s.src = ZP.ocr + 'tesseract.min.js';
        s.onload = ok;
        s.onerror = () => mal(new Error('no se pudo cargar el lector de fotos'));
        document.head.appendChild(s);
      });
    }
    lector = await window.Tesseract.createWorker('spa', 1, {
      workerPath: ZP.ocr + 'worker.min.js',
      corePath: ZP.ocr + 'core/',
      langPath: ZP.ocr + 'lang',
      workerBlobURL: false,
    });
    return lector;
  }

  async function leerFotos(input) {
    const caja = input.closest('.zp-proveedor').querySelector('textarea[name="texto_lista[]"]');
    const estado = input.parentElement.querySelector('.zp-ocr-estado');
    const form = input.closest('form');
    const fotos = [...input.files];
    if (!fotos.length) return;
    form.dataset.leyendo = '1';
    try {
      estado.textContent = 'preparando el lector…';
      const w = await cargarLector();
      const partes = [];
      for (let i = 0; i < fotos.length; i++) {
        estado.textContent = 'leyendo foto ' + (i + 1) + ' de ' + fotos.length + '…';
        const r = await w.recognize(fotos[i]);
        partes.push(r.data.text.trim());
      }
      const texto = partes.filter(Boolean).join('\n')
        .replace(/(\d{2,4})\s*(?:mi|m1|mI|m\||m)\b/g, '$1ml')   // "100mi", "90m" → "100ml"
        .replace(/\n{2,}/g, '\n');
      caja.value = (caja.value.trim() ? caja.value.trim() + '\n' : '') + texto;
      estado.textContent = '✓ ' + fotos.length + (fotos.length === 1 ? ' foto leída' : ' fotos leídas') + '. Revisen el texto del recuadro antes de comparar.';
      caja.focus();
    } catch (err) {
      estado.textContent = 'No pude leer las fotos: ' + err.message;
    } finally {
      form.dataset.leyendo = '0';
      input.value = '';
    }
  }

  document.addEventListener('change', async (e) => {
    const t = e.target;
    if (t.matches('.zp-marca-fila, [data-marcar-todo]')) {
      resumen();
    }
    if (t.matches('.zp-buscar-prod')) {
      // buscaron el producto a mano: "Nombre · 100ml · #123" -> id 123
      const m = t.value.match(/#(\d+)\s*$/);
      t.dataset.id = m ? m[1] : '';
      t.style.borderColor = m ? '#2f7a4a' : '';
      const c = document.querySelector('.zp-marca-fila[data-i="' + t.dataset.i + '"]');
      if (c) c.checked = !!m;
      if (m) descartar(t.closest('tr'), false);
      resumen();
      return;
    }
    if (t.matches('.zp-opcion')) {
      // al escoger un producto se marca para subir (si no está agotado); "ninguno" lo desmarca
      const c = document.querySelector('.zp-marca-fila[data-i="' + t.dataset.i + '"]');
      const op = t.selectedOptions[0];
      const ok = t.value !== '' && t.value !== '0';
      if (c) c.checked = ok && op && op.dataset.agotado !== '1';
      const img = document.querySelector('.zp-foto-mini[data-i="' + t.dataset.i + '"]');
      if (img) {
        const src = ok && op ? op.dataset.img : '';
        img.src = src || 'data:,';
        img.dataset.grande = src;
        img.alt = ok ? op.text : '';
        img.style.visibility = src ? 'visible' : 'hidden';
      }
      const est = document.querySelector('.zp-estado-fila[data-i="' + t.dataset.i + '"]');
      if (est) est.textContent = t.value === '0' ? '✓ guardado como “no está en la página” al subir' : (ok ? (c && c.checked ? '✓ Escogido. Se sube con el botón verde de abajo.' : '✓ Escogido (está agotado: no se sube el precio)') : '');
      t.closest('tr').classList.toggle('zp-fila-lista', t.value !== '');
      resumen();
      return;
    }
    if (t.matches('[data-fotos]')) {
      leerFotos(t);
      return;
    }
    if (t.type !== 'file' || !t.closest('[data-pdf]')) return;
    const caja = t.parentElement.querySelector('textarea[name^="texto_pdf"]');
    if (!caja) return;
    caja.value = '';
    const arch = t.files[0];
    if (!arch || !/\.pdf$/i.test(arch.name)) return;
    const form = t.closest('form');
    form.dataset.leyendo = '1';
    t.insertAdjacentHTML('afterend', '<span class="zp-peque zp-leyendo"> leyendo el PDF…</span>');
    try {
      caja.value = await textoDelPdf(arch);
      if (!caja.value.trim()) alert(arch.name + ' parece una foto escaneada: no tiene texto para leer.');
    } catch (err) {
      alert('No pude leer ' + arch.name + ': ' + err.message);
    } finally {
      form.dataset.leyendo = '0';
      t.parentElement.querySelectorAll('.zp-leyendo').forEach((s) => s.remove());
    }
  });
})();
