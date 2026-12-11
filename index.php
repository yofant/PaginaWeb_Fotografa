<?php
$titulo_pagina = 'Bienvenida | JENI HDZ';
$meta_descripcion = 'JENI HDZ - Fotógrafa especializada en moto velocidad. Capturando la adrenalina de cada curva. Galería, paquetes y contacto.';
require_once 'includes/header.php';
?>

<section class="hero">
  <div class="container">
    <div class="hero-contenido">
      <h1>Capturando <span>momentos</span> creando <span>recuerdos</span></h1>
      <p> Capturo la emoción, la energía y los detalles que hacen único cada instante. Creando recuerdos que podrás revivir una y otra vez.</p>
      <div class="hero-buttons">
        <a href="galeria.php" class="btn btn--primary">Ver Galería</a>
        <a href="paquetes.php" class="btn btn--ghost">Conocer Paquetes</a>
      </div>
    </div>
  </div>
</section>

<section class="section" style="padding-top:var(--space-8);">
  <div class="container">
    <div class="nosotros-grid">
      <div class="nosotros-img">
        <img src="assets/uploads/jeni.jpg" alt="Moto velocidad en pista" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1577003724279-73e46c3b6ec0?w=800&q=80'">
        <div class="nosotros-overlay">JENI HDZ</div>
      </div>
      <div class="nosotros-texto">
        <h2>¿Quién es JENI HDZ?</h2>
        <p>Fotógrafa profesional con años de experiencia capturando los mejores momentos, con experiencia en fotografía deportiva de moto velocidad.</p>
        <p>Cubrimiento de eventos sociales y culturales, fotografía de retrato y sesiones personalizadas. 
Con el objetivo de que atesores los mejores momentos de tu vida.</p>
        <a href="nosotros.php" class="btn btn--primary">Conocer más</a>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">Nuestros <span class="titulo-morado">Paquetes</span></h2>
    <p class="section-subtitle">Elige el paquete que mejor se adapte a tu evento o necesidad fotográfica.</p>
    <div class="paquetes-grid">
      <div class="paquete">
        <h3>Básico</h3>
        <span class="precio">COP $40.000</span>
        <ul>
          <li>5 fotos editadas</li>
          <li>1 Foto de obsequio</li>
          <li>Marca de agua</li>
          <li>Alta resolución</li>
          <li>Entrega en 1 día</li>
        </ul>
        <a href="contacto.php" class="btn btn--ghost">Contratar</a>
      </div>
      <div class="paquete">
        <h3>Estándar</h3>
        <span class="precio">COP $70.000</span>
        <ul>
          <li>10 fotos editadas</li>
          <li>1 Foto de obsequio</li>
          <li>Marca de agua</li>
          <li>Alta resolución</li>
          <li>Entrega en 1 día</li>
        </ul>
        <a href="contacto.php" class="btn btn--ghost">Contratar</a>
      </div>
      <div class="paquete">
        <h3>Parejas</h3>
        <span class="precio">COP $120.000</span>
        <ul>
          <li>15 fotos editadas</li>
          <li>1 Foto de obsequio</li>
          <li>Marca de agua</li>
          <li>Alta resolución</li>
          <li>Entrega en 1 día</li>
        </ul>
        <a href="contacto.php" class="btn btn--ghost">Contratar</a>
      </div>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>