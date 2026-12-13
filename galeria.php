<?php
require_once __DIR__ . '/php/config.php';

$esFotografa = !empty($_SESSION['usuario_id'])
    && in_array($_SESSION['usuario_rol'] ?? '', ['fotografa', 'admin'], true);
$evento = null;
$eventos = [];
$carpetaInicial = '';
$errorEventos = false;
$parametroEvento = isset($_GET['evento']) ? trim((string) $_GET['evento']) : '';
$eventoId = null;

if ($parametroEvento !== '') {
    $eventoId = filter_var($parametroEvento, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($eventoId === false) {
        header('Location: galeria.php', true, 302);
        exit;
    }
    if (isset($_GET['carpeta_id']) && $_GET['carpeta_id'] !== '') {
        $carpetaInicial = filter_var($_GET['carpeta_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($carpetaInicial === false || $eventoId === null) {
            header('Location: galeria.php' . ($eventoId ? '?evento=' . $eventoId : ''), true, 302);
            exit;
        }
    }
}

try {
    $pdo = db_connect();
    $tieneImagenPortada = false;
    try {
        $tieneImagenPortada = $pdo->query("SHOW COLUMNS FROM eventos LIKE 'imagen_portada'")->rowCount() > 0;
    } catch (Exception $e) {
        error_log('No se pudo comprobar la columna imagen_portada: ' . $e->getMessage());
    }

    $columnasEvento = 'id, nombre, fecha, circuito, pais, descripcion, activo';
    if ($tieneImagenPortada) {
        $columnasEvento .= ', imagen_portada';
    }

    if ($eventoId !== null) {
        $stmtEvento = $pdo->prepare("SELECT $columnasEvento FROM eventos WHERE id = ? AND activo = 1 LIMIT 1");
        $stmtEvento->execute([$eventoId]);
        $evento = $stmtEvento->fetch();
        if (!$evento) {
            header('Location: galeria.php', true, 302);
            exit;
        }
    } else {
        $stmtEventos = $pdo->query(
            "SELECT $columnasEvento FROM eventos WHERE activo = 1 ORDER BY fecha_creacion DESC, id DESC"
        );
        $eventos = $stmtEventos->fetchAll();
    }
} catch (Exception $e) {
    error_log('Error cargando eventos en la galería: ' . $e->getMessage());
    $errorEventos = true;
}

function url_imagen_portada_evento($ruta)
{
    $ruta = str_replace('\\', '/', trim((string) $ruta));
    if ($ruta === '') {
        return '';
    }
    if (preg_match('~^https?://~i', $ruta)) {
        return $ruta;
    }
    if (strpos($ruta, '/') === 0) {
        $rutaLocal = parse_url($ruta, PHP_URL_PATH);
        $documentRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
        return is_string($rutaLocal) && $documentRoot !== ''
            && is_file($documentRoot . rawurldecode($rutaLocal))
            ? $ruta
            : '';
    }
    if (strpos($ruta, 'assets/') === 0) {
        return is_file(__DIR__ . '/' . $ruta) ? $ruta : '';
    }

    if (!is_file(UPLOAD_DIR . basename($ruta))) {
        return '';
    }

    return 'assets/uploads/' . implode('/', array_map('rawurlencode', explode('/', ltrim($ruta, '/'))));
}

$titulo_pagina = $evento
    ? $evento['nombre'] . ' | Galería JENI HDZ'
    : 'Galería | JENI HDZ';
$meta_descripcion = $evento
    ? 'Fotografías del evento ' . $evento['nombre'] . ' en la galería de JENI HDZ.'
    : 'Galería de fotografía de moto velocidad. Explora los eventos y sus fotografías.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:calc(var(--space-12) + 76px);">
  <div class="container">
    <?php if (!$evento): ?>
      <h2 class="section-title">Galería <span class="titulo-morado">de Moto Velocidad</span></h2>
      <p class="section-subtitle">Selecciona las fotos que deseas comprar. Al finalizar la compra serás redirigido a WhatsApp.</p>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/eventos.php'; ?>
    <?php if ($evento): ?>
      <?php require __DIR__ . '/includes/evento-detalle.php'; ?>
    <?php endif; ?>

    <?php if ($evento): ?>
      <div class="galeria-grid" id="galeriaGrid" data-evento-id="<?php echo (int) $evento['id']; ?>"></div>
      <div id="contenedorVacio" class="vacio" style="display:none;">Este evento aún no tiene fotos asignadas.</div>
    <?php endif; ?>
  </div>
</section>

<?php if ($esFotografa && $evento): ?>
  <div id="barraAcciones" class="barra-acciones" style="display:none;">
    <span id="contadorSeleccion">0 seleccionadas</span>
    <button type="button" id="btnSeleccionarTodo" class="btn btn--ghost">Seleccionar todo</button>
    <button type="button" id="btnEliminarSeleccionadas" class="btn btn--danger">Eliminar seleccionadas</button>
    <button type="button" id="btnDeseleccionarTodo" class="btn btn--ghost">Deseleccionar todo</button>
  </div>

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

<?php if ($evento): ?>
  <div id="lightbox" class="lightbox" style="display:none;">
    <button type="button" id="lbCerrar" class="lb-btn lb-cerrar" aria-label="Cerrar vista previa">&times;</button>
    <button type="button" id="lbAnterior" class="lb-btn lb-prev" aria-label="Foto anterior">&#10094;</button>
    <div class="lb-contenedor">
      <img id="lbImagen" src="" alt="Vista previa">
      <div id="lbNombreArchivo" class="lb-nombre-archivo" aria-live="polite"></div>
      <div id="lbInfo" class="lb-info"></div>
    </div>
    <button type="button" id="lbSiguiente" class="lb-btn lb-next" aria-label="Foto siguiente">&#10095;</button>
  </div>
<?php endif; ?>

<?php if ($evento): ?>
  <script src="js/gallery.js?v=13"></script>
  <script src="js/folders.js?v=2"></script>
<?php endif; ?>
<script src="js/events.js?v=5"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
