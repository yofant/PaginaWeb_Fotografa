/**
 * Galería - JENI HDZ
 * Carga fotos desde PHP con filtros: color, número de moto, número de piloto, fecha, evento
 * Permite editar, eliminar individualmente y eliminar múltiples fotos si el usuario es la fotógrafa autenticada.
 * Incluye lightbox de vista previa con navegación entre fotos.
 */

(function () {
  'use strict';

  const galeriaGrid = document.getElementById('galeriaGrid');
  const contenedorVacio = document.getElementById('contenedorVacio');
  const filtroTexto = document.getElementById('filtroTexto');
  const selectColor = document.getElementById('filtroColor');
  const selectMoto = document.getElementById('filtroMoto');
  const selectPiloto = document.getElementById('filtroPiloto');
  const selectFecha = document.getElementById('filtroFecha');
  const selectEvento = document.getElementById('filtroEvento');
  const selectSubcarpeta = document.getElementById('filtroSubcarpeta');
  const filtroPrecioMin = document.getElementById('filtroPrecioMin');
  const filtroPrecioMax = document.getElementById('filtroPrecioMax');
  const btnLimpiar = document.getElementById('btnLimpiarFiltros');
  const mensajeFiltros = document.getElementById('mensajeFiltros');

  let fotos = [];
  let usuarioAutenticado = false;
  let usuarioRol = null;
  let usuarioId = null;
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.content : '';

  // Elementos del DOM para selección múltiple y modal
  const barraAcciones = document.getElementById('barraAcciones');
  const contadorSeleccion = document.getElementById('contadorSeleccion');
  const btnSeleccionarTodo = document.getElementById('btnSeleccionarTodo');
  const btnEliminarSeleccionadas = document.getElementById('btnEliminarSeleccionadas');
  const btnDeseleccionarTodo = document.getElementById('btnDeseleccionarTodo');
  const btnConfirmarEliminar = document.getElementById('btnConfirmarEliminar');
  const btnCancelarEliminar = document.getElementById('btnCancelarEliminar');
  const modalEliminar = document.getElementById('modalEliminar');
  const contadorModal = document.getElementById('contadorModal');

  // Elementos del lightbox
  const lightbox = document.getElementById('lightbox');
  const btnCerrarLB = document.getElementById('lbCerrar');
  const btnAnteriorLB = document.getElementById('lbAnterior');
  const btnSiguienteLB = document.getElementById('lbSiguiente');
  const imgLB = document.getElementById('lbImagen');
  const nombreArchivoLB = document.getElementById('lbNombreArchivo');
  const infoLB = document.getElementById('lbInfo');

  // Estado de selección múltiple
  const seleccionados = new Set();
  let indiceActualLB = 0;
  let fotosParaLightbox = [];

  function puedeAdministrarFotos() {
    return usuarioAutenticado && (usuarioRol === 'fotografa' || usuarioRol === 'admin');
  }

  // Leer filtros iniciales desde la URL (útil para "motos similares" tras subir una foto)
  const paramsIniciales = new URLSearchParams(window.location.search);
  const filtrosIniciales = {};
  const aliasFiltros = {
    color_predominante: 'color',
    fecha_foto: 'fecha',
    evento_id: 'evento',
    subcarpeta_id: 'subcarpeta'
  };
  [
    'texto',
    'color_predominante',
    'numero_moto',
    'numero_piloto',
    'fecha_foto',
    'evento_id',
    'subcarpeta_id',
    'precio_min',
    'precio_max'
  ].forEach((campo) => {
    const valor = paramsIniciales.get(campo) || paramsIniciales.get(aliasFiltros[campo] || '');
    if (valor && valor.trim()) filtrosIniciales[campo] = valor.trim();
  });

  // Si estamos en la página de detalle de evento, filtrar por ese evento
  if (galeriaGrid && galeriaGrid.dataset.eventoId) {
    filtrosIniciales.evento_id = galeriaGrid.dataset.eventoId;
    const exploradorCarpetas = document.getElementById('exploradorCarpetas');
    if (exploradorCarpetas && exploradorCarpetas.dataset.carpetaId) {
      filtrosIniciales.subcarpeta_id = exploradorCarpetas.dataset.carpetaId;
    }
  }
  let filtrosActivos = { ...filtrosIniciales };
  let solicitudFotos = 0;

  async function verificarSesion() {
    try {
      const respuesta = await fetch('php/auth.php', { credentials: 'same-origin' });
      const datos = await respuesta.json();
      if (datos.autenticado) {
        usuarioAutenticado = true;
        usuarioRol = (datos.usuario && datos.usuario.rol) ? datos.usuario.rol : null;
        usuarioId = (datos.usuario && datos.usuario.id) ? datos.usuario.id : null;
      }
    } catch (e) {
      console.error('Error verificando sesión:', e);
    }
  }

  async function cargarFotos(params = filtrosActivos) {
    if (!galeriaGrid) return;

    const solicitudActual = ++solicitudFotos;
    filtrosActivos = { ...params };
    const parametros = Object.fromEntries(
      Object.entries(filtrosActivos).filter(([, valor]) => String(valor).trim() !== '')
    );
    const query = new URLSearchParams(parametros).toString();
    const url = 'php/get_photos.php' + (query ? '?' + query : '');

    try {
      const respuesta = await fetch(url, { credentials: 'same-origin' });
      const datos = await respuesta.json();

      if (!datos.exito) throw new Error(datos.mensaje || 'Error al cargar fotos');
      if (solicitudActual !== solicitudFotos) return;

      fotos = datos.fotos;
      if (contenedorVacio) {
        const enEvento = Boolean(galeriaGrid.dataset.eventoId);
        const enCarpeta = Boolean(filtrosActivos.subcarpeta_id);
        contenedorVacio.textContent = enEvento
          ? (enCarpeta ? 'Esta carpeta aún no tiene fotos.' : 'Las fotografías están dentro de sus carpetas.')
          : 'No se encontraron fotos que coincidan con los filtros seleccionados.';
      }
      renderizar(fotos);
    } catch (error) {
      if (solicitudActual !== solicitudFotos) return;
      console.error(error);
      galeriaGrid.innerHTML = '<div class="vacio" role="alert">Error al cargar la galería. Inténtelo más tarde.</div>';
    }
  }

  function renderizar(lista) {
    if (!galeriaGrid) return;
    galeriaGrid.innerHTML = '';
    if (!lista) lista = [];
    if (contenedorVacio) {
      contenedorVacio.style.display = lista.length ? 'none' : 'block';
    }

    lista.forEach((foto) => {
      const item = document.createElement('div');
      item.className = 'galeria-item';
      item.dataset.id = foto.id;
      item.dataset.color = foto.color_predominante || '';
      item.dataset.moto = foto.numero_moto || '';
      item.dataset.piloto = foto.numero_piloto || '';
      item.dataset.fecha = foto.fecha_foto || '';
      item.dataset.evento = foto.evento_id || '';
      item.dataset.evento_id = foto.evento_id || '';

      const nombreOriginal = foto.nombre_original || foto.nombre_archivo || '';
      let botonesAdmin = '';
      if (puedeAdministrarFotos()) {
        botonesAdmin = `
          <div class="galeria-acciones">
            <button class="btn-editar-foto" data-id="${foto.id}" title="Editar foto">&#9998;</button>
            <button class="btn-eliminar-foto" data-id="${foto.id}" title="Eliminar foto">&#128465;</button>
          </div>
        `;
      }
      const checkboxSeleccion = puedeAdministrarFotos() && barraAcciones
        ? `<input type="checkbox" class="checkbox-foto" data-id="${foto.id}" aria-label="Seleccionar foto ${escapeHtml(foto.titulo || 'Sin título')}">`
        : '';
      const botonAgregar = puedeAdministrarFotos()
        ? ''
        : `<button type="button" class="btn-agregar" data-id="${foto.id}" aria-label="Seleccionar foto" aria-pressed="false"><span class="btn-agregar-icono" aria-hidden="true">🛒</span><span class="btn-agregar-texto">Seleccionar foto</span></button>`;
      const botonVer = puedeAdministrarFotos()
        ? ''
        : `<button type="button" class="btn-ver-foto" data-id="${foto.id}" aria-label="Ver foto ampliada"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3" stroke="currentColor" stroke-width="2"/><path d="m15.5 15.5 4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span>Ver</span></button>`;

      item.innerHTML = `
        ${checkboxSeleccion}
        <img src="${escapeHtml(foto.url_imagen)}" alt="${escapeHtml(foto.titulo || 'Foto moto velocidad')}" loading="lazy">
        <div class="watermark-overlay">JENI HDZ</div>
        <div class="etiqueta-info">
          <strong>${escapeHtml(foto.titulo || 'Sin título')}</strong><br>
          <small>Moto #${escapeHtml(foto.numero_moto || '-')} | Piloto #${escapeHtml(foto.numero_piloto || '-')} | ${escapeHtml(foto.fecha_foto || '-')}</small>
          ${nombreOriginal ? '<br><small style="opacity:0.7; font-size:0.75rem;">&#128206; ' + escapeHtml(nombreOriginal) + '</small>' : ''}
        </div>
        ${botonVer}
        ${botonAgregar}
        ${botonesAdmin}
      `;
      galeriaGrid.appendChild(item);
      const botonVerFoto = item.querySelector('.btn-ver-foto');
      if (botonVerFoto) {
        botonVerFoto.addEventListener('click', (event) => {
          event.preventDefault();
          event.stopPropagation();
          abrirLightbox(Number(botonVerFoto.dataset.id));
        });
      }
      const botonSeleccionFoto = item.querySelector('.btn-agregar');
      if (botonSeleccionFoto) {
        botonSeleccionFoto.addEventListener('click', (event) => {
          event.preventDefault();
          event.stopPropagation();
          window.agregarFotoDesdeGaleria(botonSeleccionFoto.dataset.id);
        });
      }
    });
    if (typeof window.actualizarEstadoBotonesGaleria === 'function') {
      window.actualizarEstadoBotonesGaleria();
    }

    // Vincular clic en la tarjeta para agregar (excepto botones de acción y checkboxes)
    galeriaGrid.querySelectorAll('.galeria-item').forEach((el) => {
      el.addEventListener('click', function (e) {
        if (e.target.classList.contains('btn-agregar') || e.target.closest('.btn-agregar')) return;
        if (e.target.classList.contains('btn-editar-foto') || e.target.closest('.btn-editar-foto')) return;
        if (e.target.classList.contains('btn-eliminar-foto') || e.target.closest('.btn-eliminar-foto')) return;
        if (e.target.tagName === 'INPUT' && e.target.type === 'checkbox') return;
        const id = parseInt(this.dataset.id, 10);
        if (e.target.closest('img')) {
          abrirLightbox(id);
          return;
        }
        const foto = fotos.find((f) => f.id === id);
        if (!puedeAdministrarFotos() && foto) window.agregarAlCarrito(foto);
      });
    });

    // Eventos botones editar
    galeriaGrid.querySelectorAll('.btn-editar-foto').forEach((btn) => {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        const id = parseInt(this.dataset.id, 10);
        const foto = fotos.find((f) => f.id === id);
        if (foto) abrirModalEdicionFoto(foto);
      });
    });

    // Eventos botones eliminar individual
    galeriaGrid.querySelectorAll('.btn-eliminar-foto').forEach((btn) => {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        const id = parseInt(this.dataset.id, 10);
        eliminarFoto(id);
      });
    });

    // Eventos checkboxes de selección múltiple
    galeriaGrid.querySelectorAll('.checkbox-foto').forEach((cb) => {
      cb.addEventListener('change', () => {
        const id = parseInt(cb.dataset.id, 10);
        if (cb.checked) {
          seleccionados.add(id);
        } else {
          seleccionados.delete(id);
        }
        actualizarEstadoSeleccion();
      });
    });

    actualizarEstadoSeleccion();
  }

  function mostrarErrorFiltros(error) {
    console.error('Error aplicando filtros:', error);
    if (mensajeFiltros) {
      mensajeFiltros.textContent = error.message || 'No fue posible cargar las opciones de filtro.';
      mensajeFiltros.style.display = 'block';
    }
  }

  function aplicarFiltros() {
    const params = {};
    if (galeriaGrid && galeriaGrid.dataset.eventoId) {
      params.evento_id = galeriaGrid.dataset.eventoId;
    }

    [
      [filtroTexto, 'texto'],
      [selectColor, 'color_predominante'],
      [selectMoto, 'numero_moto'],
      [selectPiloto, 'numero_piloto'],
      [selectFecha, 'fecha_foto'],
      [selectEvento, 'evento_id'],
      [selectSubcarpeta, 'subcarpeta_id'],
      [filtroPrecioMin, 'precio_min'],
      [filtroPrecioMax, 'precio_max']
    ].forEach(([control, nombre]) => {
      const valor = control ? String(control.value).trim() : '';
      if (valor) params[nombre] = valor;
    });

    seleccionados.clear();
    actualizarEstadoSeleccion();
    cargarFotos(params);
  }

  [selectColor, selectMoto, selectPiloto, selectFecha, selectSubcarpeta, filtroPrecioMin, filtroPrecioMax].forEach((control) => {
    if (control) control.addEventListener('change', aplicarFiltros);
  });

  if (filtroTexto) {
    let temporizadorTexto;
    filtroTexto.addEventListener('input', () => {
      clearTimeout(temporizadorTexto);
      temporizadorTexto = setTimeout(aplicarFiltros, 250);
    });
  }

  if (selectEvento) {
    selectEvento.addEventListener('change', async function () {
      if (selectSubcarpeta) {
        try {
          await cargarOpcionesSubcarpetas(this.value);
        } catch (error) {
          mostrarErrorFiltros(error);
        }
      }
      aplicarFiltros();
    });
  }

  if (btnLimpiar) {
    btnLimpiar.addEventListener('click', async function () {
      [filtroTexto, selectColor, selectMoto, selectPiloto, selectFecha, selectEvento, selectSubcarpeta, filtroPrecioMin, filtroPrecioMax].forEach((control) => {
        if (control) control.value = '';
      });
      if (selectSubcarpeta) {
        try {
          await cargarOpcionesSubcarpetas('');
        } catch (error) {
          mostrarErrorFiltros(error);
        }
      }
      aplicarFiltros();
    });
  }

  window.filtrarGaleriaPorSubcarpeta = function (subcarpetaId) {
    const params = {};
    if (galeriaGrid && galeriaGrid.dataset.eventoId) {
      params.evento_id = galeriaGrid.dataset.eventoId;
    }
    if (subcarpetaId) params.subcarpeta_id = String(subcarpetaId);
    seleccionados.clear();
    actualizarEstadoSeleccion();
    cargarFotos(params);
  };

  window.agregarFotoDesdeGaleria = function (id) {
    if (puedeAdministrarFotos()) return;
    const foto = fotos.find((f) => Number(f.id) === Number(id));
    if (foto) window.alternarFotoEnCarrito(foto);
  };

  /* ==================== Selección múltiple ==================== */

  function actualizarEstadoSeleccion() {
    const count = seleccionados.size;

    if (contadorSeleccion) {
      contadorSeleccion.textContent = count + ' seleccionada' + (count !== 1 ? 's' : '');
    }

    if (barraAcciones) {
      if (count > 0) {
        barraAcciones.style.display = 'flex';
      } else {
        barraAcciones.style.display = 'none';
      }
    }

    // Sincronizar checkboxes visuales y clase seleccionada en las tarjetas
    if (!galeriaGrid) return;
    galeriaGrid.querySelectorAll('.checkbox-foto').forEach((cb) => {
      cb.checked = seleccionados.has(parseInt(cb.dataset.id, 10));
      const item = cb.closest('.galeria-item');
      if (item) {
        if (cb.checked) item.classList.add('seleccionada');
        else item.classList.remove('seleccionada');
      }
    });
  }

  if (btnSeleccionarTodo) {
    btnSeleccionarTodo.addEventListener('click', function () {
      const todosSeleccionados = fotos.length > 0
        && fotos.every((foto) => seleccionados.has(parseInt(foto.id, 10)));

      if (todosSeleccionados) {
        seleccionados.clear();
      } else {
        fotos.forEach((foto) => seleccionados.add(parseInt(foto.id, 10)));
      }
      renderizar(fotos);
    });
  }

  if (btnEliminarSeleccionadas) {
    btnEliminarSeleccionadas.addEventListener('click', () => {
      if (seleccionados.size === 0 || !contadorModal || !modalEliminar) return;
      contadorModal.textContent = seleccionados.size;
      modalEliminar.style.display = 'flex';
    });
  }

  if (btnDeseleccionarTodo) {
    btnDeseleccionarTodo.addEventListener('click', () => {
      seleccionados.clear();
      actualizarEstadoSeleccion();
      renderizar(fotos);
    });
  }

  if (btnConfirmarEliminar) {
    btnConfirmarEliminar.addEventListener('click', async () => {
      const ids = Array.from(seleccionados);
      if (ids.length === 0) return;
      const textoOriginal = btnConfirmarEliminar.textContent;
      btnConfirmarEliminar.disabled = true;
      btnConfirmarEliminar.textContent = 'Eliminando...';

      try {
        const respuesta = await fetch('php/delete_photos.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          credentials: 'same-origin',
          body: JSON.stringify({ ids, csrf_token: csrfToken })
        });
        const resultado = await respuesta.json();

        if (respuesta.ok && resultado.exito) {
          cerrarModalEliminar();
          seleccionados.clear();
          await cargarFotos();
          alert(resultado.mensaje || 'Las fotos seleccionadas fueron eliminadas correctamente.');
        } else {
          alert(resultado.mensaje || 'No se pudo eliminar la(s) foto(s).');
        }
      } catch (err) {
        console.error(err);
        alert('Error de conexión al eliminar fotos.');
      } finally {
        btnConfirmarEliminar.disabled = false;
        btnConfirmarEliminar.textContent = textoOriginal;
      }
    });
  }

  if (btnCancelarEliminar) {
    btnCancelarEliminar.addEventListener('click', cerrarModalEliminar);
  }

  /* ============ EDICIÓN DE FOTOS (MODAL) ============ */

  function crearModalEdicionFoto() {
    if (document.getElementById('modalEdicionFoto')) return;

    const modal = document.createElement('div');
    modal.id = 'modalEdicionFoto';
    modal.className = 'modal-edicion';
    modal.style.display = 'none';
    modal.innerHTML = `
      <div class="modal-edicion-contenido">
        <button class="cerrar-modal-edicion" id="cerrarModalEdicionFoto">&times;</button>
        <h3>Editar Foto</h3>
        <form id="formEdicionFoto">
          <input type="hidden" id="editFotoId" name="id">
          <div class="form-group">
            <label for="editFotoTitulo">Título</label>
            <input type="text" id="editFotoTitulo" name="titulo" required>
          </div>
          <div class="form-group">
            <label for="editFotoDescripcion">Descripción</label>
            <textarea id="editFotoDescripcion" name="descripcion" rows="2"></textarea>
          </div>
          <div class="form-group">
            <label for="editFotoColor">Color predominante</label>
            <input type="text" id="editFotoColor" name="color_predominante">
          </div>
          <div class="form-group">
            <label for="editFotoNumeroMoto">Número de moto</label>
            <input type="text" id="editFotoNumeroMoto" name="numero_moto">
          </div>
          <div class="form-group">
            <label for="editFotoNumeroPiloto">Número de piloto</label>
            <input type="text" id="editFotoNumeroPiloto" name="numero_piloto">
          </div>
          <div class="form-group">
            <label for="editFotoFecha">Fecha de la foto</label>
            <input type="date" id="editFotoFecha" name="fecha_foto">
          </div>
          <div class="form-group">
            <label for="editFotoPrecio">Precio (COP)</label>
            <input type="text" id="editFotoPrecio" name="precio" inputmode="numeric" data-price-input autocomplete="off" placeholder="Ej. 10.000">
          </div>
          <div id="mensajeEdicionFoto" class="alerta" style="display:none; margin-top:var(--space-3);"></div>
          <div style="display:flex; gap:var(--space-3); margin-top:var(--space-5); justify-content:flex-end;">
            <button type="button" id="btnCancelarEdicionFoto" class="btn btn--ghost">Cancelar</button>
            <button type="submit" class="btn btn--primary">Guardar cambios</button>
          </div>
        </form>
      </div>
    `;
    document.body.appendChild(modal);

    // Cerrar modal
    document.getElementById('cerrarModalEdicionFoto').addEventListener('click', cerrarModalEdicionFoto);
    document.getElementById('btnCancelarEdicionFoto').addEventListener('click', cerrarModalEdicionFoto);
    modal.addEventListener('click', function (e) {
      if (e.target === modal) cerrarModalEdicionFoto();
    });

    // Enviar formulario de edición
    document.getElementById('formEdicionFoto').addEventListener('submit', async function (e) {
      e.preventDefault();
      const btnSubmit = this.querySelector('button[type="submit"]');
      const textoOriginal = btnSubmit.textContent;
      btnSubmit.textContent = 'Guardando...';
      btnSubmit.disabled = true;
      const mensajeDiv = document.getElementById('mensajeEdicionFoto');
      mensajeDiv.style.display = 'none';
      const precio = window.PriceUtils.parse(document.getElementById('editFotoPrecio').value || '0');
      if (precio === null) {
        mensajeDiv.textContent = 'Ingresa un precio válido usando solo números y separadores de miles.';
        mensajeDiv.className = 'alerta alerta-error';
        mensajeDiv.style.display = 'block';
        btnSubmit.disabled = false;
        btnSubmit.textContent = textoOriginal;
        return;
      }

      const datos = {
        id: parseInt(document.getElementById('editFotoId').value),
        titulo: document.getElementById('editFotoTitulo').value,
        descripcion: document.getElementById('editFotoDescripcion').value,
        color_predominante: document.getElementById('editFotoColor').value,
        numero_moto: document.getElementById('editFotoNumeroMoto').value,
        numero_piloto: document.getElementById('editFotoNumeroPiloto').value,
        fecha_foto: document.getElementById('editFotoFecha').value || null,
        precio,
        csrf_token: csrfToken
      };

      try {
        const respuesta = await fetch('php/edit_photo.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          credentials: 'same-origin',
          body: JSON.stringify(datos)
        });
        const resultado = await respuesta.json();

        if (respuesta.ok && resultado.exito) {
          cerrarModalEdicionFoto();
          cargarFotos();
        } else {
          mensajeDiv.textContent = resultado.mensaje || 'Error al editar la foto.';
          mensajeDiv.className = 'alerta alerta-error';
          mensajeDiv.style.display = 'block';
        }
      } catch (err) {
        mensajeDiv.textContent = 'Error de conexión.';
        mensajeDiv.className = 'alerta alerta-error';
        mensajeDiv.style.display = 'block';
      } finally {
        btnSubmit.disabled = false;
        btnSubmit.textContent = textoOriginal;
      }
    });
  }

  function abrirModalEdicionFoto(foto) {
    crearModalEdicionFoto();
    const modal = document.getElementById('modalEdicionFoto');
    document.getElementById('editFotoId').value = foto.id;
    document.getElementById('editFotoTitulo').value = foto.titulo || '';
    document.getElementById('editFotoDescripcion').value = foto.descripcion || '';
    document.getElementById('editFotoColor').value = foto.color_predominante || '';
    document.getElementById('editFotoNumeroMoto').value = foto.numero_moto || '';
    document.getElementById('editFotoNumeroPiloto').value = foto.numero_piloto || '';
    document.getElementById('editFotoFecha').value = foto.fecha_foto || '';
    document.getElementById('editFotoPrecio').value = window.PriceUtils.format(foto.precio);
    modal.style.display = 'flex';
  }

  function cerrarModalEdicionFoto() {
    const modal = document.getElementById('modalEdicionFoto');
    if (modal) modal.style.display = 'none';
  }

  /* ============ ELIMINACIÓN DE FOTOS (individual) ============ */

  async function eliminarFoto(id) {
    if (!confirm('¿Está seguro de que desea eliminar esta foto? Esta acción no se puede deshacer.')) return;

    try {
      const respuesta = await fetch('php/delete_photo.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        credentials: 'same-origin',
        body: JSON.stringify({ id, csrf_token: csrfToken })
      });
      const resultado = await respuesta.json();

      if (respuesta.ok && resultado.exito) {
        cargarFotos();
      } else {
        alert(resultado.mensaje || 'No se pudo eliminar la foto.');
      }
    } catch (err) {
      alert('Error de conexión.');
    }
  }

  /* ==================== LIGHTBOX ==================== */

  function abrirLightbox(idInicial) {
    fotosParaLightbox = fotos;
    const idx = fotosParaLightbox.findIndex((f) => f.id == idInicial);
    if (idx === -1) return;

    indiceActualLB = idx;
    mostrarFotoLightbox(indiceActualLB);
    lightbox.style.display = 'flex';
  }

  function navegarLightbox(direccion) {
    indiceActualLB += direccion;
    if (indiceActualLB < 0) indiceActualLB = fotosParaLightbox.length - 1;
    if (indiceActualLB >= fotosParaLightbox.length) indiceActualLB = 0;
    mostrarFotoLightbox(indiceActualLB);
  }

  function mostrarFotoLightbox(index) {
    const foto = fotosParaLightbox[index];
    if (!foto) return;
    imgLB.src = foto.url_imagen || '';
    imgLB.alt = foto.titulo || 'Vista previa de fotografía';
    if (nombreArchivoLB) {
      const nombreArchivo = [
        foto.nombre_original,
        foto.nombre_archivo,
        foto.titulo
      ].find((nombre) => typeof nombre === 'string' && nombre.trim());
      nombreArchivoLB.textContent = nombreArchivo
        ? nombreArchivo.trim()
        : 'Nombre de archivo no disponible';
    }
    if (infoLB) {
      infoLB.textContent = [foto.titulo, foto.descripcion].filter(Boolean).join(' — ');
    }
  }

  // Eventos globales del lightbox
  if (btnCerrarLB) {
    btnCerrarLB.addEventListener('click', function () {
      lightbox.style.display = 'none';
    });
  }

  if (btnAnteriorLB) {
    btnAnteriorLB.addEventListener('click', function () {
      navegarLightbox(-1);
    });
  }

  if (btnSiguienteLB) {
    btnSiguienteLB.addEventListener('click', function () {
      navegarLightbox(1);
    });
  }

  if (lightbox) {
    lightbox.addEventListener('click', function (e) {
      if (e.target === lightbox) {
        lightbox.style.display = 'none';
      }
    });
  }

  // ==================== Modal de confirmación ====================
  function cerrarModalEliminar() {
    if (modalEliminar) modalEliminar.style.display = 'none';
  }

  if (modalEliminar) {
    modalEliminar.addEventListener('click', function (e) {
      if (e.target === modalEliminar) cerrarModalEliminar();
    });
  }

  async function cargarOpcionesFiltros() {
    try {
      const necesitaValoresFoto = selectColor || selectMoto || selectPiloto;
      if (necesitaValoresFoto) {
        const respuestaFotos = await fetch('php/get_photos.php', { credentials: 'same-origin' });
        const datosFotos = await respuestaFotos.json();
        if (!respuestaFotos.ok || !datosFotos.exito) {
          throw new Error(datosFotos.mensaje || 'No se pudieron cargar los valores de los filtros.');
        }
        const fotosDisponibles = datosFotos.fotos || [];
        if (selectColor) llenarSelect(selectColor, obtenerValoresUnicos(fotosDisponibles, 'color_predominante'), 'Todos los colores');
        if (selectMoto) llenarSelect(selectMoto, obtenerValoresUnicos(fotosDisponibles, 'numero_moto'), 'Todas las motos');
        if (selectPiloto) llenarSelect(selectPiloto, obtenerValoresUnicos(fotosDisponibles, 'numero_piloto'), 'Todos los pilotos');
      }

      if (selectEvento) {
        const respuesta = await fetch('php/get_events.php', { credentials: 'same-origin' });
        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.exito) {
          throw new Error(datos.mensaje || 'No se pudieron cargar los eventos.');
        }
        llenarSelect(
          selectEvento,
          (datos.eventos || []).map((evento) => ({
            value: evento.id,
            label: evento.fecha ? `${evento.nombre} (${evento.fecha})` : evento.nombre
          })),
          'Todos los eventos'
        );
      }

      if (selectSubcarpeta) {
        await cargarOpcionesSubcarpetas(
          filtrosIniciales.evento_id || '',
          filtrosIniciales.subcarpeta_id || ''
        );
      }
      if (mensajeFiltros) mensajeFiltros.style.display = 'none';
    } catch (error) {
      mostrarErrorFiltros(error);
    }
  }

  function obtenerValoresUnicos(fotosDisponibles, campo) {
    const valoresPorClave = new Map();
    fotosDisponibles.forEach((foto) => {
      const valor = String(foto[campo] || '').trim();
      if (valor && !valoresPorClave.has(normalizarClave(valor))) {
        valoresPorClave.set(normalizarClave(valor), valor);
      }
    });
    return Array.from(valoresPorClave.values())
      .sort((a, b) => a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' }))
      .map((valor) => ({ value: valor, label: valor }));
  }

  function normalizarClave(valor) {
    return String(valor)
      .trim()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLocaleLowerCase();
  }

  async function cargarOpcionesSubcarpetas(eventoId, subcarpetaSeleccionada = '') {
    if (!selectSubcarpeta) return;

    const url = 'php/get_subcarpetas.php' + (eventoId
      ? '?evento_id=' + encodeURIComponent(eventoId)
      : '');
    const respuesta = await fetch(url, { credentials: 'same-origin' });
    const datos = await respuesta.json();
    if (!respuesta.ok || !datos.exito) {
      throw new Error(datos.mensaje || 'No se pudieron cargar las subcarpetas.');
    }

    const opciones = (datos.subcarpetas || []).map((subcarpeta) => ({
      value: subcarpeta.id,
      label: subcarpeta.evento_nombre
        ? `${subcarpeta.evento_nombre} — ${subcarpeta.nombre}`
        : subcarpeta.nombre
    }));
    llenarSelect(selectSubcarpeta, opciones, 'Todas las subcarpetas');
    selectSubcarpeta.value = subcarpetaSeleccionada;
  }

  function llenarSelect(select, opciones, textoInicial) {
    select.innerHTML = '';
    const opcionInicial = document.createElement('option');
    opcionInicial.value = '';
    opcionInicial.textContent = textoInicial;
    select.appendChild(opcionInicial);

    opciones.forEach((opcionDato) => {
      const opcion = document.createElement('option');
      opcion.value = opcionDato.value;
      opcion.textContent = opcionDato.label;
      select.appendChild(opcion);
    });
  }

  // Cargar al inicio
  document.addEventListener('DOMContentLoaded', async function () {
    await verificarSesion();

    await cargarOpcionesFiltros();

    if (filtroTexto) filtroTexto.value = filtrosIniciales.texto || '';
    if (selectColor) selectColor.value = filtrosIniciales.color_predominante || '';
    if (selectMoto) selectMoto.value = filtrosIniciales.numero_moto || '';
    if (selectPiloto) selectPiloto.value = filtrosIniciales.numero_piloto || '';
    if (selectFecha) selectFecha.value = filtrosIniciales.fecha_foto || '';
    if (selectEvento) selectEvento.value = filtrosIniciales.evento_id || '';
    if (selectSubcarpeta && filtrosIniciales.subcarpeta_id) {
      selectSubcarpeta.value = filtrosIniciales.subcarpeta_id;
    }
    if (filtroPrecioMin) filtroPrecioMin.value = filtrosIniciales.precio_min || '';
    if (filtroPrecioMax) filtroPrecioMax.value = filtrosIniciales.precio_max || '';

    document.querySelectorAll('.subcarpeta-btn').forEach((boton) => {
      boton.classList.toggle(
        'activo',
        (boton.dataset.subcarpeta || '') === (filtrosIniciales.subcarpeta_id || '')
      );
    });

    cargarFotos(filtrosIniciales);
  });

})();