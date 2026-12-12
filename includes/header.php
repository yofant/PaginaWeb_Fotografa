<?php
require_once __DIR__ . '/../php/config.php';
$autenticado = !empty($_SESSION['usuario_id']);
$esFotografa = $autenticado && in_array($_SESSION['usuario_rol'] ?? '', ['fotografa', 'admin'], true);
$nombre_usuario = $_SESSION['usuario_nombre'] ?? null;

// Evitar caché del navegador para que los cambios se reflejen inmediatamente
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#0a0a0a">
  <title><?php echo isset($titulo_pagina) ? htmlspecialchars($titulo_pagina) : 'JENI HDZ'; ?> - Fotografía Moto Velocidad</title>
  <meta name="description" content="<?php echo isset($meta_descripcion) ? htmlspecialchars($meta_descripcion) : 'JENI HDZ - Fotógrafa especializada en moto velocidad. Galería, paquetes y contacto.'; ?>">
  <meta name="csrf-token" content="<?php echo generar_token_csrf(); ?>">
  <!-- Open Graph -->
  <meta property="og:title" content="<?php echo isset($titulo_pagina) ? htmlspecialchars($titulo_pagina) : 'JENI HDZ'; ?> - Fotografía Moto Velocidad">
  <meta property="og:description" content="<?php echo isset($meta_descripcion) ? htmlspecialchars($meta_descripcion) : 'JENI HDZ - Fotógrafa especializada en moto velocidad. Galería, paquetes y contacto.'; ?>">
  <meta property="og:type" content="website">
  <?php
    $es_seguro = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $protocolo = $es_seguro ? 'https://' : 'http://';
  ?>
  <meta property="og:url" content="<?php echo htmlspecialchars($protocolo . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '')); ?>">
  <meta property="og:image" content="<?php echo htmlspecialchars(APP_URL . '/assets/images/og-image.jpg'); ?>">
  <meta property="og:locale" content="es_CO">
  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo isset($titulo_pagina) ? htmlspecialchars($titulo_pagina) : 'JENI HDZ'; ?> - Fotografía Moto Velocidad">
  <meta name="twitter:description" content="<?php echo isset($meta_descripcion) ? htmlspecialchars($meta_descripcion) : 'JENI HDZ - Fotógrafa especializada en moto velocidad.'; ?>">
  <!-- Favicon (SVG inline) -->
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏍️</text></svg>">
  <link rel="apple-touch-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏍️</text></svg>">
  <link rel="stylesheet" href="css/style.css?v=6">
  <link rel="stylesheet" href="css/responsive.css?v=3">
  <noscript><div class="alerta alerta-error">JavaScript es requerido para usar esta página.</div></noscript>
  <!-- Google Analytics (reemplazar G-XXXXXXXXXX con tu ID real) -->
  <!-- <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'G-XXXXXXXXXX');
  </script> -->
  <!-- Schema.org JSON-LD -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "LocalBusiness",
    "name": "JENI HDZ - Fotografía Moto Velocidad",
    "description": "Fotógrafa especializada en moto velocidad. Cobertura de eventos, sesiones privadas y paquetes fotográficos.",
    "url": "<?php echo htmlspecialchars(APP_URL); ?>",
    "telephone": "+573125879821",
    "email": "jeni@jenihdz.com",
    "address": {
      "@type": "PostalAddress",
      "addressCountry": "CO"
    },
    "image": "<?php echo htmlspecialchars(APP_URL . '/assets/images/og-image.jpg'); ?>",
    "priceRange": "$$"
  }
  </script>
