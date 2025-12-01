<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Validar ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    set_flash('error', 'Producto no válido');
    redirect('index.php');
}

$product_id = (int)$_GET['id'];

// Obtener producto
$conn = get_db_connection();
if (!$conn) {
    die("Error de conexión a la base de datos");
}

$result = db_prepare_execute(
    $conn,
    'product_get_by_id',
    'SELECT p.*, u.name as user_name, u.email as user_email 
     FROM products p 
     INNER JOIN users u ON p.user_id = u.id 
     WHERE p.id = $1',
    [$product_id]
);

if (!$result || pg_num_rows($result) === 0) {
    set_flash('error', 'Producto no encontrado');
    redirect('index.php');
}

$product = pg_fetch_assoc($result);
$page_title = $product['name'];

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12 mb-3">
        <a href="index.php" class="btn btn-outline-secondary">&larr; Volver al listado</a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <?php if ($product['image_path']): ?>
            <img src="<?php echo e($product['image_path']); ?>" class="img-fluid rounded" alt="<?php echo e($product['name']); ?>">
        <?php else: ?>
            <div class="bg-secondary text-white d-flex align-items-center justify-content-center rounded" style="height: 400px;">
                <span style="font-size: 8rem;">📦</span>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-6">
        <h1 class="mb-3"><?php echo e($product['name']); ?></h1>
        
        <?php if ($product['category']): ?>
            <p class="mb-3">
                <span class="badge bg-info fs-6"><?php echo e($product['category']); ?></span>
            </p>
        <?php endif; ?>
        
        <h2 class="text-primary mb-3"><?php echo format_price($product['price']); ?></h2>
        
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">Disponibilidad</h5>
                <p class="card-text">
                    <strong>Stock:</strong> 
                    <?php if ($product['stock'] > 0): ?>
                        <span class="text-success"><?php echo $product['stock']; ?> unidades disponibles</span>
                    <?php else: ?>
                        <span class="text-danger">Agotado</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">Vendedor</h5>
                <p class="card-text mb-1">
                    <strong><?php echo e($product['user_name']); ?></strong>
                </p>
                <p class="card-text small text-muted">
                    Publicado el <?php echo date('d/m/Y', strtotime($product['created_at'])); ?>
                </p>
            </div>
        </div>
        
        <?php if (is_logged_in() && current_user_id() == $product['user_id']): ?>
            <div class="d-grid gap-2 mb-3">
                <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-warning btn-lg">
                    ✏️ Editar Producto
                </a>
                <a href="delete_product.php?id=<?php echo $product['id']; ?>" class="btn btn-danger btn-lg" 
                   onclick="return confirm('¿Estás seguro de eliminar este producto?');">
                    🗑️ Eliminar Producto
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Descripción del Producto</h5>
            </div>
            <div class="card-body">
                <?php if ($product['description']): ?>
                    <p><?php echo nl2br(e($product['description'])); ?></p>
                <?php else: ?>
                    <p class="text-muted">Sin descripción disponible.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>