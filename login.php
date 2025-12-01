<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$page_title = 'Iniciar Sesión';

// Si ya está autenticado, redirigir
if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de seguridad inválido';
    } else {
        $email = validate_input($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Validaciones básicas
        if (empty($email)) {
            $errors[] = 'El email es obligatorio';
        }
        
        if (empty($password)) {
            $errors[] = 'La contraseña es obligatoria';
        }
        
        // Si no hay errores, intentar login
        if (empty($errors)) {
            $result = login_user($email, $password);
            
            if ($result['success']) {
                set_flash('success', '¡Bienvenido de nuevo, ' . $result['user']['name'] . '!');
                redirect('index.php');
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="card-title text-center mb-4">Iniciar Sesión</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <strong>Error:</strong>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <?php echo csrf_field(); ?>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo e($email); ?>" required autofocus>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">Contraseña</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">Ingresar</button>
                    </div>
                </form>
                
                <hr class="my-4">
                
                <p class="text-center mb-0">
                    ¿No tienes cuenta? <a href="register.php">Regístrate aquí</a>
                </p>
                
                <div class="alert alert-info mt-4 mb-0">
                    <strong>Usuarios de prueba:</strong><br>
                    <small>
                        Email: juan@example.com<br>
                        Email: maria@example.com<br>
                        Email: carlos@example.com<br>
                        Contraseña: password123
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>