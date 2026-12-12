<?php
/**
 * Renombrar una carpeta de evento.
 * Solo accesible para fotógrafa/admin.
 */
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['exito' => false, 'mensaje' => 'No autenticado.']);
    exit;
}

if (!in_array($_SESSION['usuario_rol'] ?? '', ['fotografa', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'No tiene permisos para renombrar carpetas.']);
    exit;
}

$datos = json_decode(file_get_contents('php://input'), true);
$datos = is_array($datos) ? $datos : [];
if (!validar_token_csrf($datos['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'Token CSRF inválido']);
    exit;
}

try {
    $pdo = db_connect();
    if ($pdo->query("SHOW COLUMNS FROM subcarpetas LIKE 'parent_id'")->rowCount() === 0) {
        http_response_code(503);
        echo json_encode(['exito' => false, 'mensaje' => 'Falta aplicar la migración de carpetas jerárquicas.']);
        exit;
    }

    $id = filter_var($datos['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $nombre = isset($datos['nombre']) && is_string($datos['nombre']) ? trim($datos['nombre']) : '';
    if ($id === false || $nombre === '' || strlen($nombre) > 150) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Indica una carpeta válida y un nombre de hasta 150 caracteres.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, evento_id, parent_id FROM subcarpetas WHERE id = ? AND activo = 1 LIMIT 1");
    $stmt->execute([$id]);
    $carpeta = $stmt->fetch();
    if (!$carpeta) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'La carpeta ya no existe.']);
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT id FROM subcarpetas
         WHERE evento_id = ? AND parent_id <=> ? AND nombre = ? AND activo = 1 AND id <> ?
         LIMIT 1"
    );
    $stmt->execute([$carpeta['evento_id'], $carpeta['parent_id'], $nombre, $id]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['exito' => false, 'mensaje' => 'Ya existe una carpeta con ese nombre en este nivel.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE subcarpetas SET nombre = ? WHERE id = ?");
    $stmt->execute([$nombre, $id]);
    registrar_auditoria('renombrar_carpeta_evento', $_SESSION['usuario_id']);

    echo json_encode(['exito' => true, 'mensaje' => 'Carpeta renombrada correctamente.']);
} catch (Exception $e) {
    error_log('Error rename_subcarpeta: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al renombrar la carpeta.']);
}
