/**
 * Interfaz de subida de fotos para la fotógrafa - JENI HDZ
 * Drag & drop, vista previa y envío a PHP con marca de agua
 */

(function () {
  'use strict';

  const dropZone = document.getElementById('dropZone');
  const inputArchivoGaleria = document.getElementById('inputArchivoGaleria');
  const inputArchivoArchivos = document.getElementById('inputArchivoArchivos');
  const btnSeleccionar = document.getElementById('btnSeleccionar');
  const btnSeleccionarArchivos = document.getElementById('btnSeleccionarArchivos');
  const vistaPrevia = document.getElementById('vistaPrevia');
  const formSubida = document.getElementById('formSubida');
  const mensajeSubida = document.getElementById('mensajeSubida');
  const selectEvento = document.getElementById('evento_id');
  const selectCarpeta = document.getElementById('subcarpeta_id');
  const selectSubcarpeta = document.getElementById('subcarpeta_destino_id');

  const csrfToken = (typeof window.csrfToken !== 'undefined') ? window.csrfToken : (document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '');

  let archivosSeleccionados = [];
  let urlsPrevisualizacion = [];
  let carpetasEvento = [];
  let solicitudCarpetas = 0;

  if (btnSeleccionar && inputArchivoGaleria) {
    btnSeleccionar.addEventListener('click', () => inputArchivoGaleria.click());
  }
  if (btnSeleccionarArchivos && inputArchivoArchivos) {
    btnSeleccionarArchivos.addEventListener('click', () => inputArchivoArchivos.click());
  }
  [inputArchivoGaleria, inputArchivoArchivos].forEach((input) => {
    if (!input) return;
    input.addEventListener('change', function () {
      manejarArchivos(this.files);
      this.value = '';
    });
  });

  // Drag & drop
  if (dropZone) {
    ['dragenter', 'dragover'].forEach((tipo) => {
      dropZone.addEventListener(tipo, (e) => {
        e.preventDefault();
        dropZone.classList.add('drag-over');
      });
    });

    ['dragleave', 'drop'].forEach((tipo) => {
      dropZone.addEventListener(tipo, (e) => {
        e.preventDefault();
        dropZone.classList.remove('drag-over');
      });
    });

    dropZone.addEventListener('drop', (e) => {
      manejarArchivos(e.dataTransfer.files);
    });

    dropZone.addEventListener('click', () => inputArchivoGaleria && inputArchivoGaleria.click());
  }

  function manejarArchivos(files) {
    const seleccionados = Array.from(files);
    const formatosPermitidos = ['jpg', 'jpeg', 'png', 'webp'];
    const nuevos = seleccionados.filter((f) => {
      const ext = f.name.split('.').pop().toLowerCase();
      return formatosPermitidos.includes(ext);
    });

    const omitidos = seleccionados.length - nuevos.length;
    if (omitidos > 0) {
      mostrarMensaje(
        `${omitidos} archivo(s) omitido(s). Solo se aceptan JPG, PNG y WEBP.`,
        'error'
      );
    }

    if (!nuevos.length) return;
    archivosSeleccionados = [...archivosSeleccionados, ...nuevos];
    renderizarPrevisualizaciones();
  }

  function renderizarPrevisualizaciones() {
    if (!vistaPrevia) return;
    urlsPrevisualizacion.forEach((url) => URL.revokeObjectURL(url));
    urlsPrevisualizacion = [];
    vistaPrevia.innerHTML = '';

    archivosSeleccionados.forEach((archivo, index) => {
      const url = URL.createObjectURL(archivo);
      urlsPrevisualizacion.push(url);
      const div = document.createElement('div');
      div.className = 'miniatura-subida';
      div.innerHTML = `
        <img src="${url}" alt="Vista previa" loading="lazy">
        <button type="button" onclick="eliminarPrevia(${index})" style="position:absolute; top:4px; right:4px; background:#ef4444; color:#fff; border:none; border-radius:4px; width:24px; height:24px; cursor:pointer;">×</button>
      `;
      vistaPrevia.appendChild(div);
    });
  }

  window.eliminarPrevia = function (index) {
    archivosSeleccionados.splice(index, 1);
    renderizarPrevisualizaciones();
  };

  // Envío del formulario
  if (formSubida) {
    formSubida.addEventListener('submit', async function (e) {
      e.preventDefault();

      if (archivosSeleccionados.length === 0) {
        mostrarMensaje('Seleccione al menos una imagen', 'error');
        return;
      }

      const eventoId = document.getElementById('evento_id').value;
      const carpetaId = selectCarpeta.value;
      const subcarpetaId = selectSubcarpeta.value || carpetaId;
      if (!eventoId || !subcarpetaId) {
        mostrarMensaje('Selecciona el evento y una carpeta de destino antes de subir fotos.', 'error');
        return;
      }

      const btn = formSubida.querySelector('button[type="submit"]');
      const textoOriginal = btn.textContent;
      const precio = window.PriceUtils.parse(document.getElementById('precio').value || '0');
      if (precio === null) {
        mostrarMensaje('Ingresa un precio válido usando solo números y separadores de miles.', 'error');
        return;
      }
      btn.textContent = 'Subiendo...';
      btn.disabled = true;
      const metadatos = {
        titulo: document.getElementById('titulo').value.trim(),
        descripcion: document.getElementById('descripcion').value.trim(),
        color_predominante: document.getElementById('color').value.trim(),
        numero_moto: document.getElementById('numero_moto').value.trim(),
        numero_piloto: document.getElementById('numero_piloto').value.trim(),
        fecha_foto: document.getElementById('fecha_foto').value,
        evento_id: eventoId,
        carpeta_id: carpetaId,
        subcarpeta_id: subcarpetaId,
        precio
      };

      let exitosas = 0;
      let fallidas = 0;
      const errores = [];
      const archivosFallidos = [];

      for (const archivo of archivosSeleccionados) {
        const formData = new FormData();
        formData.append('foto', archivo);
        formData.append('titulo', metadatos.titulo || archivo.name);
        formData.append('descripcion', metadatos.descripcion);
        formData.append('color_predominante', metadatos.color_predominante);
        formData.append('numero_moto', metadatos.numero_moto);
        formData.append('numero_piloto', metadatos.numero_piloto);
        formData.append('fecha_foto', metadatos.fecha_foto);
        formData.append('evento_id', metadatos.evento_id);
        formData.append('subcarpeta_id', metadatos.subcarpeta_id);
        formData.append('precio', metadatos.precio);
        formData.append('csrf_token', csrfToken);

        try {
          const respuesta = await fetch('php/upload.php?csrf_token=' + encodeURIComponent(csrfToken), {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
          });
          const contenido = await respuesta.text();
          let datos = null;
          try {
            datos = JSON.parse(contenido);
          } catch (error) {
            console.error('Respuesta no válida del servidor al subir la foto:', contenido);
          }

          if (respuesta.ok && datos && datos.exito === true) {
            exitosas++;
          } else {
            fallidas++;
            archivosFallidos.push(archivo);
            errores.push(
              (datos && typeof datos.mensaje === 'string')
                ? datos.mensaje
                : `Respuesta no válida del servidor (HTTP ${respuesta.status})`
            );
          }
        } catch (err) {
          fallidas++;
          archivosFallidos.push(archivo);
          console.error('Error al enviar la foto:', err);
          errores.push('No se pudo conectar con el servidor. Verifica tu conexión e inténtalo de nuevo.');
        }
      }

      btn.textContent = textoOriginal;
      btn.disabled = false;

      const detalleError = errores.length > 0
        ? ` Detalle: ${errores[0]}${errores.length > 1 ? ` (y ${errores.length - 1} más)` : ''}`
        : '';
      let mensajeExito = `Subida completada: ${exitosas} exitosa(s), ${fallidas} fallida(s).${detalleError}`;
      const paramsGaleria = new URLSearchParams();

      if (exitosas > 0) {
        if (metadatos.color_predominante) paramsGaleria.set('color_predominante', metadatos.color_predominante);
        if (metadatos.numero_moto) paramsGaleria.set('numero_moto', metadatos.numero_moto);
        if (metadatos.numero_piloto) paramsGaleria.set('numero_piloto', metadatos.numero_piloto);
        if (metadatos.fecha_foto) paramsGaleria.set('fecha_foto', metadatos.fecha_foto);
        if (metadatos.evento_id) paramsGaleria.set('evento_id', metadatos.evento_id);
        if (metadatos.subcarpeta_id) paramsGaleria.set('subcarpeta_id', metadatos.subcarpeta_id);
        if (metadatos.titulo) paramsGaleria.set('texto', metadatos.titulo);

        archivosSeleccionados = archivosFallidos;
        renderizarPrevisualizaciones();
        if (fallidas === 0) {
          formSubida.reset();
          document.getElementById('evento_id').dispatchEvent(new Event('change'));
          inputArchivoGaleria.value = '';
          inputArchivoArchivos.value = '';
        }
      }

      mostrarMensaje(
        mensajeExito,
        exitosas > 0 ? 'exito' : 'error',
        exitosas > 0 && paramsGaleria.toString()
          ? 'galeria.php?' + paramsGaleria.toString()
          : ''
      );
    });
  }

  function mostrarMensaje(texto, tipo, urlGaleria = '') {
    if (!mensajeSubida) return;
    mensajeSubida.textContent = texto;
    if (urlGaleria) {
      const enlace = document.createElement('a');
      enlace.href = urlGaleria;
      enlace.className = 'btn btn--primary';
      enlace.style.marginLeft = 'var(--space-3)';
      enlace.textContent = 'Ver fotos con estos filtros';
      mensajeSubida.appendChild(enlace);
    }
    mensajeSubida.className = 'alerta alerta-' + tipo;
    mensajeSubida.style.display = 'block';
    setTimeout(() => { mensajeSubida.style.display = 'none'; }, 6000);
  }

  function reiniciarSelector(select, mensaje, deshabilitado = true) {
    if (!select) return;
    select.replaceChildren(new Option(mensaje, ''));
    select.disabled = deshabilitado;
  }

  // Cargar eventos en el select
  async function cargarEventos() {
    if (!selectEvento) return;
    try {
      const resp = await fetch('php/get_events.php', { credentials: 'same-origin' });
      const datos = await resp.json();
      if (resp.ok && datos.exito) {
        datos.eventos.forEach((e) => {
          const op = document.createElement('option');
          op.value = e.id;
          op.textContent = e.fecha ? e.nombre + ' (' + e.fecha + ')' : e.nombre;
          selectEvento.appendChild(op);
        });
        // Pre-seleccionar evento si viene en la URL
        const params = new URLSearchParams(window.location.search);
        const eventoId = params.get('evento_id');
        if (eventoId) {
          selectEvento.value = eventoId;
          await cargarSubcarpetas(eventoId, params.get('subcarpeta_id') || '');
        }
      } else {
        throw new Error(datos.mensaje || 'No se pudieron cargar los eventos.');
      }
    } catch (err) {
      console.error('Error cargando eventos:', err);
      mostrarMensaje(err.message || 'No se pudieron cargar los eventos.', 'error');
    }
  }

  async function cargarSubcarpetas(eventoId, destinoInicial = '') {
    solicitudCarpetas++;
    const solicitudActual = solicitudCarpetas;
    carpetasEvento = [];
    reiniciarSelector(selectCarpeta, eventoId ? 'Cargando carpetas...' : 'Primero selecciona un evento');
    reiniciarSelector(selectSubcarpeta, 'Primero selecciona una carpeta');
    if (!eventoId) {
      return;
    }

    try {
      const resp = await fetch('php/get_subcarpetas.php?evento_id=' + encodeURIComponent(eventoId), {
        credentials: 'same-origin'
      });
      const datos = await resp.json();
      if (!resp.ok || !datos.exito) {
        throw new Error(datos.mensaje || 'No se pudieron cargar las subcarpetas.');
      }

      if (solicitudActual !== solicitudCarpetas) return;
      carpetasEvento = datos.subcarpetas || [];
      const carpetasRaiz = carpetasEvento.filter((carpeta) => carpeta.parent_id === null);
      reiniciarSelector(
        selectCarpeta,
        carpetasRaiz.length ? 'Selecciona carpeta destino' : 'No hay carpetas; crea una desde Galería',
        !carpetasRaiz.length
      );
      carpetasRaiz.forEach((carpeta) => {
        selectCarpeta.add(new Option(carpeta.nombre, String(carpeta.id)));
      });

      if (carpetasRaiz.length) {
        selectCarpeta.disabled = false;
        const destino = carpetasEvento.find((carpeta) => String(carpeta.id) === String(destinoInicial));
        if (destino) {
          const carpetaRaizId = destino.parent_id === null ? destino.id : destino.parent_id;
          selectCarpeta.value = String(carpetaRaizId);
          await cargarSubcarpetasHijas(
            carpetaRaizId,
            destino.parent_id === null ? '' : destino.id
          );
        }
      }
    } catch (err) {
      if (solicitudActual !== solicitudCarpetas) return;
      console.error('Error cargando subcarpetas:', err);
      reiniciarSelector(selectCarpeta, 'Error al cargar carpetas');
      reiniciarSelector(selectSubcarpeta, 'Primero selecciona una carpeta');
      mostrarMensaje(err.message || 'No se pudieron cargar las subcarpetas.', 'error');
    }
  }

  async function cargarSubcarpetasHijas(carpetaId, subcarpetaInicial = '') {
    reiniciarSelector(selectSubcarpeta, carpetaId ? 'Cargando subcarpetas...' : 'Primero selecciona una carpeta');
    if (!carpetaId) return;

    const hijas = carpetasEvento.filter((carpeta) => String(carpeta.parent_id) === String(carpetaId));
    if (!hijas.length) {
      reiniciarSelector(selectSubcarpeta, 'Sin subcarpetas; se usará esta carpeta', true);
      return;
    }

    reiniciarSelector(selectSubcarpeta, 'Usar carpeta principal', false);
    hijas.forEach((carpeta) => {
      selectSubcarpeta.add(new Option(carpeta.nombre, String(carpeta.id)));
    });
    if (subcarpetaInicial) selectSubcarpeta.value = String(subcarpetaInicial);
  }

  if (selectEvento && selectCarpeta && selectSubcarpeta) {
    selectEvento.addEventListener('change', async function () {
      await cargarSubcarpetas(this.value);
    });
    selectCarpeta.addEventListener('change', async function () {
      await cargarSubcarpetasHijas(this.value);
    });
  }

  document.addEventListener('DOMContentLoaded', cargarEventos);

})();
