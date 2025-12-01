<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$page_title = 'Agregar Producto';

// Requerir autenticación
require_login();

$errors = [];
$name = '';
$description = '';
$price = '';
$stock = '';
$category = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de seguridad inválido';
    } else {
        $name = validate_input($_POST['name'] ?? '');
        $description = validate_input($_POST['description'] ?? '');
        $price = validate_input($_POST['price'] ?? '');
        $stock = validate_input($_POST['stock'] ?? '');
        $category = validate_input($_POST['category'] ?? '');
        
        // Validaciones
        if (empty($name)) {
            $errors[] = 'El nombre es obligatorio';
        }
        
        if (empty($price)) {
            $errors[] = 'El precio es obligatorio';
        } elseif (!is_numeric($price) || $price < 0) {
            $errors[] = 'El precio debe ser un número mayor o igual a 0';
        }
        
        if (empty($stock)) {
            $errors[] = 'El stock es obligatorio';
        } elseif (!is_numeric($stock) || $stock < 0 || floor($stock) != $stock) {
            $errors[] = 'El stock debe ser un número entero mayor o igual a 0';
        }
        
        // Procesar imagen si se subió
        $image_path = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $image_path = save_image($_FILES['image']);
                if (!$image_path) {
                    $errors[] = 'Error al subir la imagen. Verifica que sea JPG o PNG y menor a 5MB';
                }
            } else {
                $errors[] = 'Error al subir la imagen';
            }
        }
        
        // Si no hay errores, insertar
        if (empty($errors)) {
            $conn = get_db_connection();
            
            $result = db_prepare_execute(
                $conn,
                'product_insert',
                'INSERT INTO products (user_id, name, description, price, stock, category, image_path, created_at) 
                 VALUES ($1, $2, $3, $4, $5, $6, $7, now()) RETURNING id',
                [
                    current_user_id(),
                    $name,
                    $description,
                    $price,
                    (int)$stock,
                    $category ?: null,
                    $image_path
                ]
            );
            
            if ($result) {
                $product_id = db_get_insert_id($result);
                set_flash('success', 'Producto agregado exitosamente');
                redirect('product.php?id=' . $product_id);
            } else {
                $errors[] = 'Error al agregar el producto';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12 mb-3">
        <a href="index.php" class="btn btn-outline-secondary">&larr; Volver al listado</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0">Agregar Nuevo Producto</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <strong>Errores:</strong>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre del Producto *</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo e($name); ?>" required autofocus>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Descripción</label>
                        <textarea class="form-control" id="description" name="description" 
                                  rows="4"><?php echo e($description); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="price" class="form-label">Precio ($) *</label>
                            <input type="number" class="form-control" id="price" name="price" 
                                   step="0.01" min="0" value="<?php echo e($price); ?>" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="stock" class="form-label">Stock *</label>
                            <input type="number" class="form-control" id="stock" name="stock" 
                                   min="0" value="<?php echo e($stock); ?>" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="category" class="form-label">Categoría</label>
                            <input type="text" class="form-control" id="category" name="category" 
                                   value="<?php echo e($category); ?>" 
                                   list="categories"
                                   placeholder="Ej: Electrónica">
                            <datalist id="categories">
                                <option value="Electrónica">
                                <option value="Accesorios">
                                <option value="Audio">
                                <option value="Computadoras">
                                <option value="Gaming">
                            </datalist>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="image" class="form-label">Imagen del Producto</label>
                        <input type="file" class="form-control" id="image" name="image" 
                               accept="image/jpeg,image/png,image/jpg">
                        <div class="form-text">Formatos permitidos: JPG, PNG. Tamaño máximo: 5MB</div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">Agregar Producto</button>
                        <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>