<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$page_title = 'Productos';

// Obtener productos
$conn = get_db_connection();
if (!$conn) {
    die("Error de conexión a la base de datos");
}

// Búsqueda y filtros
$search = isset($_GET['search']) ? validate_input($_GET['search']) : '';
$category = isset($_GET['category']) ? validate_input($_GET['category']) : '';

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
    $param_count++;
}

$query .= ' ORDER BY p.created_at DESC';

$result = db_prepare_execute($conn, 'products_list_' . md5($query), $query, $params);

// Obtener categorías para filtro
$categories_result = db_prepare_execute(
    $conn,
    'categories_distinct',
    'SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category',
    []
);

$categories = [];
if ($categories_result) {
    while ($row = pg_fetch_assoc($categories_result)) {
        $categories[] = $row['category'];
    }
}

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h1 class="mb-4">Productos Disponibles</h1>
        
        <!-- Filtros de búsqueda -->
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Buscar productos..." value="<?php echo e($search); ?>">
            </div>
            <div class="col-md-4">
                <select name="category" class="form-select">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo e($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo e($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Buscar</button>
                <?php if ($search || $category): ?>
                    <a href="index.php" class="btn btn-secondary w-100 mt-2">Limpiar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($result && pg_num_rows($result) > 0): ?>
    <div class="row">
        <?php while ($product = pg_fetch_assoc($result)): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <?php if ($product['image_path']): ?>
                        <img src="<?php echo e($product['image_path']); ?>" class="card-img-top product-image" alt="<?php echo e($product['name']); ?>">
                    <?php else: ?>
                        <div class="card-img-top bg-secondary text-white d-flex align-items-center justify-content-center" style="height: 200px;">
                            <span class="fs-1">📦</span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo e($product['name']); ?></h5>
                        
                        <?php if ($product['category']): ?>
                            <p class="text-muted small mb-2">
                                <span class="badge bg-info"><?php echo e($product['category']); ?></span>
                            </p>
                        <?php endif; ?>
                        
                        <p class="card-text flex-grow-1">
                            <?php echo e(substr($product['description'] ?? 'Sin descripción', 0, 100)); ?>
                            <?php if (strlen($product['description'] ?? '') > 100): ?>...<?php endif; ?>
                        </p>
                        
                        <div class="mb-3">
                            <h4 class="text-primary mb-1"><?php echo format_price($product['price']); ?></h4>
                            <p class="text-muted small mb-0">
                                Stock: <strong><?php echo e($product['stock']); ?></strong> unidades
                            </p>
                            <p class="text-muted small mb-0">
                                Vendedor: <strong><?php echo e($product['user_name']); ?></strong>
                            </p>
                        </div>
                        
                        <div class="btn-group" role="group">
                            <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary">Ver Detalle</a>
                            
                            <?php if (is_logged_in() && current_user_id() == $product['user_id']): ?>
                                <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-warning">Editar</a>
                                <a href="delete_product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('¿Estás seguro de eliminar este producto?');">Eliminar</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <h4 class="alert-heading">No se encontraron productos</h4>
        <p>No hay productos disponibles<?php echo $search || $category ? ' con los criterios de búsqueda seleccionados' : ''; ?>.</p>
        <?php if (is_logged_in()): ?>
            <hr>
            <p class="mb-0">¿Por qué no <a href="add_product.php" class="alert-link">agregas el primero</a>?</p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>