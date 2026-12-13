<?php
require_once __DIR__ . '/config.php';
/**
 * Obtener lista de eventos para filtros y formularios
 * Soporta filtro por ID individual: ?id=1
 */

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = db_connect();

    // Verificar si la columna imagen_portada existe
    $tiene_imagen_portada = false;
    try {
        $stmtCheck = $pdo->query("SHOW COLUMNS FROM eventos LIKE 'imagen_portada'");
        $tiene_imagen_portada = $stmtCheck->rowCount() > 0;
    } catch (Exception $e) {
        $tiene_imagen_portada = false;
    }

    if ($tiene_imagen_portada) {
        $sql = "SELECT id, nombre, fecha, circuito, pais, descripcion, imagen_portada, activo 
                FROM eventos WHERE 1=1";
    } else {
        $sql = "SELECT id, nombre, fecha, circuito, pais, descripcion, activo 
                FROM eventos WHERE 1=1";
    }
    $params = [];

    if (!empty($_GET['id'])) {
        $sql .= " AND id = ?";
        $params[] = (int) $_GET['id'];
    } else {
        $sql .= " AND activo = 1";
    }

    $sql .= " ORDER BY fecha_creacion DESC, id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $eventos = $stmt->fetchAll();

    // No inferir una portada a partir de las fotos asociadas al evento.
    foreach ($eventos as &$ev) {
        if (!isset($ev['imagen_portada'])) {
            $ev['imagen_portada'] = null;
        }
        $rutaPortada = str_replace('\\', '/', trim((string) $ev['imagen_portada']));
        if ($rutaPortada === ''
            || preg_match('~^https?://~i', $rutaPortada)
            || (strpos($rutaPortada, '/') === 0
                && is_file(rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\') . rawurldecode((string) parse_url($rutaPortada, PHP_URL_PATH))))
            || (strpos($rutaPortada, 'assets/') === 0 && is_file(dirname(__DIR__) . '/' . $rutaPortada))
            || (strpos($rutaPortada, 'assets/') !== 0 && is_file(UPLOAD_DIR . basename($rutaPortada)))) {
            continue;
        }
        $ev['imagen_portada'] = null;
    }
    unset($ev);

    echo json_encode(['exito' => true, 'eventos' => $eventos]);
} catch (Throwable $e) {
    responder_error_json($e, 'Error get_events', 'No se pudieron obtener los eventos.');
}
