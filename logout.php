<?php
/**
 * Cierre de sesión seguro.
 */
require __DIR__ . '/app/bootstrap.php';

// Acepta POST con CSRF o GET sin efectos secundarios destructivos.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (csrf_valido()) {
        Auth::logout();
    }
    redirect('login.php');
}

if (Auth::check()) {
    Auth::logout();
}
flash_set('ok', 'Tu sesión se cerró correctamente.');
redirect('login.php');
