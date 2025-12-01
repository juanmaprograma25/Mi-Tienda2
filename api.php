<?php
/**
 * API REST JSON para la tienda
 * 
 * Endpoints públicos:
 * - GET  /api.php?action=list - Listar productos
 * - GET  /api.php?action=get&id=X - Obtener producto por ID
 * 
 * Endpoints protegidos (requieren autenticación):
 * - POST /api.php?action=register - Registrar usuario
 * - POST /api.php?action=login - Iniciar sesión
 * - POST /api.php?action=create - Crear producto
 * - PUT  /api.php?action=update&id=X - Actualizar producto
 * - DELETE /api.php?action=delete&id=X - Eliminar producto
 */

header('Content-Type: application/json');

require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Obtener método HTTP y acción
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Manejar CORS si es necesario (opcional)
if ($method === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Rutas de la API
switch ($action) {
    case 'list':
        if ($method === 'GET') {
            api_list_products();
        } else {
            json_response(['error' => 'Método no permitido'], 405);
        }
        break;
        
    case 'get':
        if ($method === 'GET') {
            api_get_product();
        } else {
            json_response(['error' => 'Método no permitido'], 405);
        }
        break;
        
    case 'register':
        if ($method === 'POST') {
            api_register();
        } else {
            json_response(['error' => 'Método no permitido'], 405);
        }
        break;
        
    case 'login':
        if ($method === 'POST') {
            api_login();
        } else {
            json_response(['error' => 'Método no permitido'], 405);
        }
        break;
        
    case 'create':
        if ($method === 'POST') {
            api_create_product();
        } else {
            json_response(['error' => 'Método no permitido'], 405);
        }
        break;
        
    case 'update':
        if ($method === 'POST' || $method === 'PUT') {
            api_update_product();
        } else {
            json_response(['error' => 'Método no permitido'], 405);
        }
        break;
        
    case 'delete':
        if ($method === 'POST' || $method === 'DELETE') {
            api_delete_product();
        } else {
            json_response(['error' => 'Método no permitido'], 405);
        }
        break;
        
    default:
        json_response([
            'error' => 'Acción no válida',
            'available_actions' => [
                'public' => ['list', 'get'],
                'protected' => ['register', 'login', 'create', 'update', 'delete']
            ]
        ], 400);
}

/**
 * Listar productos (público)
 */
function api_list_products() {
    $conn = get_db_connection();
    if (!$conn) {
        json_response(['error' => 'Error de conexión a base de datos'], 500);
    }
    
    $search = $_GET['search'] ?? '';
    $category = $_GET['category'] ?? '';
    
    $query = 'SELECT p.*, u.name as user_name FROM products p 
              INNER JOIN users u ON p.user_id = u.id 
              WHERE 1=1';
    $params = [];
    $param_count = 1;
    
    if ($search) {
        $query .= " AND (p.name ILIKE $" . $param_count . " OR p.description ILIKE $" . $param_count . ")";
        $params[] = '%' . $search . '%';
        $param_count++;
    }
    
    if ($category) {
        $query .= " AND p.category = $" . $param_count;
        $params[] = $category;
    }
    
    $query .= ' ORDER BY p.created_at DESC';
    
    $result = db_prepare_execute($conn, 'api_products_list_' . md5($query), $query, $params);
    
    if (!$result) {
        json_response(['error' => 'Error al obtener productos'], 500);
    }
    
    $products = [];
    while ($row = pg_fetch_assoc($result)) {
        $products[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'description' => $row['description'],
            'price' => (float)$row['price'],
            'stock' => (int)$row['stock'],
            'category' => $row['category'],
            'image_path' => $row['image_path'],
            'user_id' => (int)$row['user_id'],
            'user_name' => $row['user_name'],
            'created_at' => $row['created_at']
        ];
    }
    
    json_response([
        'success' => true,
        'count' => count($products),
        'products' => $products
    ]);
}

/**
 * Obtener producto por ID (público)
 */
function api_get_product() {
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        json_response(['error' => 'ID de producto no válido'], 400);
    }
    
    $product_id = (int)$_GET['id'];
    $conn = get_db_connection();
    
    $result = db_prepare_execute(
        $conn,
        'api_product_get',
        'SELECT p.*, u.name as user_name FROM products p 
         INNER JOIN users u ON p.user_id = u.id 
         WHERE p.id = $1',
        [$product_id]
    );
    
    if (!$result || pg_num_rows($result) === 0) {
        json_response(['error' => 'Producto no encontrado'], 404);
    }
    
    $product = pg_fetch_assoc($result);
    
    json_response([
        'success' => true,
        'product' => [
            'id' => (int)$product['id'],
            'name' => $product['name'],
            'description' => $product['description'],
            'price' => (float)$product['price'],
            'stock' => (int)$product['stock'],
            'category' => $product['category'],
            'image_path' => $product['image_path'],
            'user_id' => (int)$product['user_id'],
            'user_name' => $product['user_name'],
            'created_at' => $product['created_at'],
            'updated_at' => $product['updated_at']
        ]
    ]);
}

