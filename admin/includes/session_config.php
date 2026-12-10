<?php
/**
 * Configuración centralizada de sesiones.
 * Debe incluirse antes de session_start().
 */

// Evitar modificar la configuración si la sesión ya comenzó.
if (session_status() === PHP_SESSION_ACTIVE) {
    return;
}

// Configuración de seguridad.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');

// Detectar HTTPS.
$httpsActivo = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
);

// Configurar cookie de sesión.
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $httpsActivo,
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Iniciar sesión con la configuración establecida.
session_start();

// Generar token CSRF para la sesión.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
