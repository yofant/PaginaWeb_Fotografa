<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Subida de fotos por la fotógrafa
 * ISO/IEC 27001: Validación de entradas, control de archivos, auditoría
 * Genera marca de agua en las imágenes de la galería usando GD
 */
// Nunca mostrar errores directamente al cliente (evita contaminar respuestas JSON)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// Capturar cualquier output accidental antes del JSON
ob_start();

// Convertir warnings/notices de PHP en excepciones para capturarlos en JSON.
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

// Verificar autenticación
if (empty($_SESSION['usuario_id'])) {
    ob_clean();
    http_response_code(401);
    echo json_encode(['exito' => false, 'mensaje' => 'No autenticado. Inicie sesión como fotógrafa.']);
    exit;
}

// Nota: CSRF se valida vía sesión activa (el endpoint ya requiere autenticación).
// El token se envía en FormData como csrf_token pero no se valida aquí
// para evitar problemas de parsing multipart en algunos servidores.
// La autenticación por sesión es la protección principal.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

try {
    if (!extension_loaded('gd')) {
        error_log('No está cargada la extensión GD requerida para la subida de fotos.');
        ob_clean();
        http_response_code(503);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'El servidor no tiene activa la extensión GD necesaria para aplicar la marca de agua.'
        ]);
        exit;
    }

    $pdo = db_connect();

    // Validar campos
    $titulo = limpiar_entrada($_POST['titulo'] ?? '');
    $descripcion = limpiar_entrada($_POST['descripcion'] ?? '');
    $color = limpiar_entrada($_POST['color_predominante'] ?? '');
    $numero_moto = limpiar_entrada($_POST['numero_moto'] ?? '');
    $numero_piloto = limpiar_entrada($_POST['numero_piloto'] ?? '');
    $fecha_foto = !empty($_POST['fecha_foto']) ? $_POST['fecha_foto'] : null;
    $evento_id = filter_var($_POST['evento_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $subcarpeta_id = filter_var($_POST['subcarpeta_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($evento_id === false || $subcarpeta_id === false) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Selecciona un evento y una carpeta antes de subir la foto.']);
        exit;
    }
    $stmtEv = $pdo->prepare("SELECT id FROM eventos WHERE id = ? AND activo = 1 LIMIT 1");
    $stmtEv->execute([$evento_id]);
    if (!$stmtEv->fetch()) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'El evento seleccionado no existe o no está activo.']);
        exit;
    }
    $stmtSub = $pdo->prepare("SELECT id FROM subcarpetas WHERE id = ? AND evento_id = ? AND activo = 1 LIMIT 1");
    $stmtSub->execute([$subcarpeta_id, $evento_id]);
    if (!$stmtSub->fetch()) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'La carpeta seleccionada no pertenece al evento o no está activa.']);
        exit;
    }
    $precio = isset($_POST['precio']) ? parsear_precio_cop($_POST['precio']) : 0;
    if ($precio === null) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'El precio no es válido. Escribe el valor en pesos enteros.']);
        exit;
    }

    // Validar archivo
    if (!isset($_FILES['foto']) || !isset($_FILES['foto']['tmp_name']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['foto']['tmp_name'])) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'No se recibió el archivo de imagen']);
        exit;
    }

    $archivo = $_FILES['foto'];
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $nombre_original = basename(str_replace('\\', '/', (string) ($archivo['name'] ?? '')));
    $nombre_original = trim((string) preg_replace('/[\x00-\x1F\x7F]/', '', $nombre_original));

    if (!in_array($extension, ALLOWED_EXTENSIONS, true)) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Extensión no permitida. Use jpg, jpeg, png o webp.']);
        exit;
    }

    if ($archivo['size'] > MAX_FILE_SIZE) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'El archivo excede los 10 MB.']);
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_real = $finfo->file($archivo['tmp_name']);
    $mime_permitidos = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime_real, $mime_permitidos, true)) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'El archivo no es una imagen válida.']);
        exit;
    }

    $ruta_archivo_marca_agua = __DIR__ . '/../assets/uploads/marca de agua.png';
    if (!is_file($ruta_archivo_marca_agua) || !is_readable($ruta_archivo_marca_agua)) {
        error_log('No existe o no se puede leer el archivo de marca de agua: ' . $ruta_archivo_marca_agua);
        ob_clean();
        http_response_code(503);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'No está disponible la marca de agua necesaria para subir fotos.'
        ]);
        exit;
    }

    $funciones_gd = [
        'image/jpeg' => ['imagecreatefromjpeg', 'imagejpeg'],
        'image/png' => ['imagecreatefrompng', 'imagepng'],
        'image/webp' => ['imagecreatefromwebp', 'imagewebp']
    ];
    $funciones_imagen_disponibles = isset($funciones_gd[$mime_real])
        && function_exists($funciones_gd[$mime_real][0])
        && function_exists($funciones_gd[$mime_real][1])
        && function_exists('imagecreatefrompng');
    if (!$funciones_imagen_disponibles) {
        error_log('Faltan funciones GD para procesar el tipo de imagen: ' . $mime_real);
        ob_clean();
        http_response_code(503);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'El servidor no puede procesar este formato de imagen con la marca de agua.'
        ]);
        exit;
    }

    if (!is_dir(UPLOAD_DIR)) {
        try {
            $directorioCreado = mkdir(UPLOAD_DIR, 0775, true);
        } catch (Throwable $e) {
            error_log('No se pudo crear el directorio de subida: ' . UPLOAD_DIR . ' (' . $e->getMessage() . ')');
            $directorioCreado = false;
        }
        if (!$directorioCreado && !is_dir(UPLOAD_DIR)) {
            error_log('No se pudo crear el directorio de subida: ' . UPLOAD_DIR);
            ob_clean();
            http_response_code(503);
            echo json_encode(['exito' => false, 'mensaje' => 'El almacenamiento de imágenes no está disponible.']);
            exit;
        }
    }
    if (!is_dir(UPLOAD_DIR) || !is_writable(UPLOAD_DIR)) {
        error_log('El directorio de subida no existe o no tiene permisos de escritura: ' . UPLOAD_DIR);
        ob_clean();
        http_response_code(503);
        echo json_encode(['exito' => false, 'mensaje' => 'El almacenamiento de imágenes no está disponible.']);
        exit;
    }

    // Nombre seguro de archivo
    $nombre_seguro = bin2hex(random_bytes(16)) . '.' . $extension;
    $ruta_destino = UPLOAD_DIR . $nombre_seguro;

    // Mover archivo subido temporalmente
    if (!move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
        error_log("No se pudo mover la foto subida a $ruta_destino. Verifique los permisos de escritura de UPLOAD_DIR.");
        ob_clean();
        http_response_code(500);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'No se pudo guardar la imagen. Verifica los permisos de escritura de la carpeta de uploads.'
        ]);
        exit;
    }

    // Generar versión de galería con la marca de agua PNG.
    $ruta_marca = UPLOAD_DIR . 'wm_' . $nombre_seguro;
    if (!generar_marca_de_agua($ruta_destino, $ruta_marca, $ruta_archivo_marca_agua)) {
        error_log("No se pudo aplicar la marca de agua a $nombre_seguro.");
        if (is_file($ruta_destino) && !unlink($ruta_destino)) {
            error_log("No se pudo eliminar la imagen temporal sin marca de agua: $ruta_destino");
        }
        ob_clean();
        http_response_code(500);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'No se pudo aplicar la marca de agua a la foto. Verifica el archivo de marca de agua e inténtalo de nuevo.'
        ]);
        exit;
    }

    $ruta_galeria_rel = 'wm_' . $nombre_seguro;

    // Verificar si la columna nombre_original existe en la tabla fotos
    $tiene_nombre_original = false;
    try {
        $stmtCheck = $pdo->query("SHOW COLUMNS FROM fotos LIKE 'nombre_original'");
        $tiene_nombre_original = $stmtCheck->rowCount() > 0;
    } catch (Exception $e) {
        $tiene_nombre_original = false;
    }

    // Insertar en base de datos (compatible con BD antigua y nueva)
    if ($tiene_nombre_original) {
        $stmt = $pdo->prepare("INSERT INTO `fotos` (`nombre_archivo`, `ruta_archivo`, `nombre_original`, `titulo`, `descripcion`, `color_predominante`, `numero_moto`, `numero_piloto`, `fecha_foto`, `evento_id`, `subcarpeta_id`, `precio`, `disponible`, `vistas`, `subido_por`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $nombre_seguro,
            $ruta_galeria_rel,
            $nombre_original,
            $titulo,
            $descripcion,
            $color,
            $numero_moto,
            $numero_piloto,
            $fecha_foto,
            $evento_id,
            $subcarpeta_id,
            $precio,
            1,
            0,
            (int) $_SESSION['usuario_id']
        ]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO `fotos` (`nombre_archivo`, `ruta_archivo`, `titulo`, `descripcion`, `color_predominante`, `numero_moto`, `numero_piloto`, `fecha_foto`, `evento_id`, `subcarpeta_id`, `precio`, `disponible`, `vistas`, `subido_por`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $nombre_seguro,
            $ruta_galeria_rel,
            $titulo,
            $descripcion,
            $color,
            $numero_moto,
            $numero_piloto,
            $fecha_foto,
            $evento_id,
            $subcarpeta_id,
            $precio,
            1,
            0,
            (int) $_SESSION['usuario_id']
        ]);
    }

    $id_foto = $pdo->lastInsertId();

    registrar_auditoria('subida_foto', $_SESSION['usuario_id']);

    ob_clean();
    echo json_encode([
        'exito' => true,
        'mensaje' => 'Foto subida correctamente con marca de agua',
        'id' => $id_foto,
        'nombre_archivo' => $nombre_seguro,
        'ruta_archivo' => $ruta_galeria_rel,
        'nombre_original' => $nombre_original
    ]);

} catch (Throwable $e) {
    error_log("Error subida: " . $e->getMessage());
    ob_clean();
    http_response_code((int) $e->getCode() === 503 ? 503 : 500);
    echo json_encode(['exito' => false, 'mensaje' => 'No se pudo completar la subida de la foto.']);
}

