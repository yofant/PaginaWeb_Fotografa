<?php
/**
 * Crear subcarpeta dentro de un evento
 * Solo accesible para fotógrafa/admin
 * POST JSON: { evento_id, nombre, parent_id?, csrf_token }
 */
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

// Verificar autenticación
if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['exito' => false, 'mensaje' => 'No autenticado.']);
    exit;
}

$rol = $_SESSION['usuario_rol'] ?? '';
if (!in_array($rol, ['fotografa', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'No tiene permisos para crear subcarpetas.']);
    exit;
}

// Leer body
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

    $evento_id = isset($datos['evento_id']) ? (int) $datos['evento_id'] : 0;
    $nombreEntrada = $datos['nombre'] ?? '';
    $nombre = is_string($nombreEntrada) ? trim($nombreEntrada) : '';
    $parent_id = isset($datos['parent_id']) && $datos['parent_id'] !== '' ? (int) $datos['parent_id'] : null;

    if (!$evento_id || $nombre === '' || strlen($nombre) > 150) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Evento y nombre de carpeta son requeridos (máximo 150 caracteres).']);
        exit;
    }

    $columnaParent = $pdo->query("SHOW COLUMNS FROM subcarpetas LIKE 'parent_id'");
    if ($columnaParent->rowCount() === 0) {
        http_response_code(503);
        echo json_encode(['exito' => false, 'mensaje' => 'Falta aplicar la migración de carpetas jerárquicas.']);
        exit;
    }

    // Verificar que el evento existe
    $stmt = $pdo->prepare("SELECT id FROM eventos WHERE id = ? AND activo = 1 LIMIT 1");
    $stmt->execute([$evento_id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'Evento no encontrado.']);
        exit;
    }

    if ($parent_id !== null) {
        $stmt = $pdo->prepare("SELECT id FROM subcarpetas WHERE id = ? AND evento_id = ? AND activo = 1 LIMIT 1");
        $stmt->execute([$parent_id, $evento_id]);
        if (!$stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'La carpeta principal no pertenece a este evento o ya no está activa.']);
            exit;
        }
    }

    $stmt = $pdo->prepare("SELECT id FROM subcarpetas WHERE evento_id = ? AND parent_id <=> ? AND nombre = ? AND activo = 1 LIMIT 1");
    $stmt->execute([$evento_id, $parent_id, $nombre]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['exito' => false, 'mensaje' => 'Ya existe una carpeta con ese nombre en este nivel.']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO subcarpetas (evento_id, nombre, parent_id, activo) VALUES (?, ?, ?, 1)");
    $stmt->execute([$evento_id, $nombre, $parent_id]);

    $id_subcarpeta = $pdo->lastInsertId();

    registrar_auditoria('crear_carpeta_evento', $_SESSION['usuario_id']);

    echo json_encode([
        'exito' => true,
        'mensaje' => 'Carpeta creada correctamente.',
        'carpeta' => [
            'id' => $id_subcarpeta,
            'evento_id' => $evento_id,
            'nombre' => $nombre,
            'parent_id' => $parent_id
        ]
    ]);

} catch (Exception $e) {
    error_log("Error create_subcarpeta: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al crear la subcarpeta']);
}

?>