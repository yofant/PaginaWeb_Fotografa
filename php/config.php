<?php
/**
 * Configuración de conexión a base de datos
 * Proyecto: JENI-HDZ - Fotografía Moto Velocidad
 * Estándar: ISO/IEC 27001 - Gestión de la Seguridad de la Información
 */

// Credenciales de base de datos (en producción usar variables de entorno)
define('DB_HOST', 'localhost');
define('DB_NAME', 'jeni_hdz_gallery');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de seguridad
define('APP_NAME', 'JENI HDZ - Fotografía Moto Velocidad');
// Detecta http o https automáticamente (funciona en local y producción)
define('APP_URL', (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . '/PaginaWeb_Fotografa');
define('WHATSAPP_NUMBER', '+573125879821'); // Número de WhatsApp de la fotógrafa
define('SESSION_TIMEOUT', 1800); // 30 minutos de inactividad

// Extensiones de archivo permitidas para subida
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10 MB

// Carpeta de uploads
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');

/**
 * Conexión a la base de datos con PDO (previene inyección SQL - ISO 27001)
 */
function db_connect() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log("Error de conexión DB: " . $e->getMessage());
        http_response_code(503);
        die("Servicio temporalmentente no disponible. Inténtelo más tarde.");
    }
}

/**
 * Registra auditoría de acceso (ISO/IEC 27001 - Control de acceso y registro)
 */
function registrar_auditoria($accion, $usuario_id = null) {
    try {
        $pdo = db_connect();
        $stmt = $pdo->prepare("INSERT INTO auditoria_acceso (usuario_id, accion, ip, user_agent) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $usuario_id,
            $accion,
            $_SERVER['REMOTE_ADDR'] ?? 'desconocida',
            $_SERVER['HTTP_USER_AGENT'] ?? 'desconocido'
        ]);
    } catch (Exception $e) {
        error_log("Error auditoría: " . $e->getMessage());
    }
}

/**
 * Sanitiza entrada de usuario
 */
function limpiar_entrada($datos) {
    $datos = trim($datos);
    $datos = stripslashes($datos);
    $datos = htmlspecialchars($datos, ENT_QUOTES, 'UTF-8');
    return $datos;
}

/**
 * Convierte precios escritos con separadores de miles a pesos enteros.
 */
function parsear_precio_cop($valor) {
    if (is_int($valor)) {
        return $valor >= 0 ? $valor : null;
    }
    if (is_float($valor)) {
        return is_finite($valor) && $valor >= 0 && floor($valor) === $valor && $valor <= PHP_INT_MAX
            ? (int) $valor
            : null;
    }
    if (!is_string($valor)) {
        return null;
    }

    $normalizado = trim($valor);
    if ($normalizado === '') {
        return null;
    }
    if (preg_match('/^(?:\d{1,3}(?:[.,]\d{3})+|\d+)[.,]00$/', $normalizado)) {
        $normalizado = preg_replace('/[.,]00$/', '', $normalizado);
    }

    $digitos = preg_replace('/[.,\s\x{00A0}\x{202F}]/u', '', $normalizado);
    if (!is_string($digitos) || $digitos === '' || !ctype_digit($digitos)) {
        return null;
    }
    $digitos = ltrim($digitos, '0');
    if ($digitos === '') {
        return 0;
    }

    $precio = filter_var($digitos, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    return $precio === false ? null : $precio;
}

/**
 * Formatea un precio entero en el formato colombiano de pesos.
 */
function formatear_precio_cop($valor) {
    if (!is_numeric($valor) || !is_finite((float) $valor) || (float) $valor < 0) {
        return '—';
    }
    return number_format((float) $valor, 0, ',', '.');
}

/**
 * Genera token CSRF simple
 */
function generar_token_csrf() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validar_token_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Iniciar sesión si no está activa
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    // Cookie segura solo si la conexión es HTTPS (local: 0, producción con SSL: 1)
    ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 1 : 0);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_path', '/'); // Cookie válida en todo el sitio
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// Validar expiración de sesión por inactividad (SESSION_TIMEOUT)
if (!empty($_SESSION['usuario_id'])) {
    $ahora = time();
    $ultima_actividad = $_SESSION['ultima_actividad'] ?? $ahora;
    if (($ahora - $ultima_actividad) > SESSION_TIMEOUT) {
        session_destroy();
        $_SESSION = [];
    } else {
        $_SESSION['ultima_actividad'] = $ahora;
    }
}
?>
