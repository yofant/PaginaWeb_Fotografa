<?php
$titulo_pagina = 'Galería | JENI HDZ';
$meta_descripcion = 'Galería de fotografías de moto velocidad de JENI HDZ. Filtra por color, número de moto, piloto, fecha y evento. Compra tus fotos favoritas.';
require_once 'includes/header.php';
?>

<section class="section" style="padding-top:calc(var(--space-12) + 76px);">
  <div class="container">
    <h2 class="section-title">Galería <span class="titulo-morado">de Moto Velocidad</span></h2>
    <p class="section-subtitle"><?php echo $esFotografa ? 'Selecciona las fotos que deseas administrar.' : 'Selecciona las fotos que deseas comprar. Al finalizar serás redirigido/a a WhatsApp.'; ?></p>
    

    <div class="filtros-panel">
      <h3>Filtrar fotos</h3>
      <div class="filtros-selects">
        <input type="search" id="filtroTexto" class="select-filtro" placeholder="Título o descripción" aria-label="Buscar en título o descripción">
        <select id="filtroColor" class="select-filtro" aria-label="Color predominante"><option value="">Todos los colores</option></select>
        <select id="filtroMoto" class="select-filtro" aria-label="Número de moto"><option value="">Todas las motos</option></select>
        <select id="filtroPiloto" class="select-filtro" aria-label="Número de piloto"><option value="">Todos los pilotos</option></select>
        <input type="date" id="filtroFecha" class="select-filtro" aria-label="Fecha de la foto">
        <select id="filtroEvento" class="select-filtro" aria-label="Evento"><option value="">Todos los eventos</option></select>
        <select id="filtroSubcarpeta" class="select-filtro" aria-label="Subcarpeta"><option value="">Todas las subcarpetas</option></select>
        <input type="number" id="filtroPrecioMin" class="select-filtro" min="0" step="0.01" placeholder="Precio mínimo (COP)" aria-label="Precio mínimo en COP">
        <input type="number" id="filtroPrecioMax" class="select-filtro" min="0" step="0.01" placeholder="Precio máximo (COP)" aria-label="Precio máximo en COP">
        <button type="button" id="btnLimpiarFiltros" class="btn-limpiar-filtros">Limpiar filtros / Ver todas</button>
      </div>
      <p id="mensajeFiltros" class="alerta alerta-error" role="alert" style="display:none;"></p>
    </div>

    <div class="galeria-grid" id="galeriaGrid"></div>
    <div id="contenedorVacio" class="vacio" style="display:none;">No se encontraron fotos con esos filtros.</div>
  </div>
</section>

<?php if ($esFotografa): ?>
  <!-- Barra de acciones para selección múltiple -->
  <div id="barraAcciones" class="barra-acciones" style="display:none;">
    <span id="contadorSeleccion">0 seleccionadas</span>
    <button type="button" id="btnSeleccionarTodo" class="btn btn--ghost">Seleccionar todo</button>
    <button type="button" id="btnEliminarSeleccionadas" class="btn btn--danger">Eliminar seleccionadas</button>
    <button type="button" id="btnDeseleccionarTodo" class="btn btn--ghost">Deseleccionar todo</button>
  </div>

  <!-- Modal de confirmación de eliminación -->
  <div id="modalEliminar" class="modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminar">
    <div class="modal-contenido">
      <h3 id="tituloModalEliminar">Eliminar fotos</h3>
      <p id="textoConfirmacion">¿Está segura de eliminar <span id="contadorModal">0</span> foto(s)?</p>
      <p class="texto-advertencia">Esta acción no se puede deshacer.</p>
      <div class="modal-botones">
        <button type="button" id="btnCancelarEliminar" class="btn btn--ghost">Cancelar</button>
        <button type="button" id="btnConfirmarEliminar" class="btn btn--danger">Eliminar definitivamente</button>
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- Lightbox (previsualización completa) -->
<div id="lightbox" class="lightbox" style="display:none;">
  <button type="button" id="lbCerrar" class="lb-btn lb-cerrar">&times;</button>
  <button type="button" id="lbAnterior" class="lb-btn lb-prev">&#10094;</button>
  <div class="lb-contenedor">
    <img id="lbImagen" src="" alt="Vista previa">
    <div id="lbInfo" class="lb-info"></div>
  </div>
  <button type="button" id="lbSiguiente" class="lb-btn lb-next">&#10095;</button>
</div>

<script src="js/gallery.js?v=7"></script>

<?php require_once 'includes/footer.php'; ?>