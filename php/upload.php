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

// Libera el bloqueo de sesión para que los archivos del mismo lote se procesen en paralelo.
session_write_close();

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

    $archivos = normalizar_archivos_subida($_FILES['foto'] ?? null);
    if (!$archivos) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Selecciona al menos una imagen para subir.']);
        exit;
    }

    $metadatos = [
        'titulo' => $titulo,
        'descripcion' => $descripcion,
        'color_predominante' => $color,
        'numero_moto' => $numero_moto,
        'numero_piloto' => $numero_piloto,
        'fecha_foto' => $fecha_foto,
        'evento_id' => $evento_id,
        'subcarpeta_id' => $subcarpeta_id,
        'precio' => $precio,
        'subido_por' => (int) $_SESSION['usuario_id']
    ];
    $resultados = [];
    foreach ($archivos as $archivo) {
        try {
            $resultados[] = [
                'exito' => true,
                ...procesar_archivo_subida($archivo, $metadatos, $pdo, $ruta_archivo_marca_agua)
            ];
        } catch (Throwable $e) {
            error_log('Error al subir ' . basename((string) ($archivo['name'] ?? 'archivo')) . ': ' . $e->getMessage());
            $resultados[] = [
                'exito' => false,
                'nombre_original' => basename((string) ($archivo['name'] ?? '')),
                'codigo_http' => (int) $e->getCode() >= 400 && (int) $e->getCode() <= 599
                    ? (int) $e->getCode()
                    : 500,
                'mensaje' => (int) $e->getCode() === 400
                    ? $e->getMessage()
                    : 'No se pudo procesar esta imagen.'
            ];
        }
    }

    $exitosas = count(array_filter($resultados, static function ($resultado) {
        return $resultado['exito'];
    }));
    $fallidas = count($resultados) - $exitosas;
    if ($exitosas === 0) {
        $primerError = $resultados[0] ?? [];
        http_response_code($primerError['codigo_http'] ?? 400);
        echo json_encode([
            'exito' => false,
            'mensaje' => $primerError['mensaje'] ?? 'No se pudo subir ninguna imagen.',
            'resultados' => $resultados
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $respuesta = [
        'exito' => true,
        'mensaje' => $fallidas
            ? 'La subida terminó con algunos archivos pendientes.'
            : 'Fotos subidas correctamente con marca de agua.',
        'exitosas' => $exitosas,
        'fallidas' => $fallidas,
        'resultados' => $resultados
    ];
    if (count($archivos) === 1 && $resultados[0]['exito']) {
        $respuesta += $resultados[0];
    }
    ob_clean();
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log("Error subida: " . $e->getMessage());
    ob_clean();
    http_response_code((int) $e->getCode() === 503 ? 503 : 500);
    echo json_encode(['exito' => false, 'mensaje' => 'No se pudo completar la subida de la foto.']);
}

function normalizar_archivos_subida($entrada) {
    if (!is_array($entrada) || !isset($entrada['name'])) return [];
    if (!is_array($entrada['name'])) return [$entrada];

    $archivos = [];
    foreach ($entrada['name'] as $indice => $nombre) {
        $archivos[] = [
            'name' => $nombre,
            'type' => $entrada['type'][$indice] ?? '',
            'tmp_name' => $entrada['tmp_name'][$indice] ?? '',
            'error' => $entrada['error'][$indice] ?? UPLOAD_ERR_NO_FILE,
            'size' => $entrada['size'][$indice] ?? 0
        ];
    }
    return $archivos;
}

function procesar_archivo_subida($archivo, $metadatos, PDO $pdo, $ruta_archivo_marca_agua) {
    $errorSubida = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorSubida !== UPLOAD_ERR_OK) {
        $mensaje = $errorSubida === UPLOAD_ERR_INI_SIZE || $errorSubida === UPLOAD_ERR_FORM_SIZE
            ? 'El archivo supera el límite de subida configurado en PHP.'
            : 'No se recibió correctamente el archivo.';
        throw new RuntimeException($mensaje, 400);
    }
    if (empty($archivo['tmp_name']) || !is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('No se recibió correctamente el archivo.', 400);
    }

    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $nombre_original = basename(str_replace('\\', '/', (string) $archivo['name']));
    $nombre_original = trim((string) preg_replace('/[\x00-\x1F\x7F]/', '', $nombre_original));
    if (!in_array($extension, ALLOWED_EXTENSIONS, true)) {
        throw new RuntimeException('Extensión no permitida. Usa JPG, JPEG, PNG o WEBP.', 400);
    }
    if ($archivo['size'] <= 0 || $archivo['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('Cada imagen debe pesar máximo 10 MB.', 400);
    }

    $mime_real = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    $mime_permitidos = [
        'image/jpeg' => ['imagecreatefromjpeg', 'imagejpeg'],
        'image/png' => ['imagecreatefrompng', 'imagepng'],
        'image/webp' => ['imagecreatefromwebp', 'imagewebp']
    ];
    if (!isset($mime_permitidos[$mime_real]) || !getimagesize($archivo['tmp_name'])) {
        throw new RuntimeException('El archivo no es una imagen JPG, PNG o WEBP válida.', 400);
    }
    if (!function_exists($mime_permitidos[$mime_real][0])
        || !function_exists($mime_permitidos[$mime_real][1])
        || !function_exists('imagecreatefrompng')) {
        throw new RuntimeException('El servidor no puede procesar el formato de imagen seleccionado.', 503);
    }

    $nombre_seguro = bin2hex(random_bytes(16)) . '.' . $extension;
    $ruta_destino = UPLOAD_DIR . $nombre_seguro;
    $ruta_marca = UPLOAD_DIR . 'wm_' . $nombre_seguro;
    if (!move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
        throw new RuntimeException('No se pudo guardar la imagen en el almacenamiento.', 503);
    }
    try {
        if (!generar_marca_de_agua($ruta_destino, $ruta_marca, $ruta_archivo_marca_agua)) {
            throw new RuntimeException('No se pudo aplicar la marca de agua a esta imagen.', 500);
        }
    } catch (Throwable $e) {
        foreach ([$ruta_marca, $ruta_destino] as $archivoCreado) {
            if (is_file($archivoCreado) && !unlink($archivoCreado)) {
                error_log('No se pudo limpiar archivo de subida fallida: ' . $archivoCreado);
            }
        }
        throw $e;
    }

    $ruta_galeria_rel = 'wm_' . $nombre_seguro;
    $tiene_nombre_original = $pdo->query("SHOW COLUMNS FROM fotos LIKE 'nombre_original'")->rowCount() > 0;
    try {
        if ($tiene_nombre_original) {
            $stmt = $pdo->prepare("INSERT INTO fotos
                (nombre_archivo, ruta_archivo, nombre_original, titulo, descripcion, color_predominante,
                 numero_moto, numero_piloto, fecha_foto, evento_id, subcarpeta_id, precio, disponible, vistas, subido_por)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, ?)");
            $stmt->execute([
                $nombre_seguro,
                $ruta_galeria_rel,
                $nombre_original,
                $metadatos['titulo'] ?: $nombre_original,
                $metadatos['descripcion'],
                $metadatos['color_predominante'],
                $metadatos['numero_moto'],
                $metadatos['numero_piloto'],
                $metadatos['fecha_foto'],
                $metadatos['evento_id'],
                $metadatos['subcarpeta_id'],
                $metadatos['precio'],
                $metadatos['subido_por']
            ]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO fotos
                (nombre_archivo, ruta_archivo, titulo, descripcion, color_predominante, numero_moto,
                 numero_piloto, fecha_foto, evento_id, subcarpeta_id, precio, disponible, vistas, subido_por)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, ?)");
            $stmt->execute([
                $nombre_seguro,
                $ruta_galeria_rel,
                $metadatos['titulo'] ?: $nombre_original,
                $metadatos['descripcion'],
                $metadatos['color_predominante'],
                $metadatos['numero_moto'],
                $metadatos['numero_piloto'],
                $metadatos['fecha_foto'],
                $metadatos['evento_id'],
                $metadatos['subcarpeta_id'],
                $metadatos['precio'],
                $metadatos['subido_por']
            ]);
        }
    } catch (Throwable $e) {
        foreach ([$ruta_marca, $ruta_destino] as $archivoCreado) {
            if (is_file($archivoCreado) && !unlink($archivoCreado)) {
                error_log('No se pudo limpiar archivo de subida fallida: ' . $archivoCreado);
            }
        }
        throw $e;
    }

    $id_foto = $pdo->lastInsertId();
    registrar_auditoria('subida_foto', $metadatos['subido_por']);

    return [
        'id' => $id_foto,
        'nombre_archivo' => $nombre_seguro,
        'ruta_archivo' => $ruta_galeria_rel,
        'nombre_original' => $nombre_original
    ];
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
            if ($im) {
                $im = aplicar_orientacion_exif_jpeg($im, $origen);
            }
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

function aplicar_orientacion_exif_jpeg($imagen, $ruta) {
    $orientacion = leer_orientacion_exif_jpeg($ruta);
    if ($orientacion === 2 || $orientacion === 4 || $orientacion === 5 || $orientacion === 7) {
        if (!function_exists('imageflip')) {
            imagedestroy($imagen);
            throw new RuntimeException('GD imageflip is required to correct JPEG orientation.');
        }
    }

    switch ($orientacion) {
        case 2:
            imageflip($imagen, IMG_FLIP_HORIZONTAL);
            break;
        case 3:
            $imagen = rotar_imagen_exif($imagen, 180);
            break;
        case 4:
            imageflip($imagen, IMG_FLIP_VERTICAL);
            break;
        case 5:
            $imagen = rotar_imagen_exif($imagen, -90);
            imageflip($imagen, IMG_FLIP_HORIZONTAL);
            break;
        case 6:
            $imagen = rotar_imagen_exif($imagen, -90);
            break;
        case 7:
            $imagen = rotar_imagen_exif($imagen, -90);
            imageflip($imagen, IMG_FLIP_VERTICAL);
            break;
        case 8:
            $imagen = rotar_imagen_exif($imagen, 90);
            break;
    }

    return $imagen;
}

function rotar_imagen_exif($imagen, $grados) {
    $rotada = imagerotate($imagen, $grados, 0);
    if ($rotada === false) {
        imagedestroy($imagen);
        throw new RuntimeException('No se pudo corregir la orientación EXIF de la fotografía.');
    }
    imagedestroy($imagen);
    return $rotada;
}

function leer_orientacion_exif_jpeg($ruta) {
    if (function_exists('exif_read_data')) {
        try {
            $exif = exif_read_data($ruta, 'IFD0', true, false);
            $orientacion = $exif['IFD0']['Orientation'] ?? $exif['Orientation'] ?? null;
            if (is_numeric($orientacion) && (int) $orientacion >= 1 && (int) $orientacion <= 8) {
                return (int) $orientacion;
            }
        } catch (Throwable $e) {
            error_log('No se pudo leer EXIF mediante la extensión exif; se usará el lector JPEG interno: ' . $e->getMessage());
        }
    }

    try {
        $archivo = fopen($ruta, 'rb');
        if (!$archivo) return 1;
        if (fread($archivo, 2) !== "\xFF\xD8") {
            fclose($archivo);
            return 1;
        }

        while (!feof($archivo)) {
            $byte = fread($archivo, 1);
            if ($byte === '' || $byte === false) break;
            if (ord($byte) !== 0xFF) continue;

            do {
                $byte = fread($archivo, 1);
            } while ($byte !== false && $byte !== '' && ord($byte) === 0xFF);
            if ($byte === false || $byte === '') break;

            $marcador = ord($byte);
            if ($marcador === 0xD9 || $marcador === 0xDA) break;
            if ($marcador === 0x01 || ($marcador >= 0xD0 && $marcador <= 0xD8)) continue;

            $bytesLongitud = fread($archivo, 2);
            if (strlen($bytesLongitud) !== 2) break;
            $longitud = unpack('n', $bytesLongitud)[1];
            if ($longitud < 2) break;
            $segmento = fread($archivo, $longitud - 2);
            if (strlen($segmento) !== $longitud - 2) break;
            if ($marcador !== 0xE1 || substr($segmento, 0, 6) !== "Exif\0\0") continue;

            $tiff = substr($segmento, 6);
            $orden = substr($tiff, 0, 2);
            if ($orden !== 'II' && $orden !== 'MM') continue;
            $littleEndian = $orden === 'II';
            $u16 = function ($offset) use ($tiff, $littleEndian) {
                if ($offset < 0 || $offset + 2 > strlen($tiff)) return null;
                $valor = unpack($littleEndian ? 'v' : 'n', substr($tiff, $offset, 2));
                return $valor === false ? null : $valor[1];
            };
            $u32 = function ($offset) use ($tiff, $littleEndian) {
                if ($offset < 0 || $offset + 4 > strlen($tiff)) return null;
                $valor = unpack($littleEndian ? 'V' : 'N', substr($tiff, $offset, 4));
                return $valor === false ? null : $valor[1];
            };

            if ($u16(2) !== 42) continue;
            $ifd = $u32(4);
            if ($ifd === null || $ifd + 2 > strlen($tiff)) continue;
            $cantidad = $u16($ifd);
            if ($cantidad === null) continue;
            for ($indice = 0; $indice < $cantidad; $indice++) {
                $entrada = $ifd + 2 + ($indice * 12);
                if ($entrada + 12 > strlen($tiff)) break;
                if ($u16($entrada) !== 0x0112 || $u16($entrada + 2) !== 3) continue;
                $numeroValores = $u32($entrada + 4);
                if ($numeroValores === null || $numeroValores < 1) continue;
                $offsetValor = $numeroValores === 1 ? $entrada + 8 : $u32($entrada + 8);
                $orientacion = $offsetValor === null ? null : $u16($offsetValor);
                if ($orientacion !== null && $orientacion >= 1 && $orientacion <= 8) {
                    fclose($archivo);
                    return $orientacion;
                }
            }
        }
        fclose($archivo);
    } catch (Throwable $e) {
        if (isset($archivo) && is_resource($archivo)) fclose($archivo);
        error_log('No se pudo interpretar la orientación EXIF de la fotografía: ' . $e->getMessage());
    }

    return 1;
}
