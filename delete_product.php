<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$page_title = 'Eliminar Producto';

// Requerir autenticación
require_login();

// Validar ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    set_flash('error', 'Producto no válido');
    redirect('index.php');
}

$product_id = (int)$_GET['id'];
$conn = get_db_connection();

// Obtener producto
$result = db_prepare_execute(
    $conn,
    'product_get_by_id_delete',
    'SELECT * FROM products WHERE id = $1',
    [$product_id]
);

if (!$result || pg_num_rows($result) === 0) {
    set_flash('error', 'Producto no encontrado');
    redirect('index.php');
}

$product = pg_fetch_assoc($result);

// Verificar que el usuario es el propietario
if ($product['user_id'] != current_user_id()) {
    set_flash('error', 'No tienes permiso para eliminar este producto');
    redirect('index.php');
}

// Procesar eliminación
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token de seguridad inválido');
        redirect('product.php?id=' . $product_id);
    }
    
    // Eliminar imagen si existe
    if ($product['image_path'] && file_exists($product['image_path'])) {
        unlink($product['image_path']);
    }
    
    // Eliminar producto
    $result = db_prepare_execute(
        $conn,
        'product_delete',
        'DELETE FROM products WHERE id = $1 AND user_id = $2',
        [$product_id, current_user_id()]
    );
    
    if ($result) {
        set_flash('success', 'Producto eliminado exitosamente');
        redirect('index.php');
    } else {
        set_flash('error', 'Error al eliminar el producto');
        redirect('product.php?id=' . $product_id);
    }
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12 mb-3">
        <a href="product.php?id=<?php echo $product_id; ?>" class="btn btn-outline-secondary">&larr; Volver al producto</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h3 class="mb-0">⚠️ Confirmar Eliminación</h3>
            </div>
            <div class="card-body">
                <div class="alert alert-warning">
                    <strong>Atención:</strong> Esta acción no se puede deshacer.
                </div>
                
                <p class="mb-3">¿Estás seguro de que deseas eliminar el siguiente producto?</p>
                
                <div class="card mb-4">
                    <div class="card-body">
                        <?php if ($product['image_path']): ?>
                            <img src="<?php echo e($product['image_path']); ?>" 
                                 alt="<?php echo e($product['name']); ?>" 
                                 class="img-thumbnail mb-3" 
                                 style="max-width: 200px;">
                        <?php endif; ?>
                        
                        <h5><?php echo e($product['name']); ?></h5>
                        <p class="text-muted mb-2"><?php echo e($product['category'] ?? 'Sin categoría'); ?></p>
                        <p class="mb-0">
                            <strong>Precio:</strong> <?php echo format_price($product['price']); ?><br>
                            <strong>Stock:</strong> <?php echo e($product['stock']); ?> unidades
                        </p>
                    </div>
                </div>
                
                <form method="POST" action="">
                    <?php echo csrf_field(); ?>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-danger btn-lg">
                            Sí, Eliminar Producto
                        </button>
                        <a href="product.php?id=<?php echo $product_id; ?>" class="btn btn-outline-secondary">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>