/**
 * Registrar usuario
 */
function api_register() {
    $data = get_json_input();
    
    if (!$data) {
        json_response(['error' => 'Datos JSON inválidos'], 400);
    }
    
    $name = $data['name'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    
    $result = register_user($name, $email, $password);
    
    if ($result['success']) {
        json_response([
            'success' => true,
            'message' => 'Usuario registrado exitosamente',
            'user_id' => $result['user_id']
        ], 201);
    } else {
        json_response(['error' => $result['message']], 400);
    }
}

/**
 * Iniciar sesión
 */
function api_login() {
    $data = get_json_input();
    
    if (!$data) {
        json_response(['error' => 'Datos JSON inválidos'], 400);
    }
    
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    
    $result = login_user($email, $password);
    
    if ($result['success']) {
        json_response([
            'success' => true,
            'message' => 'Inicio de sesión exitoso',
            'session_id' => session_id(),
            'user' => [
                'id' => (int)$result['user']['id'],
                'name' => $result['user']['name'],
                'email' => $result['user']['email']
            ]
        ]);
    } else {
        json_response(['error' => $result['message']], 401);
    }
}

/**
 * Crear producto (requiere autenticación)
 */
function api_create_product() {
    if (!is_logged_in()) {
        json_response(['error' => 'Autenticación requerida'], 401);
    }
    
    $data = get_json_input();
    
    if (!$data) {
        json_response(['error' => 'Datos JSON inválidos'], 400);
    }
    
    $name = $data['name'] ?? '';
    $description = $data['description'] ?? '';
    $price = $data['price'] ?? '';
    $stock = $data['stock'] ?? '';
    $category = $data['category'] ?? '';
    
    // Validaciones
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'El nombre es obligatorio';
    }
    
    if (empty($price)) {
        $errors[] = 'El precio es obligatorio';
    } elseif (!is_numeric($price) || $price < 0) {
        $errors[] = 'El precio debe ser mayor o igual a 0';
    }
    
    if (empty($stock)) {
        $errors[] = 'El stock es obligatorio';
    } elseif (!is_numeric($stock) || $stock < 0) {
        $errors[] = 'El stock debe ser mayor o igual a 0';
    }
    
    if (!empty($errors)) {
        json_response(['error' => 'Validación fallida', 'errors' => $errors], 400);
    }
    
    // Insertar producto
    $conn = get_db_connection();
    
    $result = db_prepare_execute(
        $conn,
        'api_product_create',
        'INSERT INTO products (user_id, name, description, price, stock, category, created_at) 
         VALUES ($1, $2, $3, $4, $5, $6, now()) RETURNING id',
        [
            current_user_id(),
            $name,
            $description,
            (float)$price,
            (int)$stock,
            $category ?: null
        ]
    );
    
    if (!$result) {
        json_response(['error' => 'Error al crear producto'], 500);
    }
    
    $product_id = db_get_insert_id($result);
    
    json_response([
        'success' => true,
        'message' => 'Producto creado exitosamente',
        'product_id' => $product_id
    ], 201);
}

