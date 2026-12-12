<div class="evento-detalle-nav">
  <a href="galeria.php" class="btn btn--ghost">← Volver a la galería</a>
</div>
<article class="evento-detalle" id="eventoDetalle" data-evento-id="<?php echo (int) $evento['id']; ?>">
  <div class="evento-detalle-header">
    <div class="evento-detalle-imagen">
      <?php $urlPortadaEvento = url_imagen_portada_evento($evento['imagen_portada'] ?? ''); ?>
      <?php if ($urlPortadaEvento !== ''): ?>
        <img src="<?php echo htmlspecialchars($urlPortadaEvento, ENT_QUOTES, 'UTF-8'); ?>"
             alt="<?php echo htmlspecialchars($evento['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
             onerror="this.remove();">
      <?php else: ?>
        <div class="evento-imagen-placeholder" role="img" aria-label="Sin imagen de portada">🏁</div>
      <?php endif; ?>
    </div>
    <div class="evento-detalle-info">
      <h2 class="section-title"><?php echo htmlspecialchars($evento['nombre'], ENT_QUOTES, 'UTF-8'); ?></h2>
      <div class="evento-detalle-meta">
        <span class="evento-detalle-badge"><?php echo htmlspecialchars($evento['pais'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
        <span>📅 <?php echo htmlspecialchars(date('d \d\e F \d\e Y', strtotime($evento['fecha'])), ENT_QUOTES, 'UTF-8'); ?></span>
        <span>🏁 <?php echo htmlspecialchars($evento['circuito'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
      <?php if (!empty($evento['descripcion'])): ?>
        <p class="evento-detalle-descripcion"><?php echo htmlspecialchars($evento['descripcion'], ENT_QUOTES, 'UTF-8'); ?></p>
      <?php endif; ?>
      <?php if ($esFotografa): ?>
        <div class="evento-detalle-acciones">
          <button type="button" class="btn btn--primary btn-editar-evento" data-id="<?php echo (int) $evento['id']; ?>">✏️ Editar evento</button>
          <a class="btn btn--ghost" id="btnAgregarFotoEvento" href="subir-fotos.php?evento_id=<?php echo (int) $evento['id']; ?>">+ Agregar foto</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($subcarpetas)): ?>
    <h3 class="evento-galeria-titulo">Categorías del evento</h3>
    <div class="subcarpetas-grid" id="subcarpetasGrid">
      <button class="subcarpeta-btn activo" data-subcarpeta="" type="button">Todas las fotos</button>
      <?php foreach ($subcarpetas as $sub): ?>
        <button class="subcarpeta-btn" data-subcarpeta="<?php echo (int) $sub['id']; ?>" type="button"><?php echo htmlspecialchars($sub['nombre'], ENT_QUOTES, 'UTF-8'); ?></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($esFotografa): ?>
    <div class="gestion-subcarpetas" id="gestionSubcarpetas">
      <button class="btn btn--ghost" id="btnNuevaSubcarpeta" type="button">+ Nueva subcarpeta</button>
      <div id="formSubcarpeta" class="form-subcarpeta" hidden>
        <div class="form-group">
          <label for="nuevaSubcarpetaNombre">Nombre de la subcarpeta</label>
          <input type="text" id="nuevaSubcarpetaNombre" placeholder="Ej: Manga 1, Pits, Premiación">
        </div>
        <div class="form-group">
          <label for="nuevaSubcarpetaDescripcion">Descripción (opcional)</label>
          <input type="text" id="nuevaSubcarpetaDescripcion" placeholder="Descripción breve">
        </div>
        <div class="evento-detalle-acciones">
          <button class="btn btn--primary" id="btnGuardarSubcarpeta" type="button">Crear subcarpeta</button>
          <button class="btn btn--ghost" id="btnCancelarSubcarpeta" type="button">Cancelar</button>
        </div>
      </div>
    </div>
  <?php endif; ?>
</article>

<h3 class="evento-galeria-titulo">Fotos del evento</h3>

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Event",
  "name": <?php echo json_encode($evento['nombre'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
  "startDate": <?php echo json_encode($evento['fecha']); ?>,
  "location": {
    "@type": "Place",
    "name": <?php echo json_encode($evento['circuito'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
    "address": {
      "@type": "PostalAddress",
      "addressCountry": <?php echo json_encode($evento['pais'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>
    }
  },
  "description": <?php echo json_encode($evento['descripcion'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
  "organizer": {
    "@type": "Person",
    "name": "JENI HDZ",
    "email": "jeni@jenihdz.com"
  }
}
</script>
