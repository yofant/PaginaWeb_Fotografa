<?php
/**
 * Obtener fotos de la galería con filtros
 * ISO/IEC 23026: Localización oportuna de información
 */
require_once 'config.php';

header('Content-Type: application/json');

try {
    $pdo = db_connect();

    $filtros = [];
    $params = [];

    // Verificar si la columna nombre_original existe
    $tiene_nombre_original = false;
    try {
        $stmtCheck = $pdo->query("SHOW COLUMNS FROM fotos LIKE 'nombre_original'");
        $tiene_nombre_original = $stmtCheck->rowCount() > 0;
    } catch (Exception $e) {
        $tiene_nombre_original = false;
    }

    if ($tiene_nombre_original) {
        $sql = "SELECT f.id, f.nombre_archivo, f.ruta_archivo, f.nombre_original, f.titulo, f.descripcion, 
                       f.color_predominante, f.numero_moto, f.numero_piloto, f.fecha_foto, 
                       f.precio, f.vistas, f.evento_id, f.subcarpeta_id, f.subido_por, e.nombre AS evento_nombre
                FROM fotos f
                INNER JOIN subcarpetas s ON s.id = f.subcarpeta_id
                    AND s.evento_id = f.evento_id AND s.activo = 1
                LEFT JOIN eventos e ON f.evento_id = e.id
                WHERE f.disponible = 1";
    } else {
        $sql = "SELECT f.id, f.nombre_archivo, f.ruta_archivo, f.titulo, f.descripcion, 
                       f.color_predominante, f.numero_moto, f.numero_piloto, f.fecha_foto, 
                       f.precio, f.vistas, f.evento_id, f.subcarpeta_id, f.subido_por, e.nombre AS evento_nombre
                FROM fotos f
                INNER JOIN subcarpetas s ON s.id = f.subcarpeta_id
                    AND s.evento_id = f.evento_id AND s.activo = 1
                LEFT JOIN eventos e ON f.evento_id = e.id
                WHERE f.disponible = 1";
    }

    $idsEntrada = trim((string) ($_GET['ids'] ?? ''));
    if ($idsEntrada !== '') {
        $ids = explode(',', $idsEntrada);
        $idsValidados = [];
        foreach ($ids as $idEntrada) {
            $idValidado = filter_var($idEntrada, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idValidado === false || in_array($idValidado, $idsValidados, true)) {
                http_response_code(400);
                echo json_encode(['exito' => false, 'mensaje' => 'La selección de fotos no es válida.']);
                exit;
            }
            $idsValidados[] = $idValidado;
        }
        $sql .= ' AND f.id IN (' . implode(',', array_fill(0, count($idsValidados), '?')) . ')';
        $params = array_merge($params, $idsValidados);
    }

    // Los campos de texto usan los mismos nombres que el formulario de subida.
    $color = trim((string) ($_GET['color_predominante'] ?? $_GET['color'] ?? ''));
    if ($color !== '') {
        $sql .= " AND LOWER(TRIM(f.color_predominante)) COLLATE utf8mb4_unicode_ci = LOWER(TRIM(?)) COLLATE utf8mb4_unicode_ci";
        $params[] = $color;
    }

    $numero_moto = trim((string) ($_GET['numero_moto'] ?? ''));
    if ($numero_moto !== '') {
        $sql .= " AND LOWER(TRIM(f.numero_moto)) COLLATE utf8mb4_unicode_ci = LOWER(TRIM(?)) COLLATE utf8mb4_unicode_ci";
        $params[] = $numero_moto;
    }

    $numero_piloto = trim((string) ($_GET['numero_piloto'] ?? ''));
    if ($numero_piloto !== '') {
        $sql .= " AND LOWER(TRIM(f.numero_piloto)) COLLATE utf8mb4_unicode_ci = LOWER(TRIM(?)) COLLATE utf8mb4_unicode_ci";
        $params[] = $numero_piloto;
    }

    $fecha_foto = trim((string) ($_GET['fecha_foto'] ?? $_GET['fecha'] ?? ''));
    if ($fecha_foto !== '') {
        $fecha = DateTime::createFromFormat('!Y-m-d', $fecha_foto);
        if (!$fecha || $fecha->format('Y-m-d') !== $fecha_foto) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'La fecha del filtro no es válida.']);
            exit;
        }
        $sql .= " AND f.fecha_foto = ?";
        $params[] = $fecha_foto;
    }

    $texto = trim((string) ($_GET['texto'] ?? ''));
    if ($texto !== '') {
        $campo_texto = "LOWER(CONCAT_WS(' ', COALESCE(f.titulo, ''), COALESCE(f.descripcion, ''))) COLLATE utf8mb4_unicode_ci";
        $sql .= " AND ($campo_texto LIKE LOWER(?) COLLATE utf8mb4_unicode_ci";
        $params[] = '%' . $texto . '%';
        $texto_guardado = htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if ($texto_guardado !== $texto) {
            $sql .= " OR $campo_texto LIKE LOWER(?) COLLATE utf8mb4_unicode_ci";
            $params[] = '%' . $texto_guardado . '%';
        }
        $sql .= ')';
    }

    $evento_id = trim((string) ($_GET['evento_id'] ?? $_GET['evento'] ?? ''));
    if ($evento_id !== '') {
        $evento_id = filter_var($evento_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($evento_id === false) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'El evento seleccionado no es válido.']);
            exit;
        }
        $sql .= " AND f.evento_id = ?";
        $params[] = $evento_id;
    }

    $subcarpeta_id = trim((string) ($_GET['subcarpeta_id'] ?? $_GET['subcarpeta'] ?? ''));
    if ($subcarpeta_id !== '') {
        $subcarpeta_id = filter_var($subcarpeta_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($subcarpeta_id === false) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'La subcarpeta seleccionada no es válida.']);
            exit;
        }
        $sqlSubcarpeta = $evento_id !== ''
            ? "SELECT id FROM subcarpetas WHERE id = ? AND evento_id = ? AND activo = 1 LIMIT 1"
            : "SELECT id FROM subcarpetas WHERE id = ? AND activo = 1 LIMIT 1";
        $stmtSubcarpeta = $pdo->prepare($sqlSubcarpeta);
        $parametrosSubcarpeta = $evento_id !== '' ? [$subcarpeta_id, $evento_id] : [$subcarpeta_id];
        $stmtSubcarpeta->execute($parametrosSubcarpeta);
        if (!$stmtSubcarpeta->fetch()) {
            http_response_code(404);
            echo json_encode(['exito' => false, 'mensaje' => 'La carpeta seleccionada no existe o no pertenece al evento.']);
            exit;
        }
        $sql .= " AND f.subcarpeta_id = ?";
        $params[] = $subcarpeta_id;
    }

    if ($subcarpeta_id === '' && $idsEntrada === '') {
        echo json_encode(['exito' => true, 'total' => 0, 'fotos' => []]);
        exit;
    }

    $precio_min = trim((string) ($_GET['precio_min'] ?? ''));
    $precio_max = trim((string) ($_GET['precio_max'] ?? ''));
    $precioMinimo = $precio_min === '' ? null : parsear_precio_cop($precio_min);
    $precioMaximo = $precio_max === '' ? null : parsear_precio_cop($precio_max);
    if (($precio_min !== '' && $precioMinimo === null)
        || ($precio_max !== '' && $precioMaximo === null)
        || ($precioMinimo !== null && $precioMaximo !== null && $precioMinimo > $precioMaximo)) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'El rango de precios no es válido.']);
        exit;
    }
    if ($precio_min !== '') {
        $sql .= " AND f.precio >= ?";
        $params[] = $precioMinimo;
    }
    if ($precio_max !== '') {
        $sql .= " AND f.precio <= ?";
        $params[] = $precioMaximo;
    }

    $sql .= " ORDER BY f.fecha_subida DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $fotos = $stmt->fetchAll();

    // Formatear URLs de imagen
    $ruta_aplicacion = rtrim(
        str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))),
        '/'
    );
    foreach ($fotos as &$foto) {
        $foto['url_imagen'] = $ruta_aplicacion . '/assets/uploads/' . $foto['ruta_archivo'];
        $foto['url_miniatura'] = $foto['url_imagen'];
        $foto['precio'] = parsear_precio_cop((string) $foto['precio']);
    }
    unset($foto);

    echo json_encode([
        'exito' => true,
        'total' => count($fotos),
        'fotos' => $fotos
    ]);

} catch (Exception $e) {
    error_log("Error get_photos: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al obtener fotos']);
}
?>
