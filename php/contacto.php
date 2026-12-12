<?php
/**
 * Formulario de contacto - JENI HDZ
 * Guarda el mensaje y genera enlace de WhatsApp para notificar a la fotógrafa
 */
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

$datos = json_decode(file_get_contents('php://input'), true);
if (!is_array($datos)) {
    http_response_code(400);
    echo json_encode(['exito' => false, 'mensaje' => 'Los datos del formulario no tienen un formato válido.']);
    exit;
}

$token_csrf = $datos['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($token_csrf) || !validar_token_csrf($token_csrf)) {
    http_response_code(403);
    echo json_encode(['exito' => false, 'mensaje' => 'La sesión del formulario venció. Actualiza la página e inténtalo de nuevo.']);
    exit;
}

try {
    if (!empty($datos['website'])) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Error de validación']);
        exit;
    }

    foreach (['nombre', 'email', 'telefono', 'asunto', 'mensaje'] as $campo) {
        if (!isset($datos[$campo]) || !is_string($datos[$campo])) {
            http_response_code(400);
            echo json_encode(['exito' => false, 'mensaje' => 'Completa todos los campos obligatorios.']);
            exit;
        }
    }

    $nombreEntrada = trim($datos['nombre']);
    $emailEntrada = trim($datos['email']);
    $telefonoEntrada = trim($datos['telefono']);
    $telefonoNormalizado = preg_replace('/\s+/u', ' ', $telefonoEntrada);
    if (is_string($telefonoNormalizado)) {
        $telefonoEntrada = $telefonoNormalizado;
    }
    $asuntoEntrada = trim($datos['asunto']);
    $mensajeEntrada = trim($datos['mensaje']);
    $terminos = isset($datos['terminos']) && in_array($datos['terminos'], ['on', '1', 1, true], true);
    $asuntos = [
        'cotizacion' => 'Cotización de paquete',
        'evento' => 'Cobertura de evento',
        'galeria' => 'Compra de fotos de galería',
        'otro' => 'Otro'
    ];

    if (
        $nombreEntrada === ''
        || strlen($nombreEntrada) > 150
        || $emailEntrada === ''
        || strlen($emailEntrada) > 150
        || !filter_var($emailEntrada, FILTER_VALIDATE_EMAIL)
        || !preg_match('/^[0-9+(). -]{7,30}$/', $telefonoEntrada)
        || strlen(preg_replace('/\D+/', '', $telefonoEntrada)) < 7
        || strlen(preg_replace('/\D+/', '', $telefonoEntrada)) > 15
        || !isset($asuntos[$asuntoEntrada])
        || $mensajeEntrada === ''
        || strlen($mensajeEntrada) > 5000
    ) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Revisa que el correo, teléfono, asunto y mensaje sean válidos.']);
        exit;
    }

    if (!$terminos) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Debes aceptar los Términos y Condiciones']);
        exit;
    }

    $nombre = limpiar_entrada($nombreEntrada);
    $email = limpiar_entrada($emailEntrada);
    $telefono = limpiar_entrada($telefonoEntrada);
    $asunto = $asuntoEntrada;
    $asunto_texto = $asuntos[$asunto];
    $mensaje_cliente = limpiar_entrada($mensajeEntrada);

    $pdo = db_connect();
    $stmt = $pdo->prepare("INSERT INTO contactos
        (nombre, email, telefono, asunto, mensaje, terminos_aceptados, fecha_contacto)
        VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$nombre, $email, $telefono, $asunto, $mensaje_cliente, 1]);
    $id_contacto = $pdo->lastInsertId();

    // Fecha y hora del envío
    $fecha_envio = date('d/m/Y H:i:s');

    // Construir mensaje de WhatsApp con formato elegante
    $sep = "━━━━━━━━━━━━━━━━━━━━";
    $lineas = [];
    $lineas[] = "*JENI HDZ — Fotografía Moto Velocidad*";
    $lineas[] = "_Nueva consulta desde el formulario de contacto_";
    $lineas[] = "";
    $lineas[] = $sep;
    $lineas[] = "*Cliente:* " . $nombre;
    $lineas[] = "*Email:* " . $email;
    $lineas[] = "*Teléfono:* " . $telefono;
    $lineas[] = "*Servicio de interés:* " . $asunto_texto;
    $lineas[] = "*Fecha de envío:* " . $fecha_envio;
    $lineas[] = $sep;
    $lineas[] = "";
    $lineas[] = "*Mensaje:*";
    $lineas[] = $mensaje_cliente;
    $lineas[] = "";
    $lineas[] = $sep;
    $lineas[] = "_Responder a este mensaje para contactar al cliente_";

    $mensaje = implode("\n", $lineas);

    registrar_auditoria('contacto_enviado', null);

    $numeroDestino = preg_replace('/\D+/', '', WHATSAPP_NUMBER);
    echo json_encode([
        'exito' => true,
        'mensaje' => 'Consulta registrada. Abre WhatsApp para enviar tu mensaje.',
        'id_contacto' => $id_contacto,
        'whatsapp_url' => 'https://wa.me/' . $numeroDestino . '?text=' . rawurlencode($mensaje)
    ]);

} catch (Exception $e) {
    error_log("Error contacto: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al enviar el mensaje']);
}

?>