</head>
<body class="no-seleccion">

  <a href="#contenido-principal" class="skip-link">Saltar al contenido principal</a>

  <div class="bloqueo-pantalla" id="bloqueoPantalla">
    <span>📸</span>
    <div>
      <strong>Capturas de pantalla desactivadas</strong>
      <p style="margin:0; font-size:0.95rem; opacity:0.9;">Las imágenes están protegidas con marca de agua</p>
    </div>
  </div>

  <header>
    <div class="nav-wrap">
      <a href="index.php" class="logo">JENI<span>HDZ</span></a>
      <ul class="nav-links" id="navLinks">
        <li><a href="index.php">Bienvenida</a></li>
        <li><a href="nosotros.php">Nosotros</a></li>
        <li><a href="paquetes.php">Paquetes</a></li>
        <li><a href="galeria.php">Galería</a></li>
        <li><a href="eventos.php">Eventos</a></li>
        <li><a href="contacto.php">Contacto</a></li>
        <?php if ($autenticado): ?>
          <li><a href="subir-fotos.php" class="btn btn--primary" style="padding:var(--space-2) var(--space-5); font-size:0.9rem;">Subir Fotos</a></li>
          <li><a href="#" onclick="cerrarSesion()" class="btn btn--danger" style="padding:var(--space-2) var(--space-5); font-size:0.9rem;">Cerrar sesión</a></li>
        <?php else: ?>
          <li><a href="login.php" class="btn btn--primary" style="padding:var(--space-2) var(--space-5); font-size:0.9rem;">Iniciar sesión</a></li>
        <?php endif; ?>
      </ul>
      <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Menú móvil" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </header>

  <?php if (!$esFotografa): ?>
    <!-- Carrito flotante -->
    <button type="button" class="carrito-fijo" id="btnCarrito" title="Ver carrito" aria-label="Abrir carrito" aria-controls="panelCarrito" aria-expanded="false">
      <span class="carrito-icono">🛒</span>
      <span class="carrito-contador" id="contadorCarrito">0</span>
    </button>

    <div class="carrito-backdrop" id="carritoBackdrop" aria-hidden="true"></div>

    <!-- Panel carrito -->
    <div class="panel-carrito" id="panelCarrito" role="dialog" aria-modal="true" aria-labelledby="tituloCarrito" aria-hidden="true">
      <div class="panel-header">
        <div class="panel-titulo">
          <div class="panel-heading-row">
            <button type="button" class="volver-carrito" id="volverCarrito" hidden>← Volver al carrito</button>
            <h3 id="tituloCarrito" tabindex="-1">Tu selección</h3>
          </div>
          <span class="panel-contador" id="resumenCantidadCarrito">0 fotos seleccionadas</span>
        </div>
        <button type="button" class="cerrar-panel" id="cerrarCarrito" aria-label="Cerrar carrito">&times;</button>
      </div>
      <section class="vista-carrito" id="vistaCarrito" aria-label="Fotos seleccionadas">
        <div class="lista-carrito" id="listaCarrito">
          <div class="carrito-vacio">
            <span class="carrito-vacio-icono" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none">
                <path d="M5 8.5h14l1 12H4l1-12Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                <path d="M9 9V6a3 3 0 0 1 6 0v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
              </svg>
            </span>
            <h4>Tu selección está vacía</h4>
            <p>Explora la galería y agrega tus fotos favoritas.</p>
            <a class="carrito-vacio-enlace" href="galeria.php">Explorar galería</a>
          </div>
        </div>
        <div class="panel-footer">
          <div class="total-carrito">
            <div class="total-carrito-etiqueta">
              <span>Resumen de compra</span>
              <strong>Total</strong>
            </div>
            <strong id="totalCarrito" aria-live="polite">COP $0</strong>
          </div>
          <p id="errorCarrito" class="alerta alerta-error carrito-error" role="alert" aria-live="polite" hidden></p>
          <button type="button" class="btn-whatsapp" id="btnWhatsApp" aria-expanded="false" aria-controls="formFinalizarCompra">
            <span aria-hidden="true">💬</span> Finalizar en WhatsApp
          </button>
        </div>
      </section>
      <section class="vista-finalizar" id="vistaFinalizar" aria-label="Datos para finalizar la compra" hidden>
        <div class="checkout-resumen" aria-live="polite">
          <span id="checkoutCantidad">0 fotos seleccionadas</span>
          <strong id="checkoutTotal">COP $0</strong>
        </div>
        <div class="checkout-error-slot">
          <p id="errorFinalizarCompra" class="alerta alerta-error checkout-error" role="alert" aria-live="polite" hidden></p>
        </div>
        <form id="formFinalizarCompra" novalidate>
          <div class="checkout-campos">
            <div class="form-group">
              <label for="nombreCliente">Nombre</label>
              <input type="text" id="nombreCliente" name="nombre" required autocomplete="name">
            </div>
            <div class="form-group">
              <label for="emailCliente">Correo electrónico (opcional)</label>
              <input type="email" id="emailCliente" name="email" autocomplete="email">
            </div>
            <div class="form-group">
              <label for="whatsappCliente">Número de WhatsApp</label>
              <input type="tel" id="whatsappCliente" name="whatsapp" required autocomplete="tel" inputmode="tel" pattern="[0-9()+ -]{7,24}" maxlength="24">
            </div>
          </div>
          <button type="submit" class="btn-whatsapp btn-whatsapp-finalizar">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M20.52 3.48A11.85 11.85 0 0 0 12.08 0C5.5 0 .15 5.35.15 11.93c0 2.1.55 4.15 1.6 5.96L.05 24l6.27-1.65a11.9 11.9 0 0 0 5.76 1.47h.01c6.57 0 11.92-5.35 11.92-11.93 0-3.19-1.24-6.18-3.49-8.41ZM12.09 21.8a9.9 9.9 0 0 1-5.04-1.38l-.36-.21-3.73.98 1-3.64-.24-.37a9.84 9.84 0 0 1-1.51-5.25c0-5.45 4.43-9.88 9.89-9.88 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 0 1 2.89 6.99c0 5.45-4.43 9.86-9.89 9.86Zm5.42-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.23-.64.08-.3-.15-1.26-.47-2.4-1.48-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.61-.91-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.06 2.88 1.21 3.08c.15.2 2.09 3.2 5.07 4.49.71.3 1.26.49 1.69.62.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
            </svg>
            <span>Continuar a WhatsApp</span>
          </button>
        </form>
      </section>
    </div>
  <?php endif; ?>

  <main id="contenido-principal">