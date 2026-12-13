<?php
require_once __DIR__ . '/config.php';
/**
 * Sube exclusivamente una portada de evento; no crea una foto de galería.
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

if (empty($_SESSION['usuario_id']) || !in_array($_SESSION['usuario_rol'] ?? '', ['fotografa', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'Solo la fotógrafa puede subir portadas.']);
    exit;
}

if (!validar_token_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'Token CSRF inválido']);
    exit;
}

try {
    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['foto']['tmp_name'])) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Selecciona una imagen de portada válida.']);
        exit;
    }

    $archivo = $_FILES['foto'];
    if ($archivo['size'] <= 0 || $archivo['size'] > MAX_EVENT_COVER_FILE_SIZE) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'La portada no puede superar los 20 MB.']);
        exit;
    }

    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    $tipos = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp'
    ];
    if (!isset($tipos[$extension]) || $tipos[$extension] !== $mime || !getimagesize($archivo['tmp_name'])) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'La portada debe ser una imagen JPG, PNG o WEBP válida.']);
        exit;
    }

    if (!is_dir(UPLOAD_DIR)) {
        try {
            $directorioCreado = mkdir(UPLOAD_DIR, 0775, true);
        } catch (Throwable $e) {
            error_log('No se pudo crear el directorio de portadas: ' . UPLOAD_DIR . ' (' . $e->getMessage() . ')');
            $directorioCreado = false;
        }
        if (!$directorioCreado && !is_dir(UPLOAD_DIR)) {
            error_log('No se pudo crear el directorio de portadas: ' . UPLOAD_DIR);
            throw new RuntimeException('Cover storage unavailable.', 503);
        }
    }
    if (!is_dir(UPLOAD_DIR) || !is_writable(UPLOAD_DIR)) {
        error_log('El directorio de portadas no existe o no tiene permisos de escritura: ' . UPLOAD_DIR);
        throw new RuntimeException('Cover storage unavailable.', 503);
    }
    $nombre = 'cover_' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($archivo['tmp_name'], UPLOAD_DIR . $nombre)) {
        error_log('No se pudo guardar la portada en: ' . UPLOAD_DIR . $nombre);
        throw new RuntimeException('Cover storage unavailable.', 503);
    }

    echo json_encode([
        'exito' => true,
        'mensaje' => 'Portada subida correctamente.',
        'ruta_archivo' => $nombre
    ]);
} catch (Throwable $e) {
    responder_error_json($e, 'Error upload_event_cover', 'No se pudo subir la imagen de portada.');
}
