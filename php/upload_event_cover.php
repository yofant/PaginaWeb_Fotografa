<?php
/**
 * Sube exclusivamente una portada de evento; no crea una foto de galería.
 */
require_once 'config.php';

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
    if ($archivo['size'] <= 0 || $archivo['size'] > MAX_FILE_SIZE) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'La portada no puede superar los 10 MB.']);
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

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('No se pudo preparar la carpeta de imágenes.');
    }
    $nombre = 'cover_' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($archivo['tmp_name'], UPLOAD_DIR . $nombre)) {
        throw new RuntimeException('No se pudo guardar la portada.');
    }

    echo json_encode([
        'exito' => true,
        'mensaje' => 'Portada subida correctamente.',
        'ruta_archivo' => $nombre
    ]);
} catch (Exception $e) {
    error_log('Error upload_event_cover: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'No se pudo subir la imagen de portada.']);
}
