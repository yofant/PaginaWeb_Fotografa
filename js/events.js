(function () {
  'use strict';

  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.content : '';
  const eventosGrid = document.getElementById('eventosGrid');
  const modalEvento = document.getElementById('modalEvento');
  const formEvento = document.getElementById('formEvento');
  const mensajeEvento = document.getElementById('mensajeEvento');
  const btnGuardarEvento = document.getElementById('btnGuardarEvento');
  const inputPortada = document.getElementById('eventoImagenPortada');
  const inputPortadaNombre = document.getElementById('eventoImagenPortadaNombre');
  const selectFotoExistente = document.getElementById('eventoFotoExistente');
  const vistaPreviaPortada = document.getElementById('vistaPreviaPortada');
  const modalAgregarFoto = document.getElementById('modalAgregarFotoEvento');
  const formAgregarFoto = document.getElementById('formAgregarFotoEvento');
  const mensajeAgregarFoto = document.getElementById('mensajeAgregarFoto');
  const eventoDetalle = document.getElementById('eventoDetalle');
  const eventoIdActual = eventoDetalle ? eventoDetalle.dataset.eventoId : '';
  const fotosDisponibles = new Map();

  let coverUploadRequest = 0;
  let coverUploading = false;
  let previewObjectUrl = '';
  let coverPathConfirmed = '';
  let coverUrlConfirmed = '';

  function mostrarMensaje(elemento, mensaje, esError) {
    if (!elemento) return;
    elemento.textContent = mensaje;
    elemento.className = esError ? 'alerta alerta-error' : 'alerta alerta-exito';
    elemento.style.display = 'block';
  }

  function ocultarMensaje(elemento) {
    if (!elemento) return;
    elemento.textContent = '';
    elemento.style.display = 'none';
  }

  function urlFoto(ruta) {
    const valor = String(ruta || '').trim().replace(/\\/g, '/');
    if (!valor) return '';
    if (/^https?:\/\//i.test(valor) || valor.startsWith('/')) return valor;
    if (valor.startsWith('assets/')) return valor;
    return 'assets/uploads/' + valor.split('/').map(encodeURIComponent).join('/');
  }

  function mostrarVistaPrevia(url, alt) {
    if (!vistaPreviaPortada) return;
    if (previewObjectUrl && previewObjectUrl !== url) {
      URL.revokeObjectURL(previewObjectUrl);
      previewObjectUrl = '';
    }
    if (url && url.startsWith('blob:')) previewObjectUrl = url;
    vistaPreviaPortada.replaceChildren();
    if (!url) return;

    const img = document.createElement('img');
    img.src = url;
    img.alt = alt || 'Vista previa de la portada';
    img.className = 'evento-portada-preview';
    vistaPreviaPortada.appendChild(img);
  }

  function fijarPortada(ruta, url, alt) {
    if (inputPortadaNombre) inputPortadaNombre.value = ruta || '';
    coverPathConfirmed = ruta || '';
    coverUrlConfirmed = url || urlFoto(ruta);
    mostrarVistaPrevia(coverUrlConfirmed, alt);
  }

  async function cargarFotosExistentes() {
    if (!selectFotoExistente) return;
    const respuesta = await fetch('php/get_photos.php', { credentials: 'same-origin' });
    const datos = await respuesta.json();
    if (!respuesta.ok || !datos.exito) {
      throw new Error(datos.mensaje || 'No se pudieron cargar las fotos existentes.');
    }

    fotosDisponibles.clear();
    selectFotoExistente.innerHTML = '';
    const opcionInicial = document.createElement('option');
    opcionInicial.value = '';
    opcionInicial.textContent = 'Seleccionar una foto de la galería';
    selectFotoExistente.appendChild(opcionInicial);

    (datos.fotos || []).forEach((foto) => {
      const ruta = String(foto.ruta_archivo || '');
      if (!ruta) return;
      fotosDisponibles.set(String(foto.id), foto);
      const opcion = document.createElement('option');
      opcion.value = foto.id;
      opcion.textContent = (foto.titulo || 'Foto sin título') + ' — ' + (foto.nombre_original || foto.nombre_archivo || ('Foto #' + foto.id));
      selectFotoExistente.appendChild(opcion);
    });

    const actual = Array.from(fotosDisponibles.values()).find((foto) => (
      foto.ruta_archivo === coverPathConfirmed || foto.url_imagen === coverUrlConfirmed
    ));
    if (actual) selectFotoExistente.value = String(actual.id);
  }

  function abrirModalEvento() {
    if (!formEvento || !modalEvento) return;
    coverUploadRequest += 1;
    coverUploading = false;
    formEvento.reset();
    document.getElementById('tituloModalEvento').textContent = 'Nuevo evento';
    document.getElementById('eventoAccion').value = 'crear';
    document.getElementById('eventoId').value = '';
    document.getElementById('eventoActivo').checked = true;
    document.getElementById('eventoImagenPortada').value = '';
    document.getElementById('eventoImagenPortadaNombre').value = '';
    if (selectFotoExistente) selectFotoExistente.value = '';
    coverPathConfirmed = '';
    coverUrlConfirmed = '';
    mostrarVistaPrevia('', '');
    ocultarMensaje(mensajeEvento);
    btnGuardarEvento.disabled = false;
    btnGuardarEvento.textContent = 'Guardar evento';
    modalEvento.style.display = 'flex';

    cargarFotosExistentes().catch((error) => {
      mostrarMensaje(mensajeEvento, error.message, true);
    });
  }

  async function abrirEdicionEvento(id) {
    if (!formEvento || !modalEvento) return;
    ocultarMensaje(mensajeEvento);
    try {
      const respuesta = await fetch('php/get_events.php?id=' + encodeURIComponent(id), {
        credentials: 'same-origin'
      });
      const datos = await respuesta.json();
      if (!respuesta.ok || !datos.exito || !datos.eventos || !datos.eventos[0]) {
        throw new Error(datos.mensaje || 'No se encontró el evento.');
      }

      const evento = datos.eventos[0];
      document.getElementById('tituloModalEvento').textContent = 'Editar evento';
      document.getElementById('eventoAccion').value = 'editar';
      document.getElementById('eventoId').value = evento.id;
      document.getElementById('eventoNombre').value = evento.nombre || '';
      document.getElementById('eventoFecha').value = evento.fecha || '';
      document.getElementById('eventoCircuito').value = evento.circuito || '';
      document.getElementById('eventoPais').value = evento.pais || '';
      document.getElementById('eventoDescripcion').value = evento.descripcion || '';
      document.getElementById('eventoActivo').checked = Number(evento.activo) === 1;
      document.getElementById('eventoImagenPortada').value = '';
      fijarPortada(evento.imagen_portada || '', urlFoto(evento.imagen_portada), 'Portada actual del evento');
      coverUploadRequest += 1;
      coverUploading = false;
      btnGuardarEvento.disabled = false;
      btnGuardarEvento.textContent = 'Guardar evento';
      modalEvento.style.display = 'flex';

      try {
        await cargarFotosExistentes();
      } catch (error) {
        mostrarMensaje(mensajeEvento, error.message, true);
      }
    } catch (error) {
      console.error('Error al cargar evento para editar:', error);
      alert(error.message || 'No se pudo cargar el evento.');
    }
  }

  async function eliminarEvento(id) {
    if (!confirm('¿Está segura de eliminar este evento? Las fotos asociadas se desvincularán.')) return;
    try {
      const respuesta = await fetch('php/delete_event.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ id, csrf_token: csrfToken })
      });
      const resultado = await respuesta.json();
      if (!respuesta.ok || !resultado.exito) {
        throw new Error(resultado.mensaje || 'No se pudo eliminar el evento.');
      }
      window.location.reload();
    } catch (error) {
      console.error('Error al eliminar evento:', error);
      alert(error.message || 'Error de conexión al eliminar el evento.');
    }
  }

  if (document.getElementById('btnNuevoEvento')) {
    document.getElementById('btnNuevoEvento').addEventListener('click', abrirModalEvento);
  }

  function cerrarModalEvento() {
    if (modalEvento) modalEvento.style.display = 'none';
    coverUploadRequest += 1;
    coverUploading = false;
    if (previewObjectUrl) {
      URL.revokeObjectURL(previewObjectUrl);
      previewObjectUrl = '';
    }
    if (btnGuardarEvento) {
      btnGuardarEvento.disabled = false;
      btnGuardarEvento.textContent = 'Guardar evento';
    }
  }

  ['cerrarModalEvento', 'btnCancelarEvento'].forEach((id) => {
    const boton = document.getElementById(id);
    if (boton) boton.addEventListener('click', cerrarModalEvento);
  });
  if (modalEvento) {
    modalEvento.addEventListener('click', (event) => {
      if (event.target === modalEvento) cerrarModalEvento();
    });
  }

  document.addEventListener('click', (event) => {
    const editar = event.target.closest('.btn-editar-evento');
    const eliminar = event.target.closest('.btn-eliminar-evento');
    const agregarFoto = event.target.closest('.btn-agregar-foto-evento');

    if (editar) {
      event.preventDefault();
      event.stopPropagation();
      abrirEdicionEvento(editar.dataset.id);
    } else if (eliminar) {
      event.preventDefault();
      event.stopPropagation();
      eliminarEvento(eliminar.dataset.id);
    } else if (agregarFoto && formAgregarFoto && modalAgregarFoto) {
      event.preventDefault();
      event.stopPropagation();
      formAgregarFoto.reset();
      document.getElementById('fotoEventoId').value = agregarFoto.dataset.id;
      document.getElementById('tituloModalAgregarFoto').textContent = 'Agregar foto al evento #' + agregarFoto.dataset.id;
      ocultarMensaje(mensajeAgregarFoto);
      modalAgregarFoto.style.display = 'flex';
    }
  });

  if (eventosGrid) {
    const paramsUrl = new URLSearchParams(window.location.search);
    const editarId = paramsUrl.get('editar');
    if (editarId) abrirEdicionEvento(editarId);
  }

  if (selectFotoExistente) {
    selectFotoExistente.addEventListener('change', () => {
      const foto = fotosDisponibles.get(selectFotoExistente.value);
      if (!foto) return;
      coverUploadRequest += 1;
      coverUploading = false;
      inputPortada.value = '';
      fijarPortada(foto.ruta_archivo, foto.url_imagen, foto.titulo || 'Foto seleccionada para portada');
      btnGuardarEvento.disabled = false;
      btnGuardarEvento.textContent = 'Guardar evento';
      ocultarMensaje(mensajeEvento);
    });
  }

  if (inputPortada) {
    inputPortada.addEventListener('change', async function () {
      const archivo = this.files && this.files[0];
      if (!archivo) return;

      const extension = archivo.name.split('.').pop().toLowerCase();
      if (!['jpg', 'jpeg', 'png', 'webp'].includes(extension)
          || (archivo.type && !['image/jpeg', 'image/png', 'image/webp'].includes(archivo.type))) {
        mostrarMensaje(mensajeEvento, 'Selecciona una imagen JPG, PNG o WEBP válida.', true);
        this.value = '';
        return;
      }
      if (archivo.size > 10 * 1024 * 1024) {
        mostrarMensaje(mensajeEvento, 'La imagen de portada no puede superar los 10 MB.', true);
        this.value = '';
        return;
      }

      const solicitud = ++coverUploadRequest;
      if (selectFotoExistente) selectFotoExistente.value = '';
      const urlTemporal = URL.createObjectURL(archivo);
      mostrarVistaPrevia(urlTemporal, 'Vista previa de la portada seleccionada');
      ocultarMensaje(mensajeEvento);
      coverUploading = true;
      btnGuardarEvento.disabled = true;
      btnGuardarEvento.textContent = 'Subiendo portada...';

      const formData = new FormData();
      formData.append('foto', archivo);
      formData.append('titulo', 'Portada evento');
      formData.append('descripcion', 'Imagen de portada de evento');
      formData.append('color_predominante', '');
      formData.append('numero_moto', '');
      formData.append('numero_piloto', '');
      formData.append('fecha_foto', '');
      formData.append('evento_id', document.getElementById('eventoId').value || '');
      formData.append('precio', '0');
      formData.append('csrf_token', csrfToken);

      try {
        const respuesta = await fetch('php/upload.php', {
          method: 'POST',
          body: formData,
          credentials: 'same-origin'
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.exito) {
          throw new Error(resultado.mensaje || 'No se pudo subir la imagen de portada.');
        }
        const ruta = resultado.ruta_archivo || resultado.nombre_archivo;
        if (!ruta) throw new Error('El servidor no devolvió la ruta de la portada.');
        if (solicitud !== coverUploadRequest) return;
        fijarPortada(ruta, urlFoto(ruta), 'Vista previa de la portada subida');
      } catch (error) {
        if (solicitud === coverUploadRequest) {
          console.error('Error al subir la portada:', error);
          mostrarMensaje(mensajeEvento, error.message || 'No se pudo subir la imagen de portada.', true);
          mostrarVistaPrevia(coverUrlConfirmed, 'Portada actual del evento');
          this.value = '';
        }
      } finally {
        if (solicitud === coverUploadRequest) {
          coverUploading = false;
          btnGuardarEvento.disabled = false;
          btnGuardarEvento.textContent = 'Guardar evento';
        }
      }
    });
  }

  if (formEvento) {
    formEvento.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (coverUploading) {
        mostrarMensaje(mensajeEvento, 'Espera a que termine la carga de la portada antes de guardar.', true);
        return;
      }

      const accion = document.getElementById('eventoAccion').value;
      const datos = {
        id: document.getElementById('eventoId').value || null,
        nombre: document.getElementById('eventoNombre').value.trim(),
        fecha: document.getElementById('eventoFecha').value,
        circuito: document.getElementById('eventoCircuito').value.trim(),
        pais: document.getElementById('eventoPais').value.trim(),
        descripcion: document.getElementById('eventoDescripcion').value.trim(),
        imagen_portada: inputPortadaNombre.value,
        activo: document.getElementById('eventoActivo').checked ? 1 : 0,
        csrf_token: csrfToken
      };

      btnGuardarEvento.disabled = true;
      btnGuardarEvento.textContent = 'Guardando...';
      ocultarMensaje(mensajeEvento);
      try {
        const respuesta = await fetch(accion === 'editar' ? 'php/edit_event.php' : 'php/create_event.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify(datos)
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.exito) {
          throw new Error(resultado.mensaje || 'No se pudo guardar el evento.');
        }
        window.location.href = 'galeria.php';
      } catch (error) {
        console.error('Error al guardar evento:', error);
        mostrarMensaje(mensajeEvento, error.message || 'Error de conexión al guardar el evento.', true);
      } finally {
        btnGuardarEvento.disabled = false;
        btnGuardarEvento.textContent = 'Guardar evento';
      }
    });
  }

  if (formAgregarFoto) {
    formAgregarFoto.addEventListener('submit', async function (event) {
      event.preventDefault();
      const boton = this.querySelector('button[type="submit"]');
      const textoOriginal = boton.textContent;
      const archivo = document.getElementById('agregarFotoArchivo').files[0];
      if (!archivo) {
        mostrarMensaje(mensajeAgregarFoto, 'Selecciona una imagen.', true);
        return;
      }

      const formData = new FormData();
      formData.append('foto', archivo);
      formData.append('evento_id', document.getElementById('fotoEventoId').value);
      formData.append('titulo', document.getElementById('agregarFotoTitulo').value.trim());
      formData.append('descripcion', document.getElementById('agregarFotoDescripcion').value);
      formData.append('color_predominante', document.getElementById('agregarFotoColor').value);
      formData.append('numero_moto', document.getElementById('agregarFotoNumeroMoto').value);
      formData.append('numero_piloto', document.getElementById('agregarFotoNumeroPiloto').value);
      formData.append('fecha_foto', document.getElementById('agregarFotoFecha').value);
      const precio = window.PriceUtils.parse(document.getElementById('agregarFotoPrecio').value || '0');
      if (precio === null) {
        mostrarMensaje(mensajeAgregarFoto, 'Ingresa un precio válido usando solo números y separadores de miles.', true);
        return;
      }
      formData.append('precio', String(precio));
      formData.append('csrf_token', csrfToken);

      boton.disabled = true;
      boton.textContent = 'Subiendo...';
      ocultarMensaje(mensajeAgregarFoto);
      try {
        const respuesta = await fetch('php/upload.php', {
          method: 'POST',
          body: formData,
          credentials: 'same-origin'
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.exito) {
          throw new Error(resultado.mensaje || 'No se pudo subir la foto.');
        }
        window.location.reload();
      } catch (error) {
        console.error('Error al subir foto del evento:', error);
        mostrarMensaje(mensajeAgregarFoto, error.message || 'Error de conexión al subir la foto.', true);
      } finally {
        boton.disabled = false;
        boton.textContent = textoOriginal;
      }
    });
  }

  ['cerrarModalAgregarFoto', 'btnCancelarAgregarFoto'].forEach((id) => {
    const boton = document.getElementById(id);
    if (boton) boton.addEventListener('click', () => { modalAgregarFoto.style.display = 'none'; });
  });
  if (modalAgregarFoto) {
    modalAgregarFoto.addEventListener('click', (event) => {
      if (event.target === modalAgregarFoto) modalAgregarFoto.style.display = 'none';
    });
  }

  const btnNuevaSubcarpeta = document.getElementById('btnNuevaSubcarpeta');
  const formSubcarpeta = document.getElementById('formSubcarpeta');
  const btnGuardarSubcarpeta = document.getElementById('btnGuardarSubcarpeta');
  const btnCancelarSubcarpeta = document.getElementById('btnCancelarSubcarpeta');
  if (btnNuevaSubcarpeta && formSubcarpeta) {
    btnNuevaSubcarpeta.addEventListener('click', () => {
      formSubcarpeta.hidden = false;
      document.getElementById('nuevaSubcarpetaNombre').focus();
    });
  }
  if (btnCancelarSubcarpeta && formSubcarpeta) {
    btnCancelarSubcarpeta.addEventListener('click', () => { formSubcarpeta.hidden = true; });
  }
  if (btnGuardarSubcarpeta) {
    btnGuardarSubcarpeta.addEventListener('click', async function () {
      const nombre = document.getElementById('nuevaSubcarpetaNombre').value.trim();
      const descripcion = document.getElementById('nuevaSubcarpetaDescripcion').value.trim();
      if (!nombre) {
        alert('Ingresa un nombre para la subcarpeta.');
        return;
      }
      this.disabled = true;
      try {
        const respuesta = await fetch('php/create_subcarpeta.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify({
            evento_id: eventoIdActual,
            nombre,
            descripcion,
            csrf_token: csrfToken
          })
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.exito) {
          throw new Error(resultado.mensaje || 'No se pudo crear la subcarpeta.');
        }
        window.location.reload();
      } catch (error) {
        console.error('Error al crear subcarpeta:', error);
        alert(error.message || 'Error de conexión al crear la subcarpeta.');
      } finally {
        this.disabled = false;
      }
    });
  }

  const subcarpetaInicial = new URLSearchParams(window.location.search).get('subcarpeta_id') || '';
  document.querySelectorAll('.subcarpeta-btn').forEach((boton) => {
    boton.classList.toggle('activo', (boton.dataset.subcarpeta || '') === subcarpetaInicial);
    boton.addEventListener('click', function () {
      document.querySelectorAll('.subcarpeta-btn').forEach((opcion) => opcion.classList.remove('activo'));
      this.classList.add('activo');
      if (typeof window.filtrarGaleriaPorSubcarpeta === 'function') {
        window.filtrarGaleriaPorSubcarpeta(this.dataset.subcarpeta || '');
      }
    });
  });
})();
