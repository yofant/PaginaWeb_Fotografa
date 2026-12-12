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
      <?php if (!empty($evento['descripcion'])): ?>
        <p class="evento-detalle-descripcion"><?php echo htmlspecialchars($evento['descripcion'], ENT_QUOTES, 'UTF-8'); ?></p>
      <?php endif; ?>
      <?php if ($esFotografa): ?>
        <div class="evento-detalle-acciones">
          <button type="button" class="btn btn--primary btn-editar-evento" data-id="<?php echo (int) $evento['id']; ?>">✏️ Editar evento</button>
        </div>
      <?php endif; ?>
    </div>
  </div>

</article>

<section class="evento-carpetas" id="exploradorCarpetas"
         data-evento-id="<?php echo (int) $evento['id']; ?>"
         data-carpeta-id="<?php echo htmlspecialchars((string) $carpetaInicial, ENT_QUOTES, 'UTF-8'); ?>"
         aria-label="Carpetas del evento">
  <div class="carpetas-toolbar">
    <div class="carpetas-ruta">
      <button type="button" class="btn btn--ghost" id="btnVolverCarpeta" hidden>← Volver atrás</button>
      <nav id="migasCarpetas" class="migas-carpetas" aria-label="Ruta de carpetas"></nav>
    </div>
    <?php if ($esFotografa): ?>
      <div class="carpetas-acciones">
        <button type="button" class="btn btn--ghost" id="btnNuevaCarpeta">+ Crear carpeta</button>
        <button type="button" class="btn btn--primary btn-agregar-foto-evento"
                data-id="<?php echo (int) $evento['id']; ?>"
                data-subcarpeta-id="" hidden>+ Subir foto aquí</button>
        <p class="folder-upload-hint" id="indicacionSubirCarpeta" role="status">Entra a una carpeta para subir fotos.</p>
      </div>
      <form class="form-carpeta" id="formCarpeta" hidden>
        <label for="nombreCarpeta" id="etiquetaNombreCarpeta">Nombre de la carpeta</label>
        <input type="text" id="nombreCarpeta" maxlength="150" required>
        <button class="btn btn--primary" id="btnGuardarCarpeta" type="submit">Guardar</button>
        <button class="btn btn--ghost" id="btnCancelarCarpeta" type="button">Cancelar</button>
      </form>
      <p class="alerta" id="mensajeCarpetas" role="status" aria-live="polite" hidden></p>
    <?php endif; ?>
  </div>
  <div class="carpetas-grid" id="carpetasGrid"></div>
</section>

<h3 class="evento-galeria-titulo" id="tituloFotosCarpeta">Entra a una carpeta para ver sus fotos</h3>

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Event",
  "name": <?php echo json_encode($evento['nombre'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
  "description": <?php echo json_encode($evento['descripcion'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
  "organizer": {
    "@type": "Person",
    "name": "JENI HDZ",
    "email": "jeni@jenihdz.com"
  }
}
</script>
