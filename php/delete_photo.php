<?php
/**
 * Eliminar una foto de la galería (soft-delete)
 * Solo accesible para la fotógrafa autenticada (rol fotografa/admin)
 */
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['exito' => false, 'mensaje' => 'No autenticado.']);
    exit;
}

$rol = $_SESSION['usuario_rol'] ?? '';
if (!in_array($rol, ['fotografa', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'No tiene permisos para eliminar fotos.']);
    exit;
}

$raw_input = file_get_contents('php://input');
$datos = json_decode($raw_input, true);

$token_csrf = $datos['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!validar_token_csrf($token_csrf)) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'Token CSRF inválido']);
    exit;
}

try {
    $pdo = db_connect();
    $id_foto = isset($datos['id']) ? (int) $datos['id'] : null;

    if (!$id_foto) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'ID de foto requerido.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT ruta_archivo, subido_por FROM fotos WHERE id = ? AND disponible = 1 LIMIT 1");
    $stmt->execute([$id_foto]);
    $foto = $stmt->fetch();

    if (!$foto) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'Foto no encontrada.']);
        exit;
    }

    if ($rol !== 'admin' && (int) $foto['subido_por'] !== (int) $_SESSION['usuario_id']) {
        http_response_code(403);
        echo json_encode(['exito' => false, 'mensaje' => 'Solo puede eliminar fotos que usted subió.']);
        exit;
    }

    // Soft delete
    $stmt = $pdo->prepare("UPDATE fotos SET disponible = 0 WHERE id = ?");
    $stmt->execute([$id_foto]);

    $portadas = [];
    try {
        $stmtPortadas = $pdo->query("SELECT imagen_portada FROM eventos WHERE imagen_portada IS NOT NULL AND imagen_portada <> ''");
        foreach ($stmtPortadas->fetchAll(PDO::FETCH_COLUMN) as $portada) {
            $portadas[] = basename(str_replace('\\', '/', (string) $portada));
        }
    } catch (Exception $e) {
        error_log('No se pudieron comprobar las portadas asociadas a la foto: ' . $e->getMessage());
    }

    $rutaRelativa = str_replace('\\', '/', (string) $foto['ruta_archivo']);
    $nombresFoto = array_unique([
        basename($rutaRelativa),
        basename(preg_replace('/^wm_/', '', basename($rutaRelativa)))
    ]);
    $esPortada = count(array_intersect($nombresFoto, $portadas)) > 0;

    if (!$esPortada) {
        $rutasArchivos = array_unique([
            UPLOAD_DIR . basename($rutaRelativa),
            UPLOAD_DIR . basename(preg_replace('/^wm_/', '', basename($rutaRelativa)))
        ]);
        foreach ($rutasArchivos as $rutaArchivo) {
            if (is_file($rutaArchivo) && !unlink($rutaArchivo)) {
                error_log('No se pudo eliminar el archivo físico de la foto: ' . basename($rutaArchivo));
            }
        }
    }

    registrar_auditoria('eliminar_foto', $_SESSION['usuario_id']);

    echo json_encode([
        'exito' => true,
        'mensaje' => 'Foto eliminada correctamente.',
        'id' => $id_foto
    ]);

} catch (Exception $e) {
    error_log("Error delete_photo: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al eliminar la foto']);
}

?>