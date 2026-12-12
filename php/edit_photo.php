<?php
/**
 * Editar metadatos de una foto de la galería
 * Solo accesible para la fotógrafa autenticada (rol fotografa/admin)
 */
require_once 'config.php';

header('Content-Type: application/json');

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

$rol = $_SESSION['usuario_rol'] ?? '';
if (!in_array($rol, ['fotografa', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'No tiene permisos para editar fotos.']);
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

    // Verificar que la foto exista
    $stmt = $pdo->prepare("SELECT subido_por FROM fotos WHERE id = ? AND disponible = 1 LIMIT 1");
    $stmt->execute([$id_foto]);
    $foto = $stmt->fetch();

    if (!$foto) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'Foto no encontrada.']);
        exit;
    }

    // Solo puede editar sus propias fotos, salvo admin
    if ($rol !== 'admin' && (int) $foto['subido_por'] !== (int) $_SESSION['usuario_id']) {
        http_response_code(403);
        echo json_encode(['exito' => false, 'mensaje' => 'Solo puede editar fotos que usted subió.']);
        exit;
    }

    if (array_key_exists('evento_id', $datos)) {
        $evento_id = filter_var($datos['evento_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $stmtEventoFoto = $pdo->prepare(
            "SELECT f.evento_id, f.subcarpeta_id
             FROM fotos f
             INNER JOIN subcarpetas s ON s.id = f.subcarpeta_id AND s.evento_id = f.evento_id AND s.activo = 1
             WHERE f.id = ? AND f.disponible = 1 LIMIT 1"
        );
        $stmtEventoFoto->execute([$id_foto]);
        $relacionFoto = $stmtEventoFoto->fetch();
        if ($evento_id === false || !$relacionFoto || (int) $relacionFoto['evento_id'] !== $evento_id) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'No se puede cambiar el evento sin asignar la foto a una carpeta de ese evento.']);
            exit;
        }
    }

    $campos = [];
    $valores = [];

    if (isset($datos['titulo'])) { $campos[] = "titulo = ?"; $valores[] = limpiar_entrada($datos['titulo']); }
    if (isset($datos['descripcion'])) { $campos[] = "descripcion = ?"; $valores[] = limpiar_entrada($datos['descripcion']); }
    if (isset($datos['color_predominante'])) { $campos[] = "color_predominante = ?"; $valores[] = limpiar_entrada($datos['color_predominante']); }
    if (isset($datos['numero_moto'])) { $campos[] = "numero_moto = ?"; $valores[] = limpiar_entrada($datos['numero_moto']); }
    if (isset($datos['numero_piloto'])) { $campos[] = "numero_piloto = ?"; $valores[] = limpiar_entrada($datos['numero_piloto']); }
    if (isset($datos['fecha_foto']) && $datos['fecha_foto'] !== '') { $campos[] = "fecha_foto = ?"; $valores[] = $datos['fecha_foto']; }
    elseif (isset($datos['fecha_foto']) && $datos['fecha_foto'] === '') { $campos[] = "fecha_foto = NULL"; }
    if (isset($datos['precio'])) {
        $precio = parsear_precio_cop($datos['precio']);
        if ($precio === null) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'El precio no es válido. Escribe el valor en pesos enteros.']);
            exit;
        }
        $campos[] = "precio = ?";
        $valores[] = $precio;
    }

    if (empty($campos)) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'No hay campos para actualizar.']);
        exit;
    }

    $valores[] = $id_foto;
    $sql = "UPDATE fotos SET " . implode(', ', $campos) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($valores);

    registrar_auditoria('editar_foto', $_SESSION['usuario_id']);

    echo json_encode([
        'exito' => true,
        'mensaje' => 'Foto actualizada correctamente.',
        'id' => $id_foto
    ]);

} catch (Exception $e) {
    error_log("Error edit_photo: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al editar la foto']);
}

?>