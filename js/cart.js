/**
 * Carrito de compras - JENI HDZ
 * Almacenamiento en localStorage y redirección a WhatsApp
 */

(function () {
  'use strict';

  let carrito = [];
  let sincronizacionPrecios = null;
  let errorInicialCarrito = '';
  try {
    const carritoGuardado = JSON.parse(localStorage.getItem('jeni_carrito') || '[]');
    if (!Array.isArray(carritoGuardado)) {
      throw new TypeError('El contenido guardado del carrito no es una lista.');
    }
    carrito = carritoGuardado;
  } catch (error) {
    console.error('No se pudo leer el carrito guardado:', error);
    errorInicialCarrito = 'No se pudo leer la selección guardada. Vuelva a agregar las fotos.';
  }

  const btnCarrito = document.getElementById('btnCarrito');
  const panelCarrito = document.getElementById('panelCarrito');
  const carritoBackdrop = document.getElementById('carritoBackdrop');
  const cerrarCarrito = document.getElementById('cerrarCarrito');
  const volverCarrito = document.getElementById('volverCarrito');
  const tituloCarrito = document.getElementById('tituloCarrito');
  const vistaCarrito = document.getElementById('vistaCarrito');
  const vistaFinalizar = document.getElementById('vistaFinalizar');
  const listaCarrito = document.getElementById('listaCarrito');
  const totalCarrito = document.getElementById('totalCarrito');
  const checkoutTotal = document.getElementById('checkoutTotal');
  const contadorCarrito = document.getElementById('contadorCarrito');
  const resumenCantidadCarrito = document.getElementById('resumenCantidadCarrito');
  const checkoutCantidad = document.getElementById('checkoutCantidad');
  const btnWhatsApp = document.getElementById('btnWhatsApp');
  const formFinalizarCompra = document.getElementById('formFinalizarCompra');
  const errorFinalizarCompra = document.getElementById('errorFinalizarCompra');
  const errorCarrito = document.getElementById('errorCarrito');

  function obtenerIdFoto(item) {
    if (!item || typeof item !== 'object') return null;
    if (typeof item.id !== 'number' && typeof item.id !== 'string') return null;
    if (typeof item.id === 'string' && !/^\d+$/.test(item.id.trim())) return null;
    const id = Number(item.id);
    return Number.isSafeInteger(id) && id > 0 ? id : null;
  }

  function obtenerPrecio(item) {
    if (
      !item
      || typeof item !== 'object'
      || (typeof item.precio !== 'number' && typeof item.precio !== 'string')
      || (typeof item.precio === 'string' && item.precio.trim() === '')
    ) return null;
    return window.PriceUtils.parse(item.precio);
  }

  function sincronizarPreciosCarrito() {
    if (sincronizacionPrecios) return sincronizacionPrecios;
    if (carrito.length === 0) return Promise.resolve();

    sincronizacionPrecios = (async function () {
      const ids = carrito.map(obtenerIdFoto);
      if (ids.some((id) => id === null) || new Set(ids).size !== ids.length) {
        throw new Error('La selección guardada contiene fotos inválidas o repetidas.');
      }

      const fotosActualizadas = [];
      for (let indice = 0; indice < ids.length; indice += 100) {
        const lote = ids.slice(indice, indice + 100);
        const respuesta = await fetch('php/get_photos.php?ids=' + encodeURIComponent(lote.join(',')), {
          credentials: 'same-origin'
        });
        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.exito || !Array.isArray(datos.fotos)) {
          throw new Error(datos.mensaje || 'No se pudieron verificar los precios actuales.');
        }
        fotosActualizadas.push(...datos.fotos);
      }

      const fotosPorId = new Map(fotosActualizadas.map((foto) => [Number(foto.id), foto]));
      const carritoActualizado = carrito.map((item) => {
        const fotoActual = fotosPorId.get(obtenerIdFoto(item));
        if (!fotoActual || window.PriceUtils.parse(fotoActual.precio) === null) {
          throw new Error('Una foto seleccionada ya no está disponible o tiene un precio inválido.');
        }
        return { ...item, ...fotoActual, precio: window.PriceUtils.parse(fotoActual.precio) };
      });

      carrito = carritoActualizado;
      guardar();
    })().finally(function () {
      sincronizacionPrecios = null;
    });

    return sincronizacionPrecios;
  }

  function guardar() {
    try {
      localStorage.setItem('jeni_carrito', JSON.stringify(carrito));
    } catch (error) {
      console.error('No se pudo guardar el carrito:', error);
      mostrarErrorFinalizarCompra('No se pudo guardar la selección en este dispositivo.');
    }
    if (carrito.length === 0) {
      if (vistaFinalizar && !vistaFinalizar.hidden) cambiarVistaFinalizar(false);
      if (btnWhatsApp) btnWhatsApp.setAttribute('aria-expanded', 'false');
    }
    actualizarContador();
    renderizar();
    actualizarEstadoBotonesGaleria();
  }

  function actualizarEstadoBotonesGaleria() {
    document.querySelectorAll('.btn-agregar').forEach((boton) => {
      const seleccionado = carrito.some((foto) => Number(foto && foto.id) === Number(boton.dataset.id));
      boton.classList.toggle('agregado', seleccionado);
      boton.setAttribute('aria-pressed', String(seleccionado));
      boton.setAttribute('aria-label', seleccionado ? 'Foto seleccionada' : 'Seleccionar foto');
      boton.innerHTML = seleccionado
        ? '<span class="btn-agregar-icono" aria-hidden="true">✓</span><span class="btn-agregar-texto">Seleccionada</span>'
        : '<span class="btn-agregar-icono" aria-hidden="true">🛒</span><span class="btn-agregar-texto">Seleccionar foto</span>';
    });
  }

  window.actualizarEstadoBotonesGaleria = actualizarEstadoBotonesGaleria;

  function actualizarContador() {
    if (contadorCarrito) {
      contadorCarrito.textContent = carrito.length;
      contadorCarrito.style.display = carrito.length ? 'inline-block' : 'none';
    }
    if (resumenCantidadCarrito) {
      resumenCantidadCarrito.textContent = carrito.length + ' foto' + (carrito.length === 1 ? '' : 's') + ' seleccionada' + (carrito.length === 1 ? '' : 's');
    }
    if (checkoutCantidad) {
      checkoutCantidad.textContent = carrito.length + ' foto' + (carrito.length === 1 ? '' : 's');
    }
    if (btnCarrito) {
      btnCarrito.setAttribute(
        'aria-label',
        'Abrir carrito. ' + carrito.length + ' foto' + (carrito.length === 1 ? '' : 's')
      );
    }
  }

  function renderizar() {
    if (!listaCarrito) return;
    listaCarrito.innerHTML = '';
    let total = 0;
    let totalValido = true;

    if (carrito.length === 0) {
      const estadoVacio = document.createElement('div');
      estadoVacio.className = 'carrito-vacio';
      estadoVacio.innerHTML = `
        <span class="carrito-vacio-icono" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M5 8.5h14l1 12H4l1-12Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M9 9V6a3 3 0 0 1 6 0v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
          </svg>
        </span>
        <h4>Tu selección está vacía</h4>
        <p>Explora la galería y agrega tus fotos favoritas.</p>
        <a class="carrito-vacio-enlace" href="galeria.php">Explorar galería</a>
      `;
      listaCarrito.appendChild(estadoVacio);
    } else {
      carrito.forEach((item, index) => {
        const foto = item && typeof item === 'object' ? item : {};
        const idFoto = obtenerIdFoto(foto);
        const precio = obtenerPrecio(foto);
        const titulo = String(foto.titulo || (idFoto ? 'Foto #' + idFoto : 'Foto sin identificar'));
        const numeroMoto = String(foto.numero_moto || '-');
        const numeroPiloto = String(foto.numero_piloto || '-');
        if (precio === null) {
          totalValido = false;
        } else {
          total += precio;
        }

        const el = document.createElement('article');
        el.className = 'item-carrito';
        const img = document.createElement('img');
        const basePath = window.location.pathname.slice(0, window.location.pathname.lastIndexOf('/'));
        const urlImagen = typeof foto.ruta_archivo === 'string' && foto.ruta_archivo
          ? basePath + '/assets/uploads/' + encodeURIComponent(foto.ruta_archivo)
          : (typeof foto.url_imagen === 'string' ? foto.url_imagen : '');
        if (urlImagen) img.src = urlImagen;
        img.alt = titulo;
        img.loading = 'lazy';

        const info = document.createElement('div');
        info.className = 'item-info';
        const tituloEl = document.createElement('h4');
        tituloEl.className = 'item-titulo';
        tituloEl.textContent = titulo;
        const codigoEl = document.createElement('p');
        codigoEl.className = 'item-codigo';
        codigoEl.textContent = idFoto ? 'Código: #' + idFoto : 'Código no disponible';
        const datosEl = document.createElement('p');
        datosEl.className = 'item-detalles';
        datosEl.textContent = '#' + numeroMoto + ' • Piloto #' + numeroPiloto;
        const precioEl = document.createElement('p');
        precioEl.className = 'item-precio-unitario';
        precioEl.textContent = precio === null
          ? 'Precio no disponible'
          : 'Precio unitario · COP $' + window.PriceUtils.format(precio);
        const subtotalEl = document.createElement('p');
        subtotalEl.className = 'item-subtotal';
        subtotalEl.textContent = precio === null
          ? 'Subtotal no disponible'
          : 'COP $' + window.PriceUtils.format(precio);
        const precios = document.createElement('div');
        precios.className = 'item-precios';
        precios.append(precioEl, subtotalEl);
        info.append(tituloEl, codigoEl, datosEl, precios);

        const eliminar = document.createElement('button');
        eliminar.type = 'button';
        eliminar.className = 'eliminar-item';
        eliminar.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 7h15M10 10.5v7m4-7v7M6.5 7l.8 13h9.4l.8-13M9 7V4.5h6V7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        eliminar.setAttribute('aria-label', 'Quitar ' + titulo + ' del carrito');
        eliminar.addEventListener('click', () => window.eliminarDelCarrito(index));

        el.append(img, info, eliminar);
        listaCarrito.appendChild(el);
      });
    }

    if (totalCarrito) {
      totalCarrito.textContent = totalValido ? 'COP $' + window.PriceUtils.format(total) : 'Total no disponible';
    }
    if (checkoutTotal) {
      checkoutTotal.textContent = totalValido ? 'COP $' + window.PriceUtils.format(total) : 'Total no disponible';
    }
  }

  window.agregarAlCarrito = function (foto) {
    if (!obtenerIdFoto(foto) || obtenerPrecio(foto) === null) {
      mostrarErrorFinalizarCompra('No se pudo agregar la foto porque sus datos o precio no son válidos.');
      return;
    }

    // Evitar duplicados
    const existe = carrito.some((c) => Number(c && c.id) === Number(foto.id));
    if (!existe) {
      carrito.push(foto);
      if (errorFinalizarCompra) errorFinalizarCompra.hidden = true;
      if (errorCarrito) errorCarrito.hidden = true;
      guardar();
    } else {
      alert('Esta foto ya está en su selección.');
    }
  };

  window.alternarFotoEnCarrito = function (foto) {
    if (!obtenerIdFoto(foto) || obtenerPrecio(foto) === null) {
      mostrarErrorFinalizarCompra('No se pudo actualizar la selección porque los datos o el precio de la foto no son válidos.');
      return;
    }

    const indice = carrito.findIndex((item) => Number(item && item.id) === Number(foto.id));
    if (indice >= 0) {
      carrito.splice(indice, 1);
    } else {
      carrito.push(foto);
      if (errorFinalizarCompra) errorFinalizarCompra.hidden = true;
      if (errorCarrito) errorCarrito.hidden = true;
    }
    guardar();
  };

  window.eliminarDelCarrito = function (index) {
    carrito.splice(index, 1);
    guardar();
  };

  window.limpiarCarrito = function () {
    carrito = [];
    guardar();
  };

  if (btnWhatsApp) {
    btnWhatsApp.addEventListener('click', async function () {
      if (carrito.length === 0) {
        mostrarErrorFinalizarCompra('Seleccione al menos una foto antes de continuar.');
        return;
      }

      if (carrito.some((foto) => !obtenerIdFoto(foto))) {
        mostrarErrorFinalizarCompra('Hay una foto con datos incompletos o precio no válido. Quítela y agréguela de nuevo.');
        return;
      }

      btnWhatsApp.disabled = true;
      try {
        await sincronizarPreciosCarrito();
        if (carrito.some((foto) => obtenerPrecio(foto) === null)) {
          throw new Error('Hay una foto con precio no válido. Quítela y agréguela de nuevo.');
        }
        if (errorFinalizarCompra) errorFinalizarCompra.hidden = true;
        if (errorCarrito) errorCarrito.hidden = true;
        cambiarVistaFinalizar(true);
      } catch (error) {
        console.error('Error verificando los precios del carrito:', error);
        mostrarErrorFinalizarCompra(error.message || 'No se pudieron verificar los precios actuales.');
      } finally {
        btnWhatsApp.disabled = false;
      }
    });
  }

  if (volverCarrito) {
    volverCarrito.addEventListener('click', function () {
      cambiarVistaFinalizar(false);
    });
  }

  if (formFinalizarCompra) {
    formFinalizarCompra.addEventListener('submit', async function (event) {
      event.preventDefault();
      const nombreInput = document.getElementById('nombreCliente');
      const emailInput = document.getElementById('emailCliente');
      const whatsappInput = document.getElementById('whatsappCliente');
      const nombre = nombreInput ? nombreInput.value.trim() : '';
      const email = emailInput ? emailInput.value.trim() : '';
      const whatsapp = whatsappInput ? whatsappInput.value.trim() : '';

      if (!nombre) {
        mostrarErrorFinalizarCompra('Escribe tu nombre para continuar.');
        if (nombreInput) nombreInput.focus({ preventScroll: true });
        return;
      }
      if (email && emailInput && !emailInput.checkValidity()) {
        mostrarErrorFinalizarCompra('Revisa el formato del correo electrónico.');
        emailInput.focus({ preventScroll: true });
        return;
      }
      const digitosTelefono = whatsapp.replace(/\D/g, '');
      if (digitosTelefono.length < 7 || digitosTelefono.length > 15) {
        mostrarErrorFinalizarCompra('Ingresa un número de WhatsApp válido.');
        if (whatsappInput) whatsappInput.focus({ preventScroll: true });
        return;
      }

      const btnEnviar = formFinalizarCompra.querySelector('button[type="submit"]');
      if (!btnEnviar) {
        mostrarErrorFinalizarCompra('No se encontró el botón para continuar con la compra.');
        return;
      }
      if (btnEnviar.disabled) return;

      btnEnviar.disabled = true;
      btnEnviar.querySelector('span').textContent = 'Conectando...';
      if (errorFinalizarCompra) errorFinalizarCompra.hidden = true;

      try {
        await finalizarCompra({
          nombre,
          email,
          whatsapp
        });
      } finally {
        btnEnviar.disabled = false;
        btnEnviar.querySelector('span').textContent = 'Continuar a WhatsApp';
      }
    });
  }

  async function finalizarCompra(cliente) {
    const digitosTelefono = cliente.whatsapp.replace(/\D/g, '');
    if (!cliente.nombre || digitosTelefono.length < 7 || digitosTelefono.length > 15) {
      mostrarErrorFinalizarCompra('Ingrese su nombre y un número de WhatsApp válido.');
      return;
    }

    try {
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      const csrfToken = csrfMeta ? csrfMeta.content : '';
      const respuesta = await fetch('php/save_purchase.php', {
        method: 'POST',
        headers: { 
          'Content-Type': 'application/json'
        },
        credentials: 'same-origin',
        body: JSON.stringify({
          nombre: cliente.nombre,
          email: cliente.email,
          telefono: cliente.whatsapp,
          whatsapp: cliente.whatsapp,
          fotos: carrito.map(obtenerIdFoto),
          csrf_token: csrfToken
        })
      });

      const resultado = await respuesta.json();

      if (respuesta.ok && resultado.exito && resultado.whatsapp_url) {
        const urlWhatsapp = new URL(resultado.whatsapp_url, window.location.href);
        if (
          urlWhatsapp.protocol !== 'https:'
          || urlWhatsapp.hostname !== 'wa.me'
          || !/^\d+$/.test(urlWhatsapp.pathname.replace(/^\/+/, ''))
          || !urlWhatsapp.searchParams.has('text')
        ) {
          throw new Error('El servidor devolvió un enlace de WhatsApp inválido.');
        }
        window.location.assign(urlWhatsapp.href);
      } else {
        mostrarErrorFinalizarCompra(resultado.mensaje || 'No se pudo registrar la compra. Intente nuevamente.');
      }
    } catch (error) {
      console.error(error);
      mostrarErrorFinalizarCompra('Error de conexión con el servidor. Intente nuevamente.');
    }
  }

  function mostrarErrorFinalizarCompra(mensaje) {
    const error = vistaFinalizar && !vistaFinalizar.hidden ? errorFinalizarCompra : errorCarrito;
    if (!error) return;
    error.textContent = mensaje;
    error.hidden = false;
  }

  function cambiarVistaFinalizar(abierta) {
    if (!vistaCarrito || !vistaFinalizar) return;
    vistaCarrito.hidden = abierta;
    vistaFinalizar.hidden = !abierta;
    if (panelCarrito) panelCarrito.classList.toggle('modo-finalizar', abierta);
    if (volverCarrito) volverCarrito.hidden = !abierta;
    if (tituloCarrito) tituloCarrito.textContent = abierta ? 'Tus datos' : 'Tu selección';
    if (resumenCantidadCarrito) resumenCantidadCarrito.hidden = abierta;
    if (btnWhatsApp) btnWhatsApp.setAttribute('aria-expanded', String(abierta));
    if (errorFinalizarCompra) errorFinalizarCompra.hidden = true;
    if (errorCarrito && abierta) errorCarrito.hidden = true;
    actualizarViewportTeclado();
    if (abierta && tituloCarrito) tituloCarrito.focus({ preventScroll: true });
    if (!abierta && btnWhatsApp) btnWhatsApp.focus({ preventScroll: true });
  }

  function actualizarViewportTeclado() {
    if (!panelCarrito || !window.visualViewport) return;
    const tecladoVisible = panelCarrito.classList.contains('abierto')
      && vistaFinalizar
      && !vistaFinalizar.hidden
      && window.innerHeight - window.visualViewport.height > 120;
    panelCarrito.classList.toggle('teclado-visible', Boolean(tecladoVisible));
    if (tecladoVisible) {
      panelCarrito.style.setProperty('--carrito-visual-height', Math.round(window.visualViewport.height) + 'px');
    } else {
      panelCarrito.style.removeProperty('--carrito-visual-height');
    }
  }

  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', actualizarViewportTeclado);
    window.visualViewport.addEventListener('scroll', actualizarViewportTeclado);
  }

  function actualizarPanelAbierto(abierto) {
    if (!panelCarrito) return;
    panelCarrito.classList.toggle('abierto', abierto);
    panelCarrito.setAttribute('aria-hidden', String(!abierto));
    if (carritoBackdrop) {
      carritoBackdrop.classList.toggle('abierto', abierto);
      carritoBackdrop.setAttribute('aria-hidden', String(!abierto));
    }
    document.body.classList.toggle('carrito-panel-abierto', abierto);
    if (btnCarrito) {
      btnCarrito.setAttribute('aria-expanded', String(abierto));
      if (!abierto) btnCarrito.focus();
    }
    actualizarViewportTeclado();
    if (abierto && cerrarCarrito) cerrarCarrito.focus();
  }

  // Abrir / cerrar panel carrito
  if (btnCarrito && panelCarrito) {
    btnCarrito.addEventListener('click', function () {
      actualizarPanelAbierto(!panelCarrito.classList.contains('abierto'));
    });
  }

  if (cerrarCarrito) {
    cerrarCarrito.addEventListener('click', function () {
      actualizarPanelAbierto(false);
    });
  }

  if (carritoBackdrop) {
    carritoBackdrop.addEventListener('click', function () {
      actualizarPanelAbierto(false);
    });
  }

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && panelCarrito && panelCarrito.classList.contains('abierto')) {
      actualizarPanelAbierto(false);
    }
  });

  // Inicializar
  actualizarContador();
  renderizar();
  actualizarEstadoBotonesGaleria();
  if (errorInicialCarrito) mostrarErrorFinalizarCompra(errorInicialCarrito);
  if (carrito.length > 0) {
    sincronizarPreciosCarrito().catch((error) => {
      console.error('No se pudieron actualizar los precios guardados:', error);
      mostrarErrorFinalizarCompra(error.message || 'No se pudieron verificar los precios actuales.');
    });
  }

})();

function escapeHtml(texto) {
  if (!texto) return '';
  const div = document.createElement('div');
  div.textContent = texto;
  return div.innerHTML;
}