/**
 * Actualizar producto (requiere autenticación y ser propietario)
 */
function api_update_product() {
    if (!is_logged_in()) {
        json_response(['error' => 'Autenticación requerida'], 401);
    }
    
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        json_response(['error' => 'ID de producto no válido'], 400);
    }
    
    $product_id = (int)$_GET['id'];
    $conn = get_db_connection();
    
    // Verificar que el producto existe y pertenece al usuario
    $result = db_prepare_execute(
        $conn,
        'api_product_check_owner',
        'SELECT user_id FROM products WHERE id = $1',
        [$product_id]
    );
    
    if (!$result || pg_num_rows($result) === 0) {
        json_response(['error' => 'Producto no encontrado'], 404);
    }
    
    $product = pg_fetch_assoc($result);
    
    if ($product['user_id'] != current_user_id()) {
        json_response(['error' => 'No tienes permiso para editar este producto'], 403);
    }
    
    // Obtener datos
    $data = get_json_input();
    
    if (!$data) {
        json_response(['error' => 'Datos JSON inválidos'], 400);
    }
    
    $name = $data['name'] ?? '';
    $description = $data['description'] ?? '';
    $price = $data['price'] ?? '';
    $stock = $data['stock'] ?? '';
    $category = $data['category'] ?? '';
    
    // Validaciones
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'El nombre es obligatorio';
    }
    
    if (!is_numeric($price) || $price < 0) {
        $errors[] = 'El precio debe ser mayor o igual a 0';
    }
    
    if (!is_numeric($stock) || $stock < 0) {
        $errors[] = 'El stock debe ser mayor o igual a 0';
    }
    
    if (!empty($errors)) {
        json_response(['error' => 'Validación fallida', 'errors' => $errors], 400);
    }
    
    // Actualizar producto
    $result = db_prepare_execute(
        $conn,
        'api_product_update',
        'UPDATE products 
         SET name = $1, description = $2, price = $3, stock = $4, category = $5, updated_at = now() 
         WHERE id = $6 AND user_id = $7',
        [
            $name,
            $description,
            (float)$price,
            (int)$stock,
            $category ?: null,
            $product_id,
            current_user_id()
        ]
    );
    
    if (!$result) {
        json_response(['error' => 'Error al actualizar producto'], 500);
    }
    
    json_response([
        'success' => true,
        'message' => 'Producto actualizado exitosamente'
    ]);
}

/**
 * Eliminar producto (requiere autenticación y ser propietario)
 */
function api_delete_product() {
    if (!is_logged_in()) {
        json_response(['error' => 'Autenticación requerida'], 401);
    }
    
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        json_response(['error' => 'ID de producto no válido'], 400);
    }
    
    $product_id = (int)$_GET['id'];
    $conn = get_db_connection();
    
    // Verificar que el producto existe y pertenece al usuario
    $result = db_prepare_execute(
        $conn,
        'api_product_check_owner_delete',
        'SELECT user_id, image_path FROM products WHERE id = $1',
        [$product_id]
    );
    
    if (!$result || pg_num_rows($result) === 0) {
        json_response(['error' => 'Producto no encontrado'], 404);
    }
    
    $product = pg_fetch_assoc($result);
    
    if ($product['user_id'] != current_user_id()) {
        json_response(['error' => 'No tienes permiso para eliminar este producto'], 403);
    }
    
    // Eliminar imagen si existe
    if ($product['image_path'] && file_exists($product['image_path'])) {
        unlink($product['image_path']);
    }
    
    // Eliminar producto
    $result = db_prepare_execute(
        $conn,
        'api_product_delete',
        'DELETE FROM products WHERE id = $1 AND user_id = $2',
        [$product_id, current_user_id()]
    );
    
    if (!$result) {
        json_response(['error' => 'Error al eliminar producto'], 500);
    }
    
    json_response([
        'success' => true,
        'message' => 'Producto eliminado exitosamente'
    ]);
}