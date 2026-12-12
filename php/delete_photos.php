<?php
/**
 * Eliminar múltiples fotos (borrado por lotes)
 * Solo accesible para la fotógrafa autenticada.
 * Borra físicamente los archivos y elimina registros de BD.
 */

require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido.']);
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
    echo json_encode(['exito' => false, 'mensaje' => 'No tiene permisos para eliminar fotos.']);
    exit;
}

// Leer datos JSON
$raw_input = file_get_contents('php://input');
$datos = json_decode($raw_input, true);
if (!is_array($datos)) {
    $datos = [];
}

// Validar CSRF
$token_csrf = $datos['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!validar_token_csrf($token_csrf)) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'Token CSRF inválido']);
    exit;
}

// Validar IDs
$ids = $datos['ids'] ?? [];
if (!is_array($ids) || count($ids) === 0) {
    http_response_code(400);
    echo json_encode(['exito' => false, 'mensaje' => 'No hay fotos seleccionadas.']);
    exit;
}
$id_array = [];
foreach ($ids as $id) {
    $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Lista de fotos inválida.']);
        exit;
    }
    $id_array[$id] = $id;
}
$id_array = array_values($id_array);

try {
    $pdo = db_connect();

    // Obtener información de las fotos para borrado de archivos físicos
    $placeholders = implode(',', array_fill(0, count($id_array), '?'));
    $stmt = $pdo->prepare("SELECT id, nombre_archivo, ruta_archivo, subido_por FROM fotos WHERE id IN ($placeholders)");
    $stmt->execute($id_array);
    $fotos = $stmt->fetchAll();

    if (count($fotos) === 0) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'No se encontraron fotos.']);
        exit;
    }

    // Validar propiedad: solo el fotógrafa que subió puede eliminar (salvo admin)
    foreach ($fotos as $foto) {
        if ($rol !== 'admin' && (int) $foto['subido_por'] !== (int) $_SESSION['usuario_id']) {
            http_response_code(403);
            echo json_encode(['exito' => false, 'mensaje' => 'No tiene permisos para eliminar todas las fotos seleccionadas.']);
            exit;
        }
    }

    // Borrar registros de BD y confirmar la operación como una sola transacción
    $pdo->beginTransaction();
    $stmtDel = $pdo->prepare("DELETE FROM fotos WHERE id IN ($placeholders)");
    $stmtDel->execute($id_array);
    $pdo->commit();

    // Borrar archivos físicos solo después de confirmar la eliminación en BD
    $directorioBase = realpath(rtrim(UPLOAD_DIR, '/\\'));
    $archivosPendientes = [];
    $nombresPortadas = [];
    try {
        $stmtPortadas = $pdo->query("SELECT imagen_portada FROM eventos WHERE imagen_portada IS NOT NULL AND imagen_portada <> ''");
        foreach ($stmtPortadas->fetchAll(PDO::FETCH_COLUMN) as $portada) {
            $nombresPortadas[] = basename(str_replace('\\', '/', (string) $portada));
        }
    } catch (Exception $e) {
        error_log('No se pudieron comprobar las portadas asociadas a las fotos: ' . $e->getMessage());
    }

    foreach ($fotos as $foto) {
        $nombres = array_filter([
            $foto['ruta_archivo'] ?? null,
            $foto['nombre_archivo'] ?? null
        ], 'strlen');

        $candidatos = [];
        foreach ($nombres as $nombre) {
            $nombre = basename(str_replace(['/', '\\'], '/', $nombre));
            if ($nombre !== '') {
                $candidatos[] = UPLOAD_DIR . $nombre;
                if (strpos($nombre, 'wm_') === 0) {
                    $candidatos[] = UPLOAD_DIR . substr($nombre, 3);
                } else {
                    $candidatos[] = UPLOAD_DIR . 'wm_' . $nombre;
                }
            }
        }

        foreach (array_unique($candidatos) as $rutaArchivo) {
            if (in_array(basename($rutaArchivo), $nombresPortadas, true)) {
                continue;
            }
            $rutaReal = realpath($rutaArchivo);
            if (
                $rutaReal !== false
                && $directorioBase !== false
                && strpos($rutaReal, $directorioBase . DIRECTORY_SEPARATOR) === 0
                && is_file($rutaReal)
            ) {
                if (!unlink($rutaReal)) {
                    $archivosPendientes[] = basename($rutaReal);
                    error_log('No se pudo eliminar archivo físico de una foto: ' . basename($rutaReal));
                }
            }
        }
    }

    registrar_auditoria('eliminar_fotos_masivo', $_SESSION['usuario_id']);

    $mensaje = count($fotos) . ' foto(s) eliminada(s) correctamente.';
    if ($archivosPendientes) {
        $mensaje .= ' Los registros fueron eliminados, pero no se pudieron borrar '
            . count(array_unique($archivosPendientes))
            . ' archivo(s) del almacenamiento. Verifique los permisos de la carpeta de fotos.';
    }

    echo json_encode([
        'exito' => true,
        'mensaje' => $mensaje,
        'eliminadas' => count($fotos),
        'archivos_pendientes' => count(array_unique($archivosPendientes))
    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Error delete_photos: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al eliminar fotos.']);
}