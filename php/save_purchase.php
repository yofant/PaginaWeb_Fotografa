<?php
/**
 * Guardar intención de compra y generar mensaje de WhatsApp
 * Los usuarios son redirigidos a WhatsApp para finalizar la compra
 */
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

try {
    // Leer el body una sola vez
    $raw_input = file_get_contents('php://input');
    $datos = json_decode($raw_input, true);
    if (!is_array($datos)) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Los datos enviados no tienen un formato válido.']);
        exit;
    }

    // Validar token CSRF
    $token_csrf = $datos['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token_csrf) || !validar_token_csrf($token_csrf)) {
        http_response_code(403);
        echo json_encode(['exito' => false, 'mensaje' => 'Token CSRF inválido']);
        exit;
    }

    $pdo = db_connect();

    $nombreEntrada = $datos['nombre'] ?? '';
    $emailEntrada = $datos['email'] ?? '';
    $telefonoEntrada = $datos['telefono'] ?? $datos['whatsapp'] ?? '';
    $whatsappEntrada = $datos['whatsapp'] ?? $telefonoEntrada;
    $fotosEntrada = $datos['fotos'] ?? null;

    if (
        !is_string($nombreEntrada)
        || !is_string($emailEntrada)
        || !is_string($telefonoEntrada)
        || !is_string($whatsappEntrada)
        || !is_array($fotosEntrada)
        || count($fotosEntrada) === 0
    ) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Complete sus datos y seleccione al menos una foto.']);
        exit;
    }

    $nombreEntrada = trim($nombreEntrada);
    $emailEntrada = trim($emailEntrada);
    $telefonoEntrada = trim($telefonoEntrada);
    $whatsappEntrada = trim($whatsappEntrada);
    $nombre = limpiar_entrada($nombreEntrada);
    $email = limpiar_entrada($emailEntrada);
    $telefono = limpiar_entrada($telefonoEntrada);
    $whatsapp = limpiar_entrada($whatsappEntrada);
    $digitosWhatsapp = preg_replace('/\D+/', '', $whatsappEntrada);

    if (
        $nombre === ''
        || strlen($nombre) > 160
        || !preg_match('/^[0-9+() -]+$/', $whatsappEntrada)
        || strlen($digitosWhatsapp) < 7
        || strlen($digitosWhatsapp) > 15
    ) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Ingrese un nombre y un número de WhatsApp válidos.']);
        exit;
    }
    if ($email !== '' && !filter_var($emailEntrada, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'El correo electrónico no es válido.']);
        exit;
    }

    $fotos = [];
    foreach ($fotosEntrada as $fotoId) {
        if (!is_int($fotoId) && (!is_string($fotoId) || !preg_match('/^[1-9]\d*$/', $fotoId))) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'La selección de fotos no es válida.']);
            exit;
        }
        $idValidado = filter_var($fotoId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idValidado === false || in_array($idValidado, $fotos, true)) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'La selección de fotos no es válida.']);
            exit;
        }
        $fotos[] = $idValidado;
    }

    // Obtener detalles de las fotos seleccionadas (incluyendo nombre original)
    $placeholders = implode(',', array_fill(0, count($fotos), '?'));
    $stmt = $pdo->prepare("SELECT id, titulo, precio, ruta_archivo, nombre_original, nombre_archivo, evento_id FROM fotos WHERE disponible = 1 AND id IN ($placeholders)");
    $stmt->execute($fotos);
    $fotos_seleccionadas = $stmt->fetchAll();
    if (count($fotos_seleccionadas) !== count($fotos)) {
        http_response_code(409);
        echo json_encode(['exito' => false, 'mensaje' => 'Una o más fotos ya no están disponibles. Actualice la galería e inténtelo de nuevo.']);
        exit;
    }

    $numeroDestino = preg_replace('/\D+/', '', WHATSAPP_NUMBER);
    if (!preg_match('/^[1-9]\d{7,14}$/', $numeroDestino)) {
        throw new RuntimeException('El número de destino de WhatsApp no tiene un formato internacional válido.');
    }

    $es_https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? parse_url(APP_URL, PHP_URL_HOST);
    $ruta_aplicacion = rtrim(
        str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))),
        '/'
    );
    $url_aplicacion = ($es_https ? 'https://' : 'http://') . $host . $ruta_aplicacion;

    // Construir mensaje de WhatsApp con formato elegante y profesional (sin emojis)
    $sep = "━━━━━━━━━━━━━━━━━━━━";
    $lineas = [];
    $lineas[] = "*JENI HDZ — Fotografía Moto Velocidad*";
    $lineas[] = "_Nueva solicitud de compra_";
    $lineas[] = "";
    $lineas[] = $sep;
    $lineas[] = "*Cliente:* " . html_entity_decode($nombre, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lineas[] = "*Email:* " . ($email ? html_entity_decode($email, ENT_QUOTES | ENT_HTML5, 'UTF-8') : 'No proporcionado');
    $lineas[] = "*WhatsApp:* " . html_entity_decode($whatsapp, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lineas[] = $sep;
    $lineas[] = "";
    $lineas[] = "*Fotos seleccionadas (" . count($fotos_seleccionadas) . "):*";
    $lineas[] = "";

    $total_calc = 0;
    foreach ($fotos_seleccionadas as $f) {
        if (!is_numeric($f['precio']) || !is_finite((float) $f['precio']) || (float) $f['precio'] < 0) {
            throw new RuntimeException('Una foto seleccionada tiene un precio no válido.');
        }
        $titulo_foto = trim(html_entity_decode((string) ($f['titulo'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: 'Sin título';
        $nombre_archivo = trim((string) ($f['nombre_original'] ?? '')) ?: (string) ($f['nombre_archivo'] ?? 'Archivo no disponible');
        $nombre_archivo = html_entity_decode($nombre_archivo, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $precio = (float) $f['precio'];
        $precio_fmt = "COP $" . number_format($precio, 0, ',', '.');

        $lineas[] = "• *Foto #" . $f['id'] . "* — " . $titulo_foto;
        $lineas[] = "  Archivo: " . $nombre_archivo;
        $lineas[] = "  Cantidad: 1";
        $lineas[] = "  Precio unitario: " . $precio_fmt;
        $lineas[] = "  Subtotal: " . $precio_fmt;
        $lineas[] = "";
        $total_calc += $precio;
    }

    $lineas[] = $sep;
    $lineas[] = "*Total: COP $" . number_format($total_calc, 0, ',', '.') . "*";
    $lineas[] = "";
    $lineas[] = "Evento: Moto Velocidad";
    $lineas[] = "Página: " . $url_aplicacion;

    $mensaje = implode("\n", $lineas);

    // Guardar en base de datos
    $stmt = $pdo->prepare("INSERT INTO compras 
        (nombre_cliente, email_cliente, telefono_cliente, whatsapp_cliente, fotos_seleccionadas, total, mensaje_whatsapp) 
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $nombre,
        $email,
        $telefono,
        $whatsapp,
        json_encode($fotos_seleccionadas),
        $total_calc,
        $mensaje
    ]);

    $id_compra = $pdo->lastInsertId();

    registrar_auditoria('compra_solicitada', null);

    echo json_encode([
        'exito' => true,
        'mensaje' => 'Compra registrada. Redirigiendo a WhatsApp...',
        'id_compra' => $id_compra,
        'whatsapp_url' => 'https://wa.me/' . $numeroDestino . '?text=' . rawurlencode($mensaje),
        'total' => $total_calc
    ]);

} catch (Exception $e) {
    error_log("Error save_purchase: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al procesar la compra']);
}

?>