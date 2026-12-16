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
  const vistaPreviaPortada = document.getElementById('vistaPreviaPortada');
  const modalAgregarFoto = document.getElementById('modalAgregarFotoEvento');
  const formAgregarFoto = document.getElementById('formAgregarFotoEvento');
  const mensajeAgregarFoto = document.getElementById('mensajeAgregarFoto');
  const inputFotosGaleria = document.getElementById('agregarFotoArchivoGaleria');
  const inputFotosArchivos = document.getElementById('agregarFotoArchivoArchivos');
  const resumenArchivosEvento = document.getElementById('resumenArchivosEvento');
  const btnAgregarFotoGaleria = document.getElementById('btnAgregarFotoGaleria');
  const btnAgregarFotoArchivos = document.getElementById('btnAgregarFotoArchivos');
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

  function obtenerArchivosEvento() {
    return [
      ...Array.from(inputFotosGaleria ? inputFotosGaleria.files : []),
      ...Array.from(inputFotosArchivos ? inputFotosArchivos.files : [])
    ];
  }

  function actualizarResumenArchivosEvento() {
    if (!resumenArchivosEvento) return;
    const cantidad = obtenerArchivosEvento().length;
    resumenArchivosEvento.textContent = cantidad
      ? `${cantidad} foto(s) seleccionada(s).`
      : 'Aún no has seleccionado fotos.';
  }

  if (btnAgregarFotoGaleria && inputFotosGaleria) {
    btnAgregarFotoGaleria.addEventListener('click', () => inputFotosGaleria.click());
  }
  if (btnAgregarFotoArchivos && inputFotosArchivos) {
    btnAgregarFotoArchivos.addEventListener('click', () => inputFotosArchivos.click());
  }
  [inputFotosGaleria, inputFotosArchivos].forEach((input) => {
    if (input) input.addEventListener('change', actualizarResumenArchivosEvento);
  });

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
    coverPathConfirmed = '';
    coverUrlConfirmed = '';
    mostrarVistaPrevia('', '');
    ocultarMensaje(mensajeEvento);
    btnGuardarEvento.disabled = false;
    btnGuardarEvento.textContent = 'Guardar evento';
    modalEvento.style.display = 'flex';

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
      document.getElementById('eventoDescripcion').value = evento.descripcion || '';
      document.getElementById('eventoActivo').checked = Number(evento.activo) === 1;
      document.getElementById('eventoImagenPortada').value = '';
      fijarPortada(evento.imagen_portada || '', urlFoto(evento.imagen_portada), 'Portada actual del evento');
      coverUploadRequest += 1;
      coverUploading = false;
      btnGuardarEvento.disabled = false;
      btnGuardarEvento.textContent = 'Guardar evento';
      modalEvento.style.display = 'flex';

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
      actualizarResumenArchivosEvento();
      document.getElementById('fotoEventoId').value = agregarFoto.dataset.id;
      document.getElementById('fotoSubcarpetaId').value = agregarFoto.dataset.subcarpetaId || '';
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
      if (archivo.size > 20 * 1024 * 1024) {
        mostrarMensaje(mensajeEvento, 'La imagen de portada no puede superar los 20 MB.', true);
        this.value = '';
        return;
      }

      const solicitud = ++coverUploadRequest;
      const urlTemporal = URL.createObjectURL(archivo);
      mostrarVistaPrevia(urlTemporal, 'Vista previa de la portada seleccionada');
      ocultarMensaje(mensajeEvento);
      coverUploading = true;
      btnGuardarEvento.disabled = true;
      btnGuardarEvento.textContent = 'Subiendo portada...';

      const formData = new FormData();
      formData.append('foto', archivo);
      formData.append('csrf_token', csrfToken);

      try {
        const respuesta = await fetch('php/upload_event_cover.php', {
          method: 'POST',
          body: formData,
          credentials: 'same-origin'
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.exito) {
          throw new Error(resultado.mensaje || 'No se pudo subir la imagen de portada.');
        }
        const ruta = resultado.ruta_archivo;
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
      const archivos = obtenerArchivosEvento();
      if (!archivos.length) {
        mostrarMensaje(mensajeAgregarFoto, 'Selecciona al menos una imagen.', true);
        return;
      }

      const formatosPermitidos = ['jpg', 'jpeg', 'png', 'webp'];
      const noPermitidos = archivos.filter((archivo) => {
        const extension = archivo.name.split('.').pop().toLowerCase();
        return !formatosPermitidos.includes(extension);
      });
      if (noPermitidos.length) {
        mostrarMensaje(mensajeAgregarFoto, 'Solo se aceptan fotos JPG, PNG o WEBP.', true);
        return;
      }

      const excedidos = archivos.filter((archivo) => archivo.size > 10 * 1024 * 1024);
      if (excedidos.length) {
        mostrarMensaje(mensajeAgregarFoto, 'Cada foto debe pesar máximo 10 MB.', true);
        return;
      }

      const precio = window.PriceUtils.parse(document.getElementById('agregarFotoPrecio').value || '0');
      if (precio === null) {
        mostrarMensaje(mensajeAgregarFoto, 'Ingresa un precio válido usando solo números y separadores de miles.', true);
        return;
      }

      const metadatos = {
        evento_id: document.getElementById('fotoEventoId').value,
        subcarpeta_id: document.getElementById('fotoSubcarpetaId').value,
        titulo: document.getElementById('agregarFotoTitulo').value.trim(),
        descripcion: document.getElementById('agregarFotoDescripcion').value,
        color_predominante: document.getElementById('agregarFotoColor').value,
        numero_moto: document.getElementById('agregarFotoNumeroMoto').value,
        numero_piloto: document.getElementById('agregarFotoNumeroPiloto').value,
        fecha_foto: document.getElementById('agregarFotoFecha').value,
        precio: String(precio)
      };
      boton.disabled = true;
      boton.textContent = `Subiendo 0/${archivos.length}...`;
      ocultarMensaje(mensajeAgregarFoto);
      let completadas = 0;
      let exitosas = 0;
      const errores = [];

      async function subirArchivo(archivo) {
        const formData = new FormData();
        formData.append('foto', archivo);
        Object.entries(metadatos)
          .filter(([campo]) => campo !== 'titulo')
          .forEach(([campo, valor]) => formData.append(campo, valor));
        formData.append('titulo', metadatos.titulo || archivo.name);
        formData.append('csrf_token', csrfToken);
        const respuesta = await fetch('php/upload.php', {
          method: 'POST',
          body: formData,
          credentials: 'same-origin'
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.exito) {
          throw new Error(resultado.mensaje || `Error HTTP ${respuesta.status}`);
        }
      }

      let siguienteArchivo = 0;
      async function procesarCola() {
        while (siguienteArchivo < archivos.length) {
          const indice = siguienteArchivo++;
          const archivo = archivos[indice];
          try {
            await subirArchivo(archivo);
            exitosas++;
          } catch (error) {
            errores.push(`${archivo.name}: ${error.message || 'No se pudo subir.'}`);
          } finally {
            completadas++;
            boton.textContent = `Subiendo ${completadas}/${archivos.length}...`;
          }
        }
      }

      try {
        await Promise.all(
          Array.from({ length: Math.min(3, archivos.length) }, () => procesarCola())
        );
        const fallidas = archivos.length - exitosas;
        const detalle = errores.length ? ` ${errores[0]}` : '';
        mostrarMensaje(
          mensajeAgregarFoto,
          `${exitosas} de ${archivos.length} foto(s) subida(s).${detalle}`,
          fallidas > 0
        );
        if (exitosas > 0) {
          window.setTimeout(() => window.location.reload(), 1200);
        }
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

})();
