<?php
/**
 * Obtener carpetas de un evento o las carpetas hijas de un nivel
 * GET ?evento_id=X&tree=1&parent_id=Y → hijos inmediatos y breadcrumbs
 * GET (sin params)  → todas las subcarpetas activas con info del evento
 */
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = db_connect();

    if (!empty($_GET['evento_id'])) {
        $evento_id = filter_var($_GET['evento_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($evento_id === false) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'El evento seleccionado no es válido.']);
            exit;
        }
        $tieneParent = $pdo->query("SHOW COLUMNS FROM subcarpetas LIKE 'parent_id'")->rowCount() > 0;
        if (!$tieneParent) {
            http_response_code(503);
            echo json_encode(['exito' => false, 'mensaje' => 'Falta aplicar la migración de carpetas jerárquicas.']);
            exit;
        }

        if (($_GET['tree'] ?? '') === '1') {
            $parent_id = isset($_GET['parent_id']) && $_GET['parent_id'] !== ''
                ? filter_var($_GET['parent_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : null;
            if ($parent_id === false) {
                http_response_code(400);
                echo json_encode(['exito' => false, 'mensaje' => 'La carpeta seleccionada no es válida.']);
                exit;
            }

            $migas = [];
            if ($parent_id !== null) {
                $stmtPadre = $pdo->prepare("SELECT id, evento_id, nombre, parent_id FROM subcarpetas WHERE id = ? AND evento_id = ? AND activo = 1 LIMIT 1");
                $cursor = $parent_id;
                while ($cursor !== null) {
                    $stmtPadre->execute([$cursor, $evento_id]);
                    $carpeta = $stmtPadre->fetch();
                    if (!$carpeta) {
                        http_response_code(404);
                        echo json_encode(['exito' => false, 'mensaje' => 'La carpeta no existe o no pertenece a este evento.']);
                        exit;
                    }
                    array_unshift($migas, [
                        'id' => (int) $carpeta['id'],
                        'nombre' => $carpeta['nombre'],
                        'parent_id' => $carpeta['parent_id'] === null ? null : (int) $carpeta['parent_id']
                    ]);
                    $cursor = $carpeta['parent_id'] === null ? null : (int) $carpeta['parent_id'];
                    if (count($migas) > 100) {
                        throw new RuntimeException('La estructura de carpetas tiene una referencia circular.');
                    }
                }
            }

            $condicionPadre = $parent_id === null ? 'parent_id IS NULL' : 'parent_id = ?';
            $parametros = $parent_id === null ? [$evento_id] : [$evento_id, $parent_id];
            $sql = "SELECT s.id, s.evento_id, s.nombre, s.parent_id,
                           (SELECT COUNT(*) FROM fotos f WHERE f.subcarpeta_id = s.id AND f.disponible = 1) AS cantidad_fotos,
                           (SELECT COUNT(*) FROM subcarpetas h WHERE h.parent_id = s.id AND h.activo = 1) AS cantidad_carpetas
                    FROM subcarpetas s
                    WHERE s.evento_id = ? AND s.$condicionPadre AND s.activo = 1
                    ORDER BY s.nombre ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($parametros);
            $carpetas = $stmt->fetchAll();
            foreach ($carpetas as &$carpeta) {
                $carpeta['id'] = (int) $carpeta['id'];
                $carpeta['parent_id'] = $carpeta['parent_id'] === null ? null : (int) $carpeta['parent_id'];
                $carpeta['cantidad_fotos'] = (int) $carpeta['cantidad_fotos'];
                $carpeta['cantidad_carpetas'] = (int) $carpeta['cantidad_carpetas'];
            }
            unset($carpeta);
            echo json_encode(['exito' => true, 'carpetas' => $carpetas, 'migas' => $migas]);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, evento_id, nombre, descripcion, parent_id, activo, fecha_creacion
                               FROM subcarpetas WHERE evento_id = ? AND activo = 1 ORDER BY nombre ASC");
        $stmt->execute([$evento_id]);
    } else {
        $stmt = $pdo->query("SELECT s.id, s.evento_id, s.nombre, s.descripcion, s.parent_id, s.activo, s.fecha_creacion, e.nombre AS evento_nombre
                             FROM subcarpetas s
                             INNER JOIN eventos e ON s.evento_id = e.id
                             WHERE s.activo = 1 AND e.activo = 1
                             ORDER BY e.fecha DESC, s.nombre ASC");
    }

    $subcarpetas = $stmt->fetchAll();

    echo json_encode(['exito' => true, 'subcarpetas' => $subcarpetas]);

} catch (Exception $e) {
    error_log("Error get_subcarpetas: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al obtener subcarpetas']);
}

?>