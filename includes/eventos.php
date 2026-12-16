<?php if (!$evento): ?>
<section class="eventos-seccion" aria-label="Eventos">
  <?php if ($esFotografa): ?>
    <div class="eventos-seccion-heading">
      <button type="button" class="btn btn--primary" id="btnNuevoEvento">+ Nuevo evento</button>
    </div>
  <?php endif; ?>

  <?php if ($errorEventos): ?>
    <p class="alerta alerta-error" role="alert">No fue posible cargar los eventos. Inténtalo de nuevo más tarde.</p>
  <?php elseif (empty($eventos)): ?>
    <p class="vacio">Aún no hay eventos registrados.</p>
  <?php else: ?>
    <div class="eventos-grid" id="eventosGrid">
      <?php foreach ($eventos as $ev): ?>
        <?php $urlPortada = url_imagen_portada_evento($ev['imagen_portada'] ?? ''); ?>
        <article class="evento-card" data-id="<?php echo (int) $ev['id']; ?>">
          <div class="evento-imagen">
            <a href="galeria.php?evento=<?php echo (int) $ev['id']; ?>" aria-label="Ver evento <?php echo htmlspecialchars($ev['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
              <?php if ($urlPortada !== ''): ?>
                <img src="<?php echo htmlspecialchars($urlPortada, ENT_QUOTES, 'UTF-8'); ?>"
                     alt="<?php echo htmlspecialchars($ev['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                     loading="lazy"
                     onerror="this.remove();">
              <?php else: ?>
                <span class="evento-imagen-placeholder" aria-hidden="true">🏁</span>
              <?php endif; ?>
            </a>
            <?php if ($esFotografa): ?>
              <div class="evento-acciones">
                <button type="button" class="btn-editar-evento" data-id="<?php echo (int) $ev['id']; ?>" aria-label="Editar evento <?php echo htmlspecialchars($ev['nombre'], ENT_QUOTES, 'UTF-8'); ?>" title="Editar">✏️</button>
                <button type="button" class="btn-eliminar-evento" data-id="<?php echo (int) $ev['id']; ?>" aria-label="Eliminar evento <?php echo htmlspecialchars($ev['nombre'], ENT_QUOTES, 'UTF-8'); ?>" title="Eliminar">🗑️</button>
              </div>
            <?php endif; ?>
          </div>
          <a class="evento-info" href="galeria.php?evento=<?php echo (int) $ev['id']; ?>">
            <h3><?php echo htmlspecialchars($ev['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p class="evento-descripcion"><?php echo htmlspecialchars($ev['descripcion'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
          </a>
          <?php if ($esFotografa): ?>
            <div class="evento-card-admin">
              <button type="button" class="btn btn--ghost btn-agregar-foto-evento" data-id="<?php echo (int) $ev['id']; ?>">+ Agregar foto</button>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($esFotografa): ?>
  <div id="modalEvento" class="modal-evento" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="tituloModalEvento">
    <div class="modal-evento-contenido">
      <button type="button" class="cerrar-modal-evento" id="cerrarModalEvento" aria-label="Cerrar">&times;</button>
      <h3 id="tituloModalEvento">Nuevo evento</h3>
      <form id="formEvento">
        <input type="hidden" id="eventoId" name="id">
        <input type="hidden" id="eventoAccion" name="accion" value="crear">
        <div class="form-group">
          <label for="eventoNombre">Nombre del evento</label>
          <input type="text" id="eventoNombre" name="nombre" required placeholder="Ej: Gran Premio de México 2026">
        </div>
        <div class="form-group">
          <label for="eventoDescripcion">Descripción</label>
          <textarea id="eventoDescripcion" name="descripcion" rows="3" placeholder="Describe el evento..."></textarea>
        </div>
        <div class="form-group">
          <label for="eventoImagenPortada">Imagen de portada</label>
          <input type="file" id="eventoImagenPortada" name="imagen_portada" accept="image/jpeg, image/png, image/webp">
          <input type="hidden" id="eventoImagenPortadaNombre" name="imagen_portada_nombre" value="">
          <div id="vistaPreviaPortada" class="vista-previa-portada" aria-live="polite"></div>
          <small>Formatos: JPG, PNG, WEBP. Máx. 20 MB.</small>
        </div>
        <div class="form-group">
          <label class="checkbox-label">
            <input type="checkbox" id="eventoActivo" name="activo" value="1" checked>
            <span>Evento activo</span>
          </label>
        </div>
        <div id="mensajeEvento" class="alerta" style="display:none;" role="alert"></div>
        <div class="modal-botones">
          <button type="button" id="btnCancelarEvento" class="btn btn--ghost">Cancelar</button>
          <button type="submit" class="btn btn--primary" id="btnGuardarEvento">Guardar evento</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modalAgregarFotoEvento" class="modal-evento" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="tituloModalAgregarFoto">
    <div class="modal-evento-contenido">
      <button type="button" class="cerrar-modal-evento" id="cerrarModalAgregarFoto" aria-label="Cerrar">&times;</button>
      <h3 id="tituloModalAgregarFoto">Agregar foto al evento</h3>
      <form id="formAgregarFotoEvento">
        <input type="hidden" id="fotoEventoId" name="evento_id">
        <input type="hidden" id="fotoSubcarpetaId" name="subcarpeta_id">
        <div class="form-group">
          <label>Selecciona fotos desde</label>
          <div class="selector-origen-fotos__botones">
            <button type="button" id="btnAgregarFotoGaleria" class="btn btn--primary">Galería</button>
            <button type="button" id="btnAgregarFotoArchivos" class="btn btn--ghost">Archivos</button>
          </div>
          <input type="file" id="agregarFotoArchivoGaleria" name="foto[]" accept="image/*" multiple hidden>
          <input type="file" id="agregarFotoArchivoArchivos" name="foto[]" accept="*/*" multiple hidden>
          <p id="resumenArchivosEvento" class="selector-origen-fotos__resumen" aria-live="polite">Aún no has seleccionado fotos.</p>
        </div>
        <div class="form-group"><label for="agregarFotoTitulo">Título de la foto</label><input type="text" id="agregarFotoTitulo" name="titulo" required placeholder="Título de la foto"></div>
        <div class="form-group"><label for="agregarFotoDescripcion">Descripción</label><textarea id="agregarFotoDescripcion" name="descripcion" rows="2" placeholder="Describe la foto..."></textarea></div>
        <div class="form-group"><label for="agregarFotoColor">Color predominante</label><input type="text" id="agregarFotoColor" name="color_predominante" placeholder="Ej: Rojo, Negro"></div>
        <div class="form-group"><label for="agregarFotoNumeroMoto">Número de moto</label><input type="text" id="agregarFotoNumeroMoto" name="numero_moto" placeholder="Ej: 12"></div>
        <div class="form-group"><label for="agregarFotoNumeroPiloto">Número de piloto</label><input type="text" id="agregarFotoNumeroPiloto" name="numero_piloto" placeholder="Ej: 93"></div>
        <div class="form-group"><label for="agregarFotoFecha">Fecha de la foto</label><input type="date" id="agregarFotoFecha" name="fecha_foto"></div>
        <div class="form-group"><label for="agregarFotoPrecio">Precio (COP)</label><input type="text" id="agregarFotoPrecio" name="precio" inputmode="numeric" data-price-input autocomplete="off" placeholder="Ej. 10.000"></div>
        <div id="mensajeAgregarFoto" class="alerta" style="display:none;" role="alert"></div>
        <div class="modal-botones">
          <button type="button" id="btnCancelarAgregarFoto" class="btn btn--ghost">Cancelar</button>
          <button type="submit" class="btn btn--primary">Subir fotos al evento</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>
