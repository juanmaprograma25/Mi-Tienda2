<?php
/**
 * Funciones de autenticación y manejo de sesiones
 */

require_once __DIR__ . '/db.php';

/**
 * Iniciar sesión segura
 */
function init_session() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_samesite', 'Strict');
        
        session_start();
        
        // Regenerar ID de sesión periódicamente
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}

/**
 * Verificar si el usuario está autenticado
 * @return bool True si está autenticado
 */
function is_logged_in() {
    init_session();
    return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

/**
 * Obtener ID del usuario actual
 * @return int|null ID del usuario o null
 */
function current_user_id() {
    init_session();
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Obtener datos del usuario actual
 * @return array|null Datos del usuario o null
 */
function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    
    $conn = get_db_connection();
    if (!$conn) {
        return null;
    }
    
    $result = db_prepare_execute(
        $conn,
        'user_get_by_id',
        'SELECT id, name, email, created_at FROM users WHERE id = $1',
        [current_user_id()]
    );
    
    if ($result && pg_num_rows($result) > 0) {
        return pg_fetch_assoc($result);
    }
    
    return null;
}

/**
 * Requerir autenticación (redirige si no está autenticado)
 * @param string $redirect_url URL de redirección (default: login.php)
 */
function require_login($redirect_url = 'login.php') {
    if (!is_logged_in()) {
        set_flash('error', 'Debes iniciar sesión para acceder a esta página.');
        redirect($redirect_url);
    }
}

/**
 * Registrar nuevo usuario
 * @param string $name Nombre
 * @param string $email Email
 * @param string $password Contraseña
 * @return array Array con 'success' (bool) y 'message' o 'user_id'
 */
function register_user($name, $email, $password) {
    $conn = get_db_connection();
    if (!$conn) {
        return ['success' => false, 'message' => 'Error de conexión a base de datos'];
    }
    
    // Validar datos
    if (empty($name) || empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Todos los campos son obligatorios'];
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Email inválido'];
    }
    
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres'];
    }
    
    // Verificar si el email ya existe
    $result = db_prepare_execute(
        $conn,
        'user_check_email',
        'SELECT id FROM users WHERE email = $1',
        [$email]
    );
    
    if ($result && pg_num_rows($result) > 0) {
        return ['success' => false, 'message' => 'El email ya está registrado'];
    }
    
    // Hash de contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insertar usuario
    $result = db_prepare_execute(
        $conn,
        'user_insert',
        'INSERT INTO users (name, email, password_hash) VALUES ($1, $2, $3) RETURNING id',
        [$name, $email, $password_hash]
    );
    
    if (!$result) {
        return ['success' => false, 'message' => 'Error al crear usuario'];
    }
    
    $user_id = db_get_insert_id($result);
    
    return ['success' => true, 'user_id' => $user_id];
}

/**
 * Iniciar sesión de usuario
 * @param string $email Email
 * @param string $password Contraseña
 * @return array Array con 'success' (bool) y 'message' o 'user'
 */
function login_user($email, $password) {
    $conn = get_db_connection();
    if (!$conn) {
        return ['success' => false, 'message' => 'Error de conexión a base de datos'];
    }
    
    // Validar datos
    if (empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Todos los campos son obligatorios'];
    }
    
    // Buscar usuario
    $result = db_prepare_execute(
        $conn,
        'user_get_by_email',
        'SELECT id, name, email, password_hash FROM users WHERE email = $1',
        [$email]
    );
    
    if (!$result || pg_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'Credenciales incorrectas'];
    }
    
    $user = pg_fetch_assoc($result);
    
    // Verificar contraseña
    if (!password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Credenciales incorrectas'];
    }
    
    // Iniciar sesión
    init_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    
    return ['success' => true, 'user' => $user];
}

/**
 * Cerrar sesión
 */
function logout_user() {
    init_session();
    
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

// Iniciar sesión al cargar este archivo
init_session();