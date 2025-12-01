<?php
/**
 * Configuración y conexión a PostgreSQL
 * Ajusta las constantes según tu entorno
 */

// Constantes de conexión a base de datos
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'mi_tienda_db');
define('DB_USER', 'postgres');
define('DB_PASSWORD', 'postgres');

// Variable global para la conexión
$db_connection = null;

/**
 * Obtener conexión a la base de datos
 * @return resource|false Conexión PG o false en error
 */
function get_db_connection() {
    global $db_connection;
    
    if ($db_connection !== null) {
        return $db_connection;
    }
    
    $connection_string = sprintf(
        "host=%s port=%s dbname=%s user=%s password=%s",
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_USER,
        DB_PASSWORD
    );
    
    $db_connection = @pg_connect($connection_string);
    
    if (!$db_connection) {
        error_log("Error de conexión a PostgreSQL: " . pg_last_error());
        return false;
    }
    
    return $db_connection;
}

/**
 * Cerrar conexión a la base de datos
 */
function close_db_connection() {
    global $db_connection;
    
    if ($db_connection !== null) {
        pg_close($db_connection);
        $db_connection = null;
    }
}

/**
 * Ejecutar una consulta preparada
 * @param resource $conn Conexión PG
 * @param string $stmt_name Nombre del statement
 * @param string $query Query SQL con $1, $2, etc.
 * @param array $params Parámetros para la query
 * @return resource|false Resultado o false en error
 */
function db_prepare_execute($conn, $stmt_name, $query, $params = []) {
    // Preparar statement
    $prepare_result = @pg_prepare($conn, $stmt_name, $query);
    
    if (!$prepare_result) {
        error_log("Error preparando query '$stmt_name': " . pg_last_error($conn));
        return false;
    }
    
    // Ejecutar statement
    $result = @pg_execute($conn, $stmt_name, $params);
    
    if (!$result) {
        error_log("Error ejecutando query '$stmt_name': " . pg_last_error($conn));
        return false;
    }
    
    return $result;
}

/**
 * Obtener el último ID insertado usando RETURNING
 * @param resource $result Resultado de la query con RETURNING id
 * @return int|null ID insertado o null si no hay
 */
function db_get_insert_id($result) {
    if ($result && pg_num_rows($result) > 0) {
        $row = pg_fetch_assoc($result);
        return isset($row['id']) ? (int)$row['id'] : null;
    }
    return null;
}

// Iniciar conexión al incluir este archivo
$db_connection = get_db_connection();

if (!$db_connection) {
    die("Error: No se pudo conectar a la base de datos. Verifica la configuración en includes/db.php");
}