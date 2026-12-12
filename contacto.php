<?php
$titulo_pagina = 'Contacto | JENI HDZ';
$meta_descripcion = 'Contacta a JENI HDZ para cotizaciones de paquetes fotográficos, cobertura de eventos de moto velocidad y compra de fotos de galería.';
require_once 'includes/header.php';
?>

<section class="section" style="padding-top:calc(var(--space-12) + 76px);">
  <div class="container">
    <h2 class="section-title">Contáctanos</h2>
    <p class="section-subtitle">¿Tienes un evento de moto velocidad o deseas contratar un paquete? Escríbenos.</p>
    <div class="contacto-grid">
      <div class="contacto-info">
        <h2>JENI HDZ</h2>
        <p>Fotógrafa especializada en moto velocidad. Cobertura de eventos, sesiones privadas y paquetes fotográficos personalizados.</p>
        <div class="datos-contacto">
          <h4>Correo electrónico</h4>
          <p>Hernandezcatherine132002@gmail.com</p>
          <h4>Teléfono</h4>
          <p>+57 312 5879821 </p>
          <h4>WhatsApp</h4>
          <p><a href="https://wa.me/573125879821">+57 312 5879821</a></p>
          <h4>Ubicación</h4>
          <p>Ciudad de México, México</p>
        </div>
      </div>
      <div class="formulario-contacto">
        <form id="formContacto" novalidate>
          <div class="campo-anti-spam" aria-hidden="true">
            <label for="website">Website</label>
            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
          </div>
          <div class="form-group">
            <label for="nombre">Nombre completo</label>
            <input type="text" id="nombre" name="nombre" required maxlength="150" autocomplete="name" placeholder="Tu nombre">
          </div>
          <div class="form-group">
            <label for="email">Correo electrónico</label>
            <input type="email" id="email" name="email" required maxlength="150" autocomplete="email" placeholder="tu@correo.com">
          </div>
          <div class="form-group">
            <label for="telefono">Teléfono / WhatsApp</label>
            <input type="tel" id="telefono" name="telefono" required maxlength="30" autocomplete="tel" inputmode="tel" pattern="[0-9+(). -]{7,30}" placeholder="+57 312 587 9821">
          </div>
          <div class="form-group">
            <label for="asunto">Asunto</label>
            <select id="asunto" name="asunto" required>
              <option value="">Seleccionar</option>
              <option value="cotizacion">Cotización de paquete</option>
              <option value="evento">Cobertura de evento</option>
              <option value="galeria">Compra de fotos de galería</option>
              <option value="otro">Otro</option>
            </select>
          </div>
          <div class="form-group">
            <label for="mensaje">Mensaje</label>
            <textarea id="mensaje" name="mensaje" rows="5" required maxlength="5000" placeholder="Cuéntanos qué necesitas..."></textarea>
          </div>
          <div class="form-group terminos-group" style="display:flex; align-items:flex-start; gap:var(--space-3); padding:var(--space-3) 0; border-top:1px solid var(--color-border); margin-top:var(--space-4);">
            <input type="checkbox" id="terminos" name="terminos" required style="margin-top:0.15rem;">
            <label for="terminos" style="font-size:0.9rem; color:var(--color-text-secondary); line-height:1.5; margin:0;">
              Acepto los <a href="docs/terminos-condiciones.php" style="color:var(--color-primary-light); text-decoration:underline;" target="_blank">Términos y Condiciones</a>, el <a href="docs/aviso-privacidad.php" style="color:var(--color-primary-light); text-decoration:underline;" target="_blank">Aviso de Privacidad</a> y declaro que seré el piloto que comprará las fotografías seleccionadas.
            </label>
          </div>
          <button type="submit" class="btn btn--primary" id="btnEnviarContacto" style="width:100%;">Enviar mensaje</button>
        </form>
        <div id="respuestaContacto" class="respuesta-contacto" style="margin-top:var(--space-4);" role="status" aria-live="polite"></div>
      </div>
    </div>
  </section>

<script>
  (function () {
    const form = document.getElementById('formContacto');
    const button = document.getElementById('btnEnviarContacto');
    const responseBox = document.getElementById('respuestaContacto');
    if (!form || !button || !responseBox) return;

    function showMessage(message, isError) {
      responseBox.replaceChildren();
      const notice = document.createElement('div');
      notice.className = isError ? 'alerta alerta-error' : 'alerta alerta-exito';
      notice.textContent = message;
      responseBox.appendChild(notice);
    }

    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      if (button.disabled) return;

      const nombre = document.getElementById('nombre');
      const email = document.getElementById('email');
      const telefono = document.getElementById('telefono');
      const asunto = document.getElementById('asunto');
      const mensaje = document.getElementById('mensaje');
      const terminos = document.getElementById('terminos');
      const phoneDigits = telefono.value.replace(/\D/g, '');

      [nombre, email, telefono, asunto, mensaje].forEach((input) => { input.value = input.value.trim(); });
      if (!nombre.value || !email.value || !telefono.value || !asunto.value || !mensaje.value) {
        showMessage('Completa todos los campos obligatorios antes de continuar.', true);
        const firstEmpty = [nombre, email, telefono, asunto, mensaje].find((input) => !input.value);
        if (firstEmpty) firstEmpty.focus();
        return;
      }
      if (!email.checkValidity()) {
        showMessage('Escribe un correo electrónico válido.', true);
        email.focus();
        return;
      }
      if (!telefono.checkValidity() || phoneDigits.length < 7 || phoneDigits.length > 15) {
        showMessage('Escribe un teléfono válido con código de país si aplica.', true);
        telefono.focus();
        return;
      }
      if (!terminos.checked) {
        showMessage('Acepta los términos y el aviso de privacidad para continuar.', true);
        terminos.focus();
        return;
      }

      const originalLabel = button.textContent;
      button.disabled = true;
      button.textContent = 'Enviando...';
      responseBox.replaceChildren();

      const data = Object.fromEntries(new FormData(form).entries());
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      data.csrf_token = csrfMeta ? csrfMeta.content : '';

      try {
        const response = await fetch('php/contacto.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify(data)
        });
        const result = await response.json();
        if (!response.ok || !result.exito) {
          throw new Error(result.mensaje || 'No se pudo registrar la consulta.');
        }

        const whatsapp = new URL(result.whatsapp_url);
        if (
          whatsapp.protocol !== 'https:'
          || whatsapp.hostname !== 'wa.me'
          || !/^[1-9]\d{7,14}$/.test(whatsapp.pathname.replace(/^\/+/, ''))
          || !whatsapp.searchParams.has('text')
        ) {
          throw new Error('El servidor devolvió un enlace de WhatsApp no válido.');
        }

        form.reset();
        showMessage(result.mensaje || 'Consulta registrada. Abre WhatsApp para enviarla.', false);
        button.textContent = 'Abriendo WhatsApp...';
        window.location.assign(whatsapp.href);
      } catch (error) {
        console.error('Error al enviar el formulario de contacto:', error);
        showMessage(error.message || 'No se pudo conectar con el servidor. Inténtalo nuevamente.', true);
      } finally {
        button.disabled = false;
        button.textContent = originalLabel;
      }
    });
  })();
</script>

<?php require_once 'includes/footer.php'; ?>