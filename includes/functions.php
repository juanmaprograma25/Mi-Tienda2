<?php
/**
 * Funciones auxiliares reutilizables
 */

/**
 * Validar y sanitizar entrada
 * @param string $data Dato a validar
 * @return string Dato sanitizado
 */
function validate_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    return $data;
}

/**
 * Escapar salida HTML
 * @param string $string Cadena a escapar
 * @return string Cadena escapada
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generar token CSRF
 * @return string Token generado
 */
function csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Verificar token CSRF
 * @param string $token Token a verificar
 * @return bool True si es válido
 */
function verify_csrf($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Campo hidden con token CSRF
 * @return string HTML del campo
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verificar si un archivo es una imagen válida
 * @param array $file Array de $_FILES
 * @return bool True si es imagen válida
 */
function is_image($file) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    $allowed_extensions = ['jpg', 'jpeg', 'png'];
    
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    return in_array($mime_type, $allowed_types) && in_array($extension, $allowed_extensions);
}

/**
 * Guardar imagen subida
 * @param array $file Array de $_FILES
 * @param int $max_size Tamaño máximo en bytes (default 5MB)
 * @return string|false Ruta relativa de la imagen o false en error
 */
function save_image($file, $max_size = 5242880) {
    // Validar que se subió un archivo
    if (!isset($file['error']) || is_array($file['error'])) {
        return false;
    }
    
    // Verificar errores de subida
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Verificar tamaño
    if ($file['size'] > $max_size) {
        return false;
    }
    
    // Verificar que es imagen
    if (!is_image($file)) {
        return false;
    }
    
    // Generar nombre único
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = uniqid('img_', true) . '.' . $extension;
    $upload_dir = __DIR__ . '/../uploads/';
    $upload_path = $upload_dir . $filename;
    
    // Crear directorio si no existe
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Mover archivo
    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        return false;
    }
    
    return 'uploads/' . $filename;
}

/**
 * Redireccionar a una URL
 * @param string $url URL destino
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Establecer mensaje flash en sesión
 * @param string $type Tipo de mensaje (success, error, info)
 * @param string $message Mensaje
 */
function set_flash($type, $message) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'][$type] = $message;
}

/**
 * Obtener y limpiar mensaje flash
 * @param string $type Tipo de mensaje
 * @return string|null Mensaje o null
 */
function get_flash($type) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    
    return null;
}

/**
 * Mostrar mensajes flash
 * @return string HTML con mensajes
 */
function display_flash() {
    $html = '';
    $types = ['success' => 'success', 'error' => 'danger', 'info' => 'info'];
    
    foreach ($types as $type => $class) {
        $message = get_flash($type);
        if ($message) {
            $html .= '<div class="alert alert-' . $class . ' alert-dismissible fade show" role="alert">';
            $html .= e($message);
            $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            $html .= '</div>';
        }
    }
    
    return $html;
}

/**
 * Formatear precio
 * @param float $price Precio
 * @return string Precio formateado
 */
function format_price($price) {
    return '$' . number_format($price, 2);
}

/**
 * Responder con JSON
 * @param array $data Datos a enviar
 * @param int $status_code Código HTTP
 */
function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Obtener input JSON de request
 * @return array|null Array asociativo o null en error
 */
function get_json_input() {
    $json = file_get_contents('php://input');
    return json_decode($json, true);
}