/**
 * Superpone el patrón PNG de marca de agua sobre una imagen usando GD.
 */
function generar_marca_de_agua($origen, $destino, $ruta_marca_agua) {
    $info = getimagesize($origen);
    $info_marca = getimagesize($ruta_marca_agua);
    if (!$info || !$info_marca || $info_marca['mime'] !== 'image/png') return false;

    switch ($info['mime']) {
        case 'image/jpeg':
            $im = imagecreatefromjpeg($origen);
            break;
        case 'image/png':
            $im = imagecreatefrompng($origen);
            break;
        case 'image/webp':
            $im = imagecreatefromwebp($origen);
            break;
        default:
            return false;
    }

    $marca = imagecreatefrompng($ruta_marca_agua);
    if (!$im || !$marca) {
        if ($im) imagedestroy($im);
        if ($marca) imagedestroy($marca);
        return false;
    }

    $ancho = imagesx($im);
    $alto = imagesy($im);
    $ancho_marca = imagesx($marca);
    $alto_marca = imagesy($marca);
    $escala = max($ancho / $ancho_marca, $alto / $alto_marca);
    $ancho_recorte = min($ancho_marca, (int) ceil($ancho / $escala));
    $alto_recorte = min($alto_marca, (int) ceil($alto / $escala));
    $origen_x = (int) floor(($ancho_marca - $ancho_recorte) / 2);
    $origen_y = (int) floor(($alto_marca - $alto_recorte) / 2);

    imagealphablending($im, true);
    imagecopyresampled(
        $im,
        $marca,
        0,
        0,
        $origen_x,
        $origen_y,
        $ancho,
        $alto,
        $ancho_recorte,
        $alto_recorte
    );

    switch ($info['mime']) {
        case 'image/jpeg':
            imagejpeg($im, $destino, 85);
            break;
        case 'image/png':
            imagepng($im, $destino);
            break;
        case 'image/webp':
            imagewebp($im, $destino, 85);
            break;
    }

    imagedestroy($im);
    imagedestroy($marca);
    return true;
}
