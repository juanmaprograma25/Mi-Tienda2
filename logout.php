<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Cerrar sesión
logout_user();

// Mensaje y redirección
set_flash('success', 'Has cerrado sesión exitosamente');
redirect('index.php');