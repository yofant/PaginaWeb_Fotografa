<?php
/**
 * Eliminar carpeta (soft delete y mover su contenido al nivel superior)
 * Solo accesible para fotógrafa/admin
 * POST JSON: { id }
 */
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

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
    echo json_encode(['exito' => false, 'mensaje' => 'No tiene permisos para eliminar subcarpetas.']);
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

    if ($pdo->query("SHOW COLUMNS FROM subcarpetas LIKE 'parent_id'")->rowCount() === 0) {
        http_response_code(503);
        echo json_encode(['exito' => false, 'mensaje' => 'Falta aplicar la migración de carpetas jerárquicas.']);
        exit;
    }

    $id_subcarpeta = isset($datos['id']) ? (int) $datos['id'] : 0;
    if (!$id_subcarpeta) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'ID de subcarpeta requerido.']);
        exit;
    }

    // Verificar que existe
    $stmt = $pdo->prepare("SELECT id, evento_id, nombre, parent_id FROM subcarpetas WHERE id = ? AND activo = 1 LIMIT 1");
    $stmt->execute([$id_subcarpeta]);
    $subcarpeta = $stmt->fetch();

    if (!$subcarpeta) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'Subcarpeta no encontrada.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM fotos WHERE subcarpeta_id = ? AND disponible = 1");
    $stmt->execute([$id_subcarpeta]);
    $cantidadFotos = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subcarpetas WHERE parent_id = ? AND activo = 1");
    $stmt->execute([$id_subcarpeta]);
    $cantidadCarpetas = (int) $stmt->fetchColumn();
    if (($cantidadFotos > 0 || $cantidadCarpetas > 0) && empty($datos['confirmar_contenido'])) {
        http_response_code(409);
        echo json_encode([
            'exito' => false,
            'requiere_confirmacion' => true,
            'cantidad_fotos' => $cantidadFotos,
            'cantidad_carpetas' => $cantidadCarpetas,
            'mensaje' => 'La carpeta contiene fotos o subcarpetas. Confirma para conservar su contenido en el nivel superior.'
        ]);
        exit;
    }

    $pdo->beginTransaction();
    $destinoFotos = $subcarpeta['parent_id'] === null ? null : (int) $subcarpeta['parent_id'];
    if ($cantidadFotos > 0 && $destinoFotos === null) {
        $nombreBase = 'Fotos recuperadas de ' . $subcarpeta['nombre'];
        $nombreDestino = mb_substr($nombreBase, 0, 150, 'UTF-8');
        $sufijo = 2;
        $stmtExiste = $pdo->prepare(
            "SELECT id FROM subcarpetas
             WHERE evento_id = ? AND parent_id IS NULL AND nombre = ? AND activo = 1 LIMIT 1"
        );
        while (true) {
            $stmtExiste->execute([$subcarpeta['evento_id'], $nombreDestino]);
            if (!$stmtExiste->fetch()) {
                break;
            }
            $sufijoTexto = ' (' . $sufijo++ . ')';
            $nombreDestino = mb_substr($nombreBase, 0, 150 - mb_strlen($sufijoTexto, 'UTF-8'), 'UTF-8') . $sufijoTexto;
        }

        $stmtCrearDestino = $pdo->prepare(
            "INSERT INTO subcarpetas (evento_id, nombre, parent_id, activo) VALUES (?, ?, NULL, 1)"
        );
        $stmtCrearDestino->execute([$subcarpeta['evento_id'], $nombreDestino]);
        $destinoFotos = (int) $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare("UPDATE fotos SET subcarpeta_id = ? WHERE subcarpeta_id = ?");
    $stmt->execute([$destinoFotos, $id_subcarpeta]);
    $stmt = $pdo->prepare("UPDATE subcarpetas SET parent_id = ? WHERE parent_id = ? AND activo = 1");
    $stmt->execute([$subcarpeta['parent_id'], $id_subcarpeta]);
    $stmt = $pdo->prepare("UPDATE subcarpetas SET activo = 0 WHERE id = ?");
    $stmt->execute([$id_subcarpeta]);
    $pdo->commit();

    registrar_auditoria('eliminar_carpeta_evento', $_SESSION['usuario_id']);

    $mensaje = $cantidadFotos > 0 && $subcarpeta['parent_id'] === null
        ? 'Carpeta eliminada. Las fotos se conservaron en una nueva carpeta del evento y las subcarpetas en el nivel superior.'
        : 'Carpeta eliminada. Su contenido se conservó en el nivel superior.';
    echo json_encode([
        'exito' => true,
        'mensaje' => $mensaje,
        'id' => $id_subcarpeta
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Error delete_subcarpeta: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al eliminar la subcarpeta']);
}

?>