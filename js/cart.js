/**
 * Carrito de compras - JENI HDZ
 * Almacenamiento en localStorage y redirección a WhatsApp
 */

(function () {
  'use strict';

  let carrito = [];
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
  const cerrarCarrito = document.getElementById('cerrarCarrito');
  const listaCarrito = document.getElementById('listaCarrito');
  const totalCarrito = document.getElementById('totalCarrito');
  const contadorCarrito = document.getElementById('contadorCarrito');
  const btnWhatsApp = document.getElementById('btnWhatsApp');
  const formFinalizarCompra = document.getElementById('formFinalizarCompra');
  const errorFinalizarCompra = document.getElementById('errorFinalizarCompra');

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
    const precio = Number(item.precio);
    return Number.isFinite(precio) && precio >= 0 ? precio : null;
  }

  function guardar() {
    try {
      localStorage.setItem('jeni_carrito', JSON.stringify(carrito));
    } catch (error) {
      console.error('No se pudo guardar el carrito:', error);
      mostrarErrorFinalizarCompra('No se pudo guardar la selección en este dispositivo.');
    }
    if (carrito.length === 0 && formFinalizarCompra) {
      formFinalizarCompra.hidden = true;
      if (btnWhatsApp) btnWhatsApp.setAttribute('aria-expanded', 'false');
    }
    actualizarContador();
    renderizar();
  }

  function actualizarContador() {
    if (contadorCarrito) {
      contadorCarrito.textContent = carrito.length;
      contadorCarrito.style.display = carrito.length ? 'inline-block' : 'none';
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
      listaCarrito.innerHTML = '<p style="color:#64748b; text-align:center;">No hay fotos seleccionadas</p>';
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

        const el = document.createElement('div');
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
        tituloEl.textContent = titulo;
        const codigoEl = document.createElement('p');
        codigoEl.textContent = idFoto ? 'Código: #' + idFoto : 'Código no disponible';
        const datosEl = document.createElement('p');
        datosEl.textContent = '#' + numeroMoto + ' • Piloto #' + numeroPiloto;
        const cantidadEl = document.createElement('p');
        cantidadEl.textContent = 'Cantidad: 1';
        const precioEl = document.createElement('p');
        precioEl.textContent = precio === null
          ? 'Precio no disponible'
          : 'Precio unitario: COP $' + formatearCOP(precio);
        const subtotalEl = document.createElement('p');
        subtotalEl.textContent = precio === null
          ? 'Subtotal no disponible'
          : 'Subtotal: COP $' + formatearCOP(precio);
        info.append(tituloEl, codigoEl, datosEl, cantidadEl, precioEl, subtotalEl);

        const eliminar = document.createElement('button');
        eliminar.type = 'button';
        eliminar.className = 'eliminar-item';
        eliminar.textContent = '×';
        eliminar.setAttribute('aria-label', 'Quitar ' + titulo + ' del carrito');
        eliminar.addEventListener('click', () => window.eliminarDelCarrito(index));

        el.append(img, info, eliminar);
        listaCarrito.appendChild(el);
      });
    }

    if (totalCarrito) {
      totalCarrito.textContent = totalValido ? 'COP $' + formatearCOP(total) : 'Total no disponible';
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
      guardar();
      const btn = document.querySelector('.btn-agregar[data-id="' + foto.id + '"]');
      if (btn) {
        btn.classList.add('agregado');
        btn.textContent = '✓';
        setTimeout(() => {
          btn.classList.remove('agregado');
          btn.textContent = '+';
        }, 1200);
      }
    } else {
      alert('Esta foto ya está en su selección.');
    }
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
    btnWhatsApp.addEventListener('click', function () {
      if (carrito.length === 0) {
        mostrarErrorFinalizarCompra('Seleccione al menos una foto antes de continuar.');
        return;
      }

      if (carrito.some((foto) => !obtenerIdFoto(foto) || obtenerPrecio(foto) === null)) {
        mostrarErrorFinalizarCompra('Hay una foto con datos incompletos o precio no válido. Quítela y agréguela de nuevo.');
        return;
      }

      if (formFinalizarCompra) {
        if (errorFinalizarCompra) errorFinalizarCompra.hidden = true;
        formFinalizarCompra.hidden = false;
        btnWhatsApp.setAttribute('aria-expanded', 'true');
        var nombreClienteEl = document.getElementById('nombreCliente');
        if (nombreClienteEl) nombreClienteEl.focus();
      }
    });
  }

  if (formFinalizarCompra) {
    formFinalizarCompra.addEventListener('submit', async function (event) {
      event.preventDefault();
      const btnEnviar = formFinalizarCompra.querySelector('button[type="submit"]');
      if (!btnEnviar) {
        mostrarErrorFinalizarCompra('No se encontró el botón para continuar con la compra.');
        return;
      }
      if (btnEnviar.disabled) return;

      const datosFormulario = new FormData(formFinalizarCompra);
      btnEnviar.disabled = true;
      btnEnviar.textContent = 'Conectando con WhatsApp...';
      if (errorFinalizarCompra) errorFinalizarCompra.hidden = true;

      try {
        await finalizarCompra({
          nombre: String(datosFormulario.get('nombre') || '').trim(),
          email: String(datosFormulario.get('email') || '').trim(),
          whatsapp: String(datosFormulario.get('whatsapp') || '').trim()
        });
      } finally {
        btnEnviar.disabled = false;
        btnEnviar.textContent = 'Continuar a WhatsApp';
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
    if (!errorFinalizarCompra) return;
    errorFinalizarCompra.textContent = mensaje;
    errorFinalizarCompra.hidden = false;
  }

  function actualizarPanelAbierto(abierto) {
    if (!panelCarrito) return;
    panelCarrito.classList.toggle('abierto', abierto);
    panelCarrito.setAttribute('aria-hidden', String(!abierto));
    if (btnCarrito) {
      btnCarrito.setAttribute('aria-expanded', String(abierto));
      if (!abierto) btnCarrito.focus();
    }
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

  // Clic fuera del panel para cerrar
  document.addEventListener('click', function (e) {
    if (panelCarrito && panelCarrito.classList.contains('abierto')) {
      if (!panelCarrito.contains(e.target) && (!btnCarrito || !btnCarrito.contains(e.target))) {
        actualizarPanelAbierto(false);
      }
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && panelCarrito && panelCarrito.classList.contains('abierto')) {
      actualizarPanelAbierto(false);
    }
  });

  // Inicializar
  actualizarContador();
  renderizar();
  if (errorInicialCarrito) mostrarErrorFinalizarCompra(errorInicialCarrito);

})();

function formatearCOP(valor) {
  const num = Number(valor);
  if (!Number.isFinite(num)) return '—';
  return new Intl.NumberFormat('es-CO', {
    maximumFractionDigits: 0
  }).format(num);
}

function escapeHtml(texto) {
  if (!texto) return '';
  const div = document.createElement('div');
  div.textContent = texto;
  return div.innerHTML;